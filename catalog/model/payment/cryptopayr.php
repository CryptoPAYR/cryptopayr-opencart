<?php
namespace Opencart\Catalog\Model\Extension\Cryptopayr\Payment;

class Cryptopayr extends \Opencart\System\Engine\Model
{
    public function getMethods(array $address = []): array
    {
        if (!$this->config->get('payment_cryptopayr_status')) {
            return [];
        }

        $title = $this->config->get('payment_cryptopayr_title');

        $option_data['cryptopayr'] = [
            'code' => 'cryptopayr.cryptopayr',
            'name' => ($title ?: 'Crypto (CryptoPayr)'),
        ];

        return [
            'code'       => 'cryptopayr',
            'name'       => ($title ?: 'Crypto (CryptoPayr)'),
            'option'     => $option_data,
            'sort_order' => $this->config->get('payment_cryptopayr_sort_order'),
        ];
    }
}
