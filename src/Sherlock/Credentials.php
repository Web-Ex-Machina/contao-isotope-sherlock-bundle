<?php

declare(strict_types=1);

namespace ContaoIsotopeSherlockBundle\Sherlock;

final readonly class Credentials
{
    /**
     * Public keys of Sherlock's simulation shop. Everybody knows them, so a
     * response sealed with them proves nothing.
     *
     * @see https://sherlocks-documentation.secure.lcl.fr/fr/sherlocks-paypage-post.html#Etape-3-Tester-sur-l-environnement-de-simulation_
     */
    private const SIMULATION_MERCHANT_ID = '002016000000001';

    private const SIMULATION_SECRET_KEY = '002016000000001_KEY1';

    private const SIMULATION_KEY_VERSION = '1';

    public function __construct(
        public string $merchantId,
        public string $secretKey,
        public string $keyVersion,
    ) {
    }

    public static function simulation(): self
    {
        return new self(self::SIMULATION_MERCHANT_ID, self::SIMULATION_SECRET_KEY, self::SIMULATION_KEY_VERSION);
    }

    public static function fromValues(string $merchantId, string $secretKey, string $keyVersion): self|null
    {
        if ('' === trim($merchantId) || '' === trim($secretKey)) {
            return null;
        }

        return new self(trim($merchantId), trim($secretKey), trim($keyVersion) ?: '1');
    }

    public function isPublic(): bool
    {
        return self::SIMULATION_SECRET_KEY === $this->secretKey;
    }
}
