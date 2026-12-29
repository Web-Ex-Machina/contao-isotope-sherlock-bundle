<?php

declare(strict_types=1);

namespace ContaoIsotopeSherlockBundle\Sherlock;

/**
 * HMAC seal used by the Sips 2.0 Paypage (Sherlock's, Mercanet, Sogenactif…).
 *
 * Standalone on purpose: no Contao or Isotope dependency, so other Sips/Worldline
 * payment bundles can reuse it.
 *
 * @see https://sherlocks-documentation.secure.lcl.fr/fr/guide-de-demarrage-rapide.html#Verifier-secu-reponse_
 */
final class Seal
{
    public const DEFAULT_ALGORITHM = 'HMAC-SHA-256';

    /**
     * Sips algorithm name => PHP hash name. SHA-1 is left out on purpose.
     */
    private const ALGORITHMS = [
        'HMAC-SHA-256' => 'sha256',
        'HMAC-SHA-512' => 'sha512',
    ];

    public static function supports(string $algorithm): bool
    {
        return isset(self::ALGORITHMS[strtoupper($algorithm)]);
    }

    /**
     * Seal of the Data field, exactly as sent or received (encoded if Encode is set).
     */
    public static function compute(string $data, string $secretKey, string $algorithm = self::DEFAULT_ALGORITHM): string
    {
        $algorithm = strtoupper($algorithm);

        if (!isset(self::ALGORITHMS[$algorithm])) {
            throw new \InvalidArgumentException(\sprintf('Unsupported seal algorithm "%s".', $algorithm));
        }

        return hash_hmac(self::ALGORITHMS[$algorithm], $data, $secretKey);
    }

    public static function verify(string $data, string $seal, string $secretKey, string $algorithm = self::DEFAULT_ALGORITHM): bool
    {
        if ('' === $seal || '' === $secretKey || !self::supports($algorithm)) {
            return false;
        }

        return hash_equals(self::compute($data, $secretKey, $algorithm), strtolower(trim($seal)));
    }
}
