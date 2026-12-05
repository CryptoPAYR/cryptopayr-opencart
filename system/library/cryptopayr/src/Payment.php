<?php
/**
 * CryptoPayr API client — high-level payment methods.
 *
 * Usage:
 *   $client = new CryptopayrPayment($apiKey, $baseUrl);
 *   $data   = $client->create([
 *       'amount'   => '49.00',
 *       'currency' => 'USD',
 *       'metadata' => (string) $orderId,
 *       'webhook_url' => '...', 'success_url' => '...', 'cancel_url' => '...',
 *   ]);
 *   // $data['checkout_url'], $data['tid']
 */
require_once __DIR__ . '/RequestBuilder.php';

final class CryptopayrPayment
{
    /** @var CryptopayrRequestBuilder */
    private $request;

    public function __construct(string $apiKey, string $baseUrl = CryptopayrRequestBuilder::DEFAULT_BASE_URL)
    {
        $this->request = new CryptopayrRequestBuilder($apiKey, $baseUrl);
    }

    /**
     * Create a hosted-checkout payment. Returns the `data` payload, which
     * includes `checkout_url` and `tid`.
     *
     * @throws CryptopayrRequestException
     */
    public function create(array $data)
    {
        return $this->request->post('api/v1/payment/create', $data);
    }
}
