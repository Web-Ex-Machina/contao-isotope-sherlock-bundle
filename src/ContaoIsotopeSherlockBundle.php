<?php

declare(strict_types=1);

namespace ContaoIsotopeSherlockBundle;

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

/**
 * Configures the bundle.
 *
 * @author Web ex Machina <https://www.webexmachina.fr>
 */
class ContaoIsotopeSherlockBundle extends AbstractBundle
{
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $container->import('../config/services.yaml');
    }
}
