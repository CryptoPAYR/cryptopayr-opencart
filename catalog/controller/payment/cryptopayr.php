<?php
namespace Opencart\Catalog\Controller\Extension\Cryptopayr\Payment;

require_once DIR_EXTENSION . 'cryptopayr/system/library/cryptopayr/src/Payment.php';

/**
 * CryptoPayr payment extension — storefront controller.
 *
 * Flow:
 *   index()       renders the "Confirm" button on the checkout.
 *   checkout()    creates a CryptoPayr payment and returns the hosted checkout URL.
 *   return_back() the customer's success_url — clears the cart, shows success.
 *   callback()    the signed webhook endpoint — verifies and updates the order.
 */
class Cryptopayr extends \Opencart\System\Engine\Controller
{
    const API_KEY = 'payment_cryptopayr_api_key';
    const URL     = 'payment_cryptopayr_url';

    const ROUTE_CHECKOUT = 'extension/cryptopayr/payment/cryptopayr.checkout';
    const ROUTE_RETURN   = 'extension/cryptopayr/payment/cryptopayr.return_back';
    const ROUTE_CALLBACK = 'extension/cryptopayr/payment/cryptopayr.callback';

    public function index(): string
    {
        $this->load->language('extension/cryptopayr/payment/cryptopayr');

        $data['button_confirm'] = $this->language->get('button_confirm');
        $data['action']         = $this->link(self::ROUTE_CHECKOUT);

        return $this->load->view('extension/cryptopayr/payment/cryptopayr', $data);
    }

    public function checkout(): void
    {
        $this->load->language('extension/cryptopayr/payment/cryptopayr');
        $this->load->model('checkout/order');

        $json = ['state' => 'ok'];

        $orderId   = (int) ($this->session->data['order_id'] ?? 0);
        $orderInfo = $orderId ? $this->model_checkout_order->getOrder($orderId) : false;

        if (!$orderInfo) {
            $this->response->addHeader('Content-Type: application/json');
            $this->response->setOutput(json_encode(['state' => 'error', 'error' => $this->language->get('error_order')]));
            return;
        }

        // Customer-facing total in the order's display currency.
        $amount = $this->currency->format(
            $orderInfo['total'],
            $orderInfo['currency_code'],
            $orderInfo['currency_value'],
            false
        );

        $paymentData = [
            'amount'      => (string) $amount,
            'currency'    => $orderInfo['currency_code'],
            'metadata'    => (string) $orderId,
            'webhook_url' => $this->link(self::ROUTE_CALLBACK),
            'success_url' => $this->link(self::ROUTE_RETURN),
            'cancel_url'  => $this->link('checkout/checkout'),
        ];

        try {
            $client   = new \CryptopayrPayment((string) $this->config->get(self::API_KEY), (string) $this->config->get(self::URL));
            $response = $client->create($paymentData);

            if (empty($response['checkout_url'])) {
                throw new \CryptopayrRequestException($this->language->get('error_checkout'), 0, 'api/v1/payment/create');
            }

            $json['url'] = $response['checkout_url'];

            // Mark the order as awaiting payment.
            $awaiting = (int) $this->config->get('payment_cryptopayr_order_status_id');
            $tid      = $response['tid'] ?? '';
            $this->model_checkout_order->addHistory(
                $orderId,
                $awaiting ?: 1,
                'CryptoPayr payment created — awaiting confirmation' . ($tid ? ' (tid ' . $tid . ')' : ''),
                false
            );
        } catch (\CryptopayrRequestException $e) {
            foreach ($e->getErrors() as $field => $err) {
                $this->log->write('CryptoPayr [' . $e->getEndpoint() . '] ' . $field . ': ' . (is_array($err) ? implode(', ', $err) : $err));
            }
            $this->log->write('CryptoPayr create failed: ' . $e->getMessage());
            $json = ['state' => 'error', 'error' => $e->getMessage()];
        }

        $this->response->addHeader('Content-Type: application/json');
        $this->response->setOutput(json_encode($json));
    }

    public function return_back(): void
    {
        $this->cart->clear();
        $this->response->redirect($this->url->link('checkout/success', '', true));
    }

