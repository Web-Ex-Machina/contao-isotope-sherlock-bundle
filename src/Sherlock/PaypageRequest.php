<?php

declare(strict_types=1);

namespace ContaoIsotopeSherlockBundle\Sherlock;

/**
 * Builds the fields of the Paypage POST form (paymentInit).
 *
 * InterfaceVersion and Seal sit next to Data, not inside it, whatever the
 * data dictionary says: LCL rejects the request otherwise.
 */
final class PaypageRequest
{
    public const INTERFACE_VERSION = 'HP_3.4';

    /**
     * @param array<string, scalar> $data
     *
     * @return array<string, string>
     */
    public static function fields(array $data, Credentials $credentials, string $algorithm = Seal::DEFAULT_ALGORITHM): array
    {
        $data['merchantId'] = $credentials->merchantId;
        $data['keyVersion'] = $credentials->keyVersion;
        $data['currencyCode'] ??= '978';
        $data['orderChannel'] ??= 'INTERNET';

        foreach (['amount', 'normalReturnUrl'] as $mandatory) {
            if (!isset($data[$mandatory]) || '' === (string) $data[$mandatory]) {
                throw new \InvalidArgumentException(\sprintf('"%s" is missing.', $mandatory));
            }
        }

        $encoded = base64_encode(self::serialize($data));

        return [
            'Data' => $encoded,
            'InterfaceVersion' => self::INTERFACE_VERSION,
            'Encode' => 'base64',
            'SealAlgorithm' => $algorithm,
            'Seal' => Seal::compute($encoded, $credentials->secretKey, $algorithm),
        ];
    }

    /**
     * @param array<string, scalar> $data
     */
    public static function serialize(array $data): string
    {
        ksort($data);

        $parts = [];

        foreach ($data as $key => $value) {
            $value = (string) $value;

            if (str_contains($value, '|')) {
                throw new \InvalidArgumentException(\sprintf('"%s" must not contain a "|".', $key));
            }

            $parts[] = $key.'='.$value;
        }

        return mb_convert_encoding(implode('|', $parts), 'UTF-8');
    }
}
