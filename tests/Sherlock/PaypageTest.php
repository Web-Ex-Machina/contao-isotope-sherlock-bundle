<?php

declare(strict_types=1);

namespace ContaoIsotopeSherlockBundle\Tests\Sherlock;

use ContaoIsotopeSherlockBundle\Sherlock\Credentials;
use ContaoIsotopeSherlockBundle\Sherlock\PaypageRequest;
use ContaoIsotopeSherlockBundle\Sherlock\PaypageResponse;
use ContaoIsotopeSherlockBundle\Sherlock\ReturnUrl;
use ContaoIsotopeSherlockBundle\Sherlock\Seal;
use PHPUnit\Framework\TestCase;

class PaypageTest extends TestCase
{
    public function testRequestFieldsAreSealed(): void
    {
        $credentials = new Credentials('123', 'secret', '2');
        $fields = PaypageRequest::fields(['normalReturnUrl' => 'https://example.com', 'amount' => 1250], $credentials);

        $this->assertSame(
            'amount=1250|currencyCode=978|keyVersion=2|merchantId=123|normalReturnUrl=https://example.com|orderChannel=INTERNET',
            base64_decode($fields['Data'], true),
        );
        $this->assertSame('HP_3.4', $fields['InterfaceVersion']);
        $this->assertTrue(Seal::verify($fields['Data'], $fields['Seal'], 'secret'));
    }

    public function testRequestRejectsMissingAmountAndPipes(): void
    {
        $credentials = new Credentials('123', 'secret', '1');

        $this->expectException(\InvalidArgumentException::class);
        PaypageRequest::fields(['normalReturnUrl' => 'https://example.com|x', 'amount' => 1], $credentials);
    }

    public function testResponseIsParsedAndVerified(): void
    {
        $data = base64_encode('responseCode=00|amount=1250|merchantId=123|returnContext=abc=def');
        $response = PaypageResponse::fromPost(['Data' => $data, 'Encode' => 'base64', 'Seal' => Seal::compute($data, 'secret')]);

        $this->assertTrue($response->isSealValid(new Credentials('123', 'secret', '1')));
        $this->assertFalse($response->isSealValid(Credentials::simulation()));
        $this->assertTrue($response->isAccepted());
        $this->assertSame('abc=def', $response->get('returnContext'));
    }

    public function testRefusedResponseIsNotAccepted(): void
    {
        $data = 'responseCode=05|amount=1250';
        $response = PaypageResponse::fromPost(['Data' => $data, 'Seal' => Seal::compute($data, 'secret')]);

        $this->assertFalse($response->isAccepted());
    }

    public function testResponseWithoutSealIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        PaypageResponse::fromPost(['Data' => 'responseCode=00']);
    }

    public function testSimulationCredentialsArePublic(): void
    {
        $this->assertTrue(Credentials::simulation()->isPublic());
        $this->assertFalse((new Credentials('123', 'secret', '1'))->isPublic());
        $this->assertNull(Credentials::fromValues('123', '', '1'));
    }

    public function testFailedUrl(): void
    {
        $this->assertSame(
            'https://shop.test/order/xyz.html?transaction=abc&transaction_state=failed',
            ReturnUrl::failed('https://shop.test/order/xyz.html?transaction=abc&transaction_state=success'),
        );
    }
}
