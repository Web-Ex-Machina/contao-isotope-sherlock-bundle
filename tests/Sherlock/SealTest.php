<?php

declare(strict_types=1);

namespace ContaoIsotopeSherlockBundle\Tests\Sherlock;

use ContaoIsotopeSherlockBundle\Sherlock\Seal;
use PHPUnit\Framework\TestCase;

class SealTest extends TestCase
{
    public function testComputesHmacSha256ByDefault(): void
    {
        $this->assertSame(hash_hmac('sha256', 'data', 'secret'), Seal::compute('data', 'secret'));
    }

    public function testVerifiesSealCaseInsensitively(): void
    {
        $seal = strtoupper(Seal::compute('data', 'secret', 'HMAC-SHA-512'));

        $this->assertTrue(Seal::verify('data', $seal, 'secret', 'HMAC-SHA-512'));
    }

    public function testRejectsWrongSealKeyOrAlgorithm(): void
    {
        $seal = Seal::compute('data', 'secret');

        $this->assertFalse(Seal::verify('data2', $seal, 'secret'));
        $this->assertFalse(Seal::verify('data', $seal, 'other'));
        $this->assertFalse(Seal::verify('data', $seal, ''));
        $this->assertFalse(Seal::verify('data', hash_hmac('sha1', 'data', 'secret'), 'secret', 'HMAC-SHA-1'));
    }
}
