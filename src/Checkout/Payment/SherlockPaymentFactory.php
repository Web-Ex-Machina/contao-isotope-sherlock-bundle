<?php

declare(strict_types=1);

namespace ContaoIsotopeSherlockBundle\Checkout\Payment;

use Contao\Model;
use ContaoIsotopeSherlockBundle\Sherlock\Credentials;
use Isotope\CoreBundle\Checkout\Payment\AbstractPayment;
use Isotope\CoreBundle\Checkout\Payment\AbstractPaymentFactory;
use Isotope\CoreBundle\Model\PaymentModel;
use Isotope\CoreBundle\Store\Context\StoreContext;
use Plenta\ContaoEncryptionBundle\Classes\Encryption;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * @extends AbstractPaymentFactory<SherlockPayment>
 */
class SherlockPaymentFactory extends AbstractPaymentFactory
{
    public function __construct(
        #[Autowire(service: 'plenta.encryption')]
        private readonly Encryption $encryption,
    ) {
    }

    /**
     * @param PaymentModel $model
     */
    protected function doCreate(Model $model, StoreContext $context): AbstractPayment
    {
        return new SherlockPayment(
            (int) $model->id,
            $this->credentials($model, 'sherlock_'),
            $this->credentials($model, 'sherlock_test_'),
            (bool) $model->sherlock_transaction_reference,
            (string) $model->processing_status,
            (string) $model->paid_status,
            (string) $model->failed_status,
            $context,
        );
    }

    private function credentials(Model $model, string $prefix): Credentials|null
    {
        return Credentials::fromValues(
            $this->decrypt($model->{$prefix.'merchant_id'}),
            $this->decrypt($model->{$prefix.'key_secret'}),
            $this->decrypt($model->{$prefix.'key_version'}),
        );
    }

    private function decrypt(mixed $value): string
    {
        $value = (string) $value;

        return '' === $value ? '' : $this->encryption->decrypt($value);
    }
}
