<?php
/**
 * CryptoPayr API client — low-level HTTP/JSON request builder.
 *
 * CryptoPayr authenticates with a single Bearer API key. Every endpoint returns
 * a JSON envelope of the shape:
 *   { "status": "success"|"failed", "message": "...", "data": {...}, "timestamp": 0 }
 * On failure the envelope carries an "error" string and a non-200 HTTP code.
 */
require_once __DIR__ . '/RequestBuilderException.php';

final class CryptopayrRequestBuilder
{
    const DEFAULT_BASE_URL = 'https://cryptopayr.com';

    /** @var string */
    private $apiKey;

    /** @var string */
    private $baseUrl;

    public function __construct(string $apiKey, string $baseUrl = self::DEFAULT_BASE_URL)
    {
        $this->apiKey  = $apiKey;
        $this->baseUrl = rtrim($baseUrl !== '' ? $baseUrl : self::DEFAULT_BASE_URL, '/');
    }

    /**
     * POST a JSON body to an API path and return the decoded `data` payload.
     *
     * @throws CryptopayrRequestException
     */
    public function post(string $path, array $data = [])
    {
        $url  = $this->baseUrl . '/' . ltrim($path, '/');
        $body = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL            => $url,
            CURLOPT_POST           => 1,
            CURLOPT_POSTFIELDS     => $body,
            CURLOPT_RETURNTRANSFER => 1,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_HTTPHEADER     => [
                'Accept: application/json',
                'Content-Type: application/json',
                'Authorization: Bearer ' . $this->apiKey,
            ],
        ]);

        $response = curl_exec($curl);
        $httpCode = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);

        if ($response === false) {
            $err = curl_error($curl);
            curl_close($curl);
            throw new CryptopayrRequestException('Connection error: ' . $err, $httpCode, $path);
        }
        curl_close($curl);

        $json = json_decode((string) $response, true);
        if (!is_array($json)) {
            throw new CryptopayrRequestException('Invalid JSON response from CryptoPayr', $httpCode, $path);
        }

        $status = $json['status'] ?? '';
        if ($httpCode !== 200 || $status !== 'success') {
            $message = $json['error'] ?? ($json['message'] ?? 'CryptoPayr request failed');
            throw new CryptopayrRequestException($message, $httpCode, $path, $json['errors'] ?? []);
        }

        return $json['data'] ?? [];
    }
}
