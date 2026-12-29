<?php

declare(strict_types=1);

namespace ContaoIsotopeSherlockBundle\ContaoManager;

use Contao\CoreBundle\ContaoCoreBundle;
use Contao\ManagerPlugin\Bundle\BundlePluginInterface;
use Contao\ManagerPlugin\Bundle\Config\BundleConfig;
use Contao\ManagerPlugin\Bundle\Parser\ParserInterface;
use Contao\ManagerPlugin\Routing\RoutingPluginInterface;
use ContaoIsotopeSherlockBundle\ContaoIsotopeSherlockBundle;
use Isotope\CoreBundle\IsotopeBundle;
use Plenta\ContaoEncryptionBundle\PlentaContaoEncryptionBundle;
use Symfony\Component\Config\Loader\LoaderResolverInterface;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\Routing\RouteCollection;

/**
 * Plugin for the Contao Manager.
 *
 * @author Web ex Machina <https://www.webexmachina.fr>
 */
class Plugin implements BundlePluginInterface, RoutingPluginInterface
{
    public function getBundles(ParserInterface $parser): array
    {
        return [
            BundleConfig::create(ContaoIsotopeSherlockBundle::class)
                ->setLoadAfter([
                    ContaoCoreBundle::class,
                    IsotopeBundle::class,
                    PlentaContaoEncryptionBundle::class,
                ])
                ->setReplace(['isotope-sherlock']),
        ];
    }

    public function getRouteCollection(LoaderResolverInterface $resolver, KernelInterface $kernel): RouteCollection|null
    {
        return $resolver
            ->resolve(__DIR__.'/../Controller', 'attribute')
            ?->load(__DIR__.'/../Controller', 'attribute')
        ;
    }
}
