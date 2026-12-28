<?php

declare(strict_types=1);

namespace ContaoIsotopeSherlockBundle\Checkout\Payment;

use ContaoIsotopeSherlockBundle\Controller\SherlockController;
use ContaoIsotopeSherlockBundle\Sherlock\Credentials;
use ContaoIsotopeSherlockBundle\Sherlock\CurrencyCode;
use ContaoIsotopeSherlockBundle\Sherlock\PaypageRequest;
use Isotope\CoreBundle\Checkout\Payment\AbstractPayment;
use Isotope\CoreBundle\DependencyInjection\Attribute\AsPayment;
use Isotope\CoreBundle\HttpFoundation\PaymentResult;
use Isotope\CoreBundle\Model\OrderTransactionModel;
use Isotope\CoreBundle\ProductCollection\Order\Order;
use Isotope\CoreBundle\Store\Context\StoreContext;
use Isotope\CoreBundle\Twig\TemplateMarkup;
use Isotope\CoreBundle\Twig\TemplateMarkupFactory;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\UriSigner;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

#[AsPayment(type: 'sherlock', factory: SherlockPaymentFactory::class)]
class SherlockPayment extends AbstractPayment
{
    public const URL_PRODUCTION = 'https://sherlocks-payment-webinit.secure.lcl.fr/paymentInit';

    public const URL_SIMULATION = 'https://sherlocks-payment-webinit-simu.secure.lcl.fr/paymentInit';

    public function __construct(
        int $id,
        private readonly Credentials|null $credentials,
        private readonly Credentials|null $testCredentials,
        private readonly bool $sendTransactionReference,
        private readonly string $processingStatus,
        private readonly string $paidStatus,
        private readonly string $failedStatus,
        StoreContext $context,
    ) {
        parent::__construct($id, $context);
    }

    #[\Override]
    public static function getSubscribedServices(): array
    {
        return [
            ...parent::getSubscribedServices(),
            UrlGeneratorInterface::class,
            UriSigner::class,
            TemplateMarkupFactory::class,
            TranslatorInterface::class,
        ];
    }

    /**
     * Keys used to seal requests and check responses.
     *
     * In test mode, the shop's own test keys are used. Without them, the public
     * simulation keys are used, and orders are never marked as paid.
     */
    public function getCredentials(): Credentials|null
    {
        if ($this->isDebug()) {
            return $this->testCredentials ?? Credentials::simulation();
        }

        return $this->credentials;
    }

    public function getPaymentUrl(): string
    {
        return $this->isDebug() ? self::URL_SIMULATION : self::URL_PRODUCTION;
    }

    public function getProcessingStatus(): string
    {
        return $this->processingStatus;
    }

    public function getPaidStatus(): string
    {
        return $this->paidStatus;
    }

    public function getFailedStatus(): string
    {
        return $this->failedStatus;
    }

    public function hasError(): bool
    {
        return null === $this->getCredentials();
    }

    public function review(): TemplateMarkup|null
    {
        return null;
    }

    public function process(Order $order, OrderTransactionModel $transactionModel, string $returnUrl, string $errorUrl): PaymentResult
    {
        $credentials = $this->getCredentials();
        $currency = $order->getContext()->getCurrency();
        $currencyCode = CurrencyCode::numeric($currency->getCode());

        if (null === $credentials) {
            return $this->error('WEM.isotopeSherlock.missingCredentials');
        }

        if (null === $currencyCode) {
            return $this->error('WEM.isotopeSherlock.unsupportedCurrency');
        }

        $urlGenerator = $this->get(UrlGeneratorInterface::class);

        $data = [
            'amount' => $currency->getAmountInMinorUnits((float) $order->getTotal()?->getTotalPrice()),
            'currencyCode' => $currencyCode,
            'orderId' => (string) $order->getId(),
            // Sent back in the response, used to find the transaction again
            'returnContext' => $transactionModel->uniqid,
            'normalReturnUrl' => $this->get(UriSigner::class)->sign($urlGenerator->generate(
                SherlockController::RETURN_ROUTE,
                ['target' => $returnUrl],
                UrlGeneratorInterface::ABSOLUTE_URL,
            )),
            'automaticResponseUrl' => $urlGenerator->generate(SherlockController::NOTIFY_ROUTE, [], UrlGeneratorInterface::ABSOLUTE_URL),
        ];

        if ($email = $order->getBillingAddress()?->email) {
            $data['customerContact.email'] = $email;
        }

        // Mandatory on the simulation shop, optional contract option in production
        if ($this->isDebug() || $this->sendTransactionReference) {
            $data['transactionReference'] = str_replace('-', '', $transactionModel->uniqid);
        }

        try {
            $fields = PaypageRequest::fields($data, $credentials);
        } catch (\InvalidArgumentException) {
            return $this->error('WEM.isotopeSherlock.invalidRequest');
        }

        return new PaymentResult($this->get(TemplateMarkupFactory::class)->create('@Contao/isotope/payment/sherlock.html.twig', [
            'id' => $this->id,
            'action' => $this->getPaymentUrl(),
            'fields' => $fields,
            'debug' => $this->isDebug(),
        ]));
    }

    /**
     * The customer is back on the success URL. This proves nothing: only a
     * sealed response from Sherlock (see SherlockNotificationProcessor) marks
     * the order as paid.
     */
    public function finalize(Order $order, OrderTransactionModel $transactionModel, Request $request): PaymentResult
    {
        if (!$transactionModel->status) {
            $this->updateTransactionStatus($order->getId(), $this->processingStatus);
        }

        return new PaymentResult();
    }

    public function failed(Order $order, OrderTransactionModel $transactionModel, Request $request): PaymentResult
    {
        // Never cancel a transaction Sherlock confirmed as paid
        if ('paid' === $transactionModel->status) {
            return new PaymentResult();
        }

        $transactionModel->status = 'cancelled';
        $transactionModel->save();

        $this->updateTransactionStatus($order->getId(), $this->failedStatus);

        return new PaymentResult();
    }

    private function error(string $key): PaymentResult
    {
        return new PaymentResult(
            message: $this->get(TranslatorInterface::class)->trans($key, [], 'contao_default'),
            success: false,
        );
    }
}
