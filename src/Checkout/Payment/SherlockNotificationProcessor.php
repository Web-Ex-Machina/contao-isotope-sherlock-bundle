<?php

declare(strict_types=1);

namespace ContaoIsotopeSherlockBundle\Checkout\Payment;

use ContaoIsotopeSherlockBundle\Sherlock\CurrencyCode;
use ContaoIsotopeSherlockBundle\Sherlock\NotificationResult;
use ContaoIsotopeSherlockBundle\Sherlock\PaypageResponse;
use Isotope\CoreBundle\Model\OrderTransactionEventModel;
use Isotope\CoreBundle\Model\OrderTransactionModel;
use Isotope\CoreBundle\ProductCollection\Order\Order;
use Isotope\CoreBundle\ProductCollection\Order\OrderFactory;
use Isotope\CoreBundle\ProductCollection\OrderTransaction\OrderTransactionHandler;
use Isotope\CoreBundle\Store\OrderManager;
use Monolog\Attribute\WithMonologChannel;
use Psr\Log\LoggerInterface;

/**
 * Handles a Sherlock response, from the customer's browser (normalReturnUrl)
 * or from Sherlock's server (automaticResponseUrl). Both may arrive, in any
 * order: the first one wins, the second one changes nothing.
 */
#[WithMonologChannel('isotope.payment.sherlock')]
class SherlockNotificationProcessor
{
    public function __construct(
        private readonly OrderFactory $orderFactory,
        private readonly OrderTransactionHandler $orderTransactionHandler,
        private readonly OrderManager $orderManager,
        private readonly LoggerInterface|null $logger = null,
    ) {
    }

    /**
     * @param array<string, mixed> $post
     */
    public function process(array $post): NotificationResult
    {
        try {
            $response = PaypageResponse::fromPost($post);
        } catch (\InvalidArgumentException $exception) {
            $this->logger?->warning('Sherlock: invalid response ('.$exception->getMessage().').');

            return NotificationResult::Invalid;
        }

        $transactionModel = OrderTransactionModel::findByUniqid((string) $response->get('returnContext'));
        $order = $transactionModel ? $this->orderFactory->loadFromId((int) $transactionModel->pid) : null;
        $payment = $order?->getPaymentMethod();

        if (!$payment instanceof SherlockPayment || $payment->getId() !== (int) $transactionModel->payment_id) {
            $this->logger?->warning('Sherlock: no Sherlock transaction found for "'.$response->get('returnContext').'".');

            return NotificationResult::Invalid;
        }

        $credentials = $payment->getCredentials();

        if (null === $credentials || !$response->isSealValid($credentials) || $response->get('merchantId') !== $credentials->merchantId) {
            $this->logger?->error('Sherlock: seal or merchant ID does not match for order ID "'.$order->getId().'".');

            return NotificationResult::Invalid;
        }

        $result = NotificationResult::Invalid;

        $this->orderTransactionHandler->handleEvent(
            $transactionModel,
            $response->all(),
            function (Order $order, OrderTransactionModel $transactionModel) use ($response, $payment, $credentials, &$result): void {
                // Reload inside the lock: the other response may have been handled meanwhile
                $transactionModel->refresh();

                if ($transactionModel->status) {
                    if ('paid' !== $transactionModel->status && $response->isAccepted()) {
                        $this->logger?->error('Sherlock: payment accepted for order ID "'.$order->getId().'" but its transaction was already '.$transactionModel->status.'. Check the payment manually.');
                    }

                    $this->logger?->info('Sherlock: transaction for order ID "'.$order->getId().'" already handled ('.$transactionModel->status.').');
                    $result = 'paid' === $transactionModel->status ? NotificationResult::Accepted : NotificationResult::Refused;

                    return;
                }

                if (!$response->isAccepted()) {
                    $transactionModel->status = 'cancelled';
                    $transactionModel->save();

                    $this->orderManager->updateOrder($order->getId(), ['transaction_status' => $payment->getFailedStatus()]);
                    $this->logger?->info('Sherlock: payment refused for order ID "'.$order->getId().'" (response code '.$response->get('responseCode').').');
                    $result = NotificationResult::Refused;

                    return;
                }

                if (!$this->matchesOrder($response, $order)) {
                    $this->logger?->error('Sherlock: amount or currency does not match for order ID "'.$order->getId().'".');

                    return;
                }

                // Public simulation keys: anybody can forge this response
                if ($credentials->isPublic()) {
                    $this->orderManager->updateOrder($order->getId(), ['transaction_status' => $payment->getProcessingStatus()]);
                    $this->logger?->warning('Sherlock: order ID "'.$order->getId().'" paid with the public simulation keys, not marked as paid.');
                    $result = NotificationResult::Accepted;

                    return;
                }

                $transactionModel->status = 'paid';
                $transactionModel->completed = time();
                $transactionModel->save();

                $this->orderManager->updateOrder($order->getId(), [
                    'transaction_status' => $payment->getPaidStatus(),
                    'date_paid' => time(),
                ]);

                $this->logger?->info('Sherlock: order ID "'.$order->getId().'" paid (transaction '.$response->get('transactionReference').').');
                $result = NotificationResult::Accepted;
            },
        );

        return $result;
    }

    private function matchesOrder(PaypageResponse $response, Order $order): bool
    {
        $currency = $order->getContext()->getCurrency();

        return CurrencyCode::numeric($currency->getCode()) === $response->get('currencyCode')
            && (string) $currency->getAmountInMinorUnits((float) $order->getTotal()?->getTotalPrice()) === $response->get('amount');
    }
}