    public function callback(): void
    {
        $raw  = (string) file_get_contents('php://input');
        $data = json_decode($raw, true);

        if (!is_array($data) || !$this->isSignatureValid($raw, $data)) {
            $this->log->write('CryptoPayr callback: invalid signature or body.');
            http_response_code(400);
            exit;
        }

        $orderId = (int) ($data['metadata'] ?? 0);
        if (!$orderId) {
            $this->log->write('CryptoPayr callback: missing order reference (metadata).');
            exit;
        }

        $this->load->model('checkout/order');
        $orderInfo = $this->model_checkout_order->getOrder($orderId);
        if (!$orderInfo) {
            $this->log->write("CryptoPayr callback: order #$orderId not found.");
            exit;
        }

        $status = (string) ($data['status'] ?? '');
        $tid    = (string) ($data['tid'] ?? '');

        $configKey = null;
        $marker    = null;
        $note      = '';
        if ($status === 'COMPLETED') {
            // The paid amount/currency must match the order before it is marked paid.
            $expected = $this->currency->format(
                $orderInfo['total'],
                $orderInfo['currency_code'],
                $orderInfo['currency_value'],
                false
            );
            $paidAmount   = isset($data['amount']) ? (float) $data['amount'] : 0;
            $paidCurrency = strtoupper((string) ($data['currency'] ?? ''));

            if ($paidCurrency !== strtoupper($orderInfo['currency_code']) || $paidAmount < (float) $expected - 0.01) {
                $this->log->write("CryptoPayr callback: amount/currency mismatch for order #$orderId ($paidAmount $paidCurrency vs $expected {$orderInfo['currency_code']}).");
                http_response_code(400);
                exit;
            }

            // A payment CryptoPayr accepted under the merchant's underpayment
            // tolerance still arrives as COMPLETED, with `amount` = the order
            // total. `underpaid` / `amount_paid` say what really arrived;
            // absent (older payments, customer credit) means paid in full.
            $underpaid = !empty($data['underpaid']) && filter_var($data['underpaid'], FILTER_VALIDATE_BOOLEAN);
            $received  = isset($data['amount_paid']) && is_numeric($data['amount_paid']) ? (float) $data['amount_paid'] : (float) $expected;
            $currency  = strtoupper($orderInfo['currency_code']);

            if ($underpaid && !$this->config->get('payment_cryptopayr_complete_underpaid')) {
                $comment = sprintf(
                    'CryptoPayr: paid short. Received %s of %s %s (%s). Not completed: collect the rest or refund, then complete the order yourself.',
                    number_format($received, 2, '.', ''),
                    number_format((float) $expected, 2, '.', ''),
                    $currency,
                    $tid
                );
                // Once per transaction: a re-sent webhook adds nothing.
                if (!$this->historyHas($orderId, 'CryptoPayr: paid short.', $tid)) {
                    $hold = (int) $this->config->get('payment_cryptopayr_underpaid_status_id');
                    if (!$hold) {
                        // No review status chosen: stay awaiting payment.
                        $hold = (int) $this->config->get('payment_cryptopayr_order_status_id') ?: ((int) $orderInfo['order_status_id'] ?: 1);
                    }
                    $this->model_checkout_order->addHistory($orderId, $hold, $comment, false);
                }
                $this->response->addHeader('Content-Type: application/json');
                $this->response->setOutput(json_encode(['status' => 'ok']));
                return;
            }

            $configKey = 'payment_cryptopayr_paid_status_id';
            $marker    = 'CryptoPayr status: COMPLETED';
            if ($underpaid) {
                $note = sprintf(
                    ' (paid short: received %s of %s %s)',
                    number_format($received, 2, '.', ''),
                    number_format((float) $expected, 2, '.', ''),
                    $currency
                );
            }
        } elseif ($status === 'REFUNDED') {
            $configKey = 'payment_cryptopayr_refunded_status_id';
            $marker    = null; // one line per refund, as before
        }

        if ($configKey && ($ocStatus = (int) $this->config->get($configKey))) {
            // COMPLETED once per transaction: a re-sent webhook adds nothing.
            if ($marker === null || !$this->historyHas($orderId, $marker, $tid)) {
                $comment = 'CryptoPayr status: ' . $status . ($tid ? '; tid ' . $tid : '') . $note;
                $this->model_checkout_order->addHistory($orderId, $ocStatus, $comment, true);
            }
        } else {
            $this->log->write("CryptoPayr callback: no mapped status for '$status' (order #$orderId).");
        }

        $this->response->addHeader('Content-Type: application/json');
        $this->response->setOutput(json_encode(['status' => 'ok']));
    }

    /**
     * Whether the order history already holds a CryptoPayr line for this
     * transaction (both $needle and the tid appear in one comment).
     */
    private function historyHas(int $orderId, string $needle, string $tid): bool
    {
        $like = function (string $s): string {
            return $this->db->escape(addcslashes($s, '\\%_'));
        };
        $sql = "SELECT COUNT(*) AS total FROM `" . DB_PREFIX . "order_history` WHERE `order_id` = '" . (int) $orderId . "'"
            . " AND `comment` LIKE '%" . $like($needle) . "%'";
        if ($tid !== '') {
            $sql .= " AND `comment` LIKE '%" . $like($tid) . "%'";
        }
        $query = $this->db->query($sql);

        return !empty($query->row['total']);
    }

    /**
     * Verify X-CryptoPayr-Signature = HMAC-SHA256(raw body, api_key).
     */
    private function isSignatureValid(string $raw, array $data): bool
    {
        $signature = $this->header('X-CryptoPayr-Signature');
        if ($signature === '') {
            return false;
        }
        $apiKey   = (string) $this->config->get(self::API_KEY);
        $expected = hash_hmac('sha256', $raw, $apiKey);

        return hash_equals($expected, $signature);
    }

    private function header(string $name): string
    {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        if (!empty($_SERVER[$key])) {
            return (string) $_SERVER[$key];
        }
        if (function_exists('getallheaders')) {
            foreach (getallheaders() as $hk => $hv) {
                if (strcasecmp($hk, $name) === 0) {
                    return (string) $hv;
                }
            }
        }
        return '';
    }

    private function link(string $route): string
    {
        return $this->config->get('config_url') . 'index.php?route=' . $route;
    }
}
