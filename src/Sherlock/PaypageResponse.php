<?php

declare(strict_types=1);

namespace ContaoIsotopeSherlockBundle\Sherlock;

/**
 * Response POSTed by Sherlock to normalReturnUrl and automaticResponseUrl.
 *
 * Fields are readable before the seal is checked (to find the order), but
 * nothing must be trusted until isSealValid() returned true.
 */
final class PaypageResponse
{
    public const RESPONSE_CODE_ACCEPTED = '00';

    /**
     * @param array<string, string> $fields
     */
    private function __construct(
        private readonly string $rawData,
        private readonly string $seal,
        private readonly string $sealAlgorithm,
        private readonly array $fields,
    ) {
    }

    /**
     * @param array<string, mixed> $post
     */
    public static function fromPost(array $post): self
    {
        $data = $post['Data'] ?? null;
        $seal = $post['Seal'] ?? null;

        if (!\is_string($data) || '' === $data || !\is_string($seal) || '' === $seal) {
            throw new \InvalidArgumentException('Missing Data or Seal.');
        }

        $encode = \is_string($post['Encode'] ?? null) ? $post['Encode'] : '';
        $algorithm = \is_string($post['SealAlgorithm'] ?? null) && '' !== $post['SealAlgorithm'] ? $post['SealAlgorithm'] : Seal::DEFAULT_ALGORITHM;

        return new self($data, $seal, $algorithm, self::parse(self::decode($data, $encode)));
    }

    public function isSealValid(Credentials $credentials): bool
    {
        return Seal::verify($this->rawData, $this->seal, $credentials->secretKey, $this->sealAlgorithm);
    }

    public function get(string $key): string|null
    {
        return $this->fields[$key] ?? null;
    }

    /**
     * @return array<string, string>
     */
    public function all(): array
    {
        return $this->fields;
    }

    public function isAccepted(): bool
    {
        return self::RESPONSE_CODE_ACCEPTED === $this->get('responseCode');
    }

    private static function decode(string $data, string $encode): string
    {
        $decoded = match (strtolower($encode)) {
            'base64' => base64_decode($data, true),
            'base64url' => base64_decode(strtr($data, '-_', '+/'), true),
            default => $data,
        };

        if (false === $decoded) {
            throw new \InvalidArgumentException('Data cannot be decoded.');
        }

        return $decoded;
    }

    /**
     * @return array<string, string>
     */
    private static function parse(string $data): array
    {
        $fields = [];

        foreach (explode('|', $data) as $item) {
            if (!str_contains($item, '=')) {
                continue;
            }

            [$key, $value] = explode('=', $item, 2);
            $fields[trim($key)] = $value;
        }

        return $fields;
    }
}
