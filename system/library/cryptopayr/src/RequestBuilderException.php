<?php
/**
 * CryptoPayr API client — exception type.
 * Carries the HTTP status, the endpoint, and any field-level validation errors.
 */
final class CryptopayrRequestException extends \Exception
{
    /** @var string */
    private $endpoint;

    /** @var array */
    private $errors;

    public function __construct($message, $code = 0, $endpoint = '', $errors = [], $previous = null)
    {
        $this->endpoint = $endpoint;
        $this->errors   = is_array($errors) ? $errors : [];
        parent::__construct($message, (int) $code, $previous);
    }

    public function getEndpoint(): string
    {
        return $this->endpoint;
    }

    public function getErrors(): array
    {
        return $this->errors;
    }
}
