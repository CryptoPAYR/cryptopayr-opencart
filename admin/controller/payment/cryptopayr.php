<?php
namespace Opencart\Admin\Controller\Extension\Cryptopayr\Payment;

/**
 * CryptoPayr payment extension — admin settings controller.
 */
class Cryptopayr extends \Opencart\System\Engine\Controller
{
    private $error = [];

    const API_KEY         = 'payment_cryptopayr_api_key';
    const URL             = 'payment_cryptopayr_url';
    const TITLE           = 'payment_cryptopayr_title';
    const ORDER_STATUS    = 'payment_cryptopayr_order_status_id';
    const PAID_STATUS     = 'payment_cryptopayr_paid_status_id';
    const REFUNDED_STATUS = 'payment_cryptopayr_refunded_status_id';
    const UNDERPAID_STATUS = 'payment_cryptopayr_underpaid_status_id';
    const COMPLETE_UNDERPAID = 'payment_cryptopayr_complete_underpaid';
    const STATUS          = 'payment_cryptopayr_status';
    const SORT_ORDER      = 'payment_cryptopayr_sort_order';

    const FIELDS = [
        self::API_KEY,
        self::URL,
        self::TITLE,
        self::ORDER_STATUS,
        self::PAID_STATUS,
        self::REFUNDED_STATUS,
        self::UNDERPAID_STATUS,
        self::COMPLETE_UNDERPAID,
        self::STATUS,
        self::SORT_ORDER,
    ];

    public function index(): void
    {
        $data = $this->load->language('extension/cryptopayr/payment/cryptopayr');
        $this->document->setTitle($this->language->get('heading_title'));
        $this->load->model('setting/setting');

        $data['breadcrumbs'] = [];
        $data['breadcrumbs'][] = [
            'text' => $this->language->get('text_home'),
            'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'], true),
        ];
        $data['breadcrumbs'][] = [
            'text' => $this->language->get('text_payment'),
            'href' => $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=payment', true),
        ];
        $data['breadcrumbs'][] = [
            'text' => $this->language->get('heading_title'),
            'href' => $this->url->link('extension/cryptopayr/payment/cryptopayr', 'user_token=' . $this->session->data['user_token'], true),
        ];

        $data['action'] = $this->url->link('extension/cryptopayr/payment/cryptopayr.save', 'user_token=' . $this->session->data['user_token'], true);
        $data['cancel'] = $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=payment', true);

        foreach (self::FIELDS as $field) {
            $value = null;
            if (isset($this->request->post[$field])) {
                $value = $this->request->post[$field];
            } elseif ($this->config->get($field) !== null) {
                $value = $this->config->get($field);
            }
            $data[$field] = $value;
        }

        // Sensible default for the gateway base URL.
        if (!$data[self::URL]) {
            $data[self::URL] = 'https://cryptopayr.com';
        }

        // The webhook URL the merchant pastes into their CryptoPayr account is
        // set automatically per order, but we surface the callback for reference.
        $data['callback_url'] = HTTP_CATALOG . 'index.php?route=extension/cryptopayr/payment/cryptopayr.callback';

        $this->load->model('localisation/order_status');
        $data['order_statuses'] = [['order_status_id' => 0, 'name' => '— ' . $this->language->get('text_none') . ' —']];
        $data['order_statuses'] = array_merge(
            $data['order_statuses'],
            $this->model_localisation_order_status->getOrderStatuses()
        );

        $data['header']      = $this->load->controller('common/header');
        $data['column_left'] = $this->load->controller('common/column_left');
        $data['footer']      = $this->load->controller('common/footer');

        $this->response->setOutput($this->load->view('extension/cryptopayr/payment/cryptopayr', $data));
    }

    public function save(): void
    {
        $this->load->language('extension/cryptopayr/payment/cryptopayr');
        $json = [];

        if (!$this->user->hasPermission('modify', 'extension/cryptopayr/payment/cryptopayr')) {
            $json['error'] = $this->language->get('error_permission');
        }

        $post = [];
        foreach (self::FIELDS as $field) {
            $post[$field] = isset($this->request->post[$field]) ? $this->request->post[$field] : '';
        }

        if (empty($json) && empty($post[self::API_KEY])) {
            $json['error'] = $this->language->get('error_api_key');
        }

        if (empty($json)) {
            $this->load->model('setting/setting');
            $this->model_setting_setting->editSetting('payment_cryptopayr', $post);
            $json['success'] = $this->language->get('text_success');
        }

        $this->response->addHeader('Content-Type: application/json');
        $this->response->setOutput(json_encode($json));
    }

    public function install(): void {}

    public function uninstall(): void {}
}
