<?php

/*
 * This file is part of the gnugat/micro-framework-bundle package.
 *
 * (c) Loïc Faugeron <faugeron.loic@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Gnugat\MicroFrameworkBundle\DependencyInjection\Extension;

use Symfony\Component\Config\Resource\SelfCheckingResourceChecker;
use Symfony\Component\Config\ResourceCheckerInterface;
use Symfony\Component\DependencyInjection\Argument\TaggedIteratorArgument;
use Symfony\Component\DependencyInjection\ContainerBuilder;

trait ConfigTrait
{
    private function loadConfig(array $configs, ContainerBuilder $container): void
    {
        $container->registerForAutoconfiguration(ResourceCheckerInterface::class)
            ->addTag('config_cache.resource_checker');

        // Checking if the cached routes are still up to date is only needed when debugging
        if ($container->getParameter('kernel.debug')) {
            $container->register('config.resource.self_checking_resource_checker', SelfCheckingResourceChecker::class)
                ->addTag('config_cache.resource_checker', ['priority' => -990]);
            $container->getDefinition('config_cache_factory')
                ->setArguments([new TaggedIteratorArgument('config_cache.resource_checker')]);
        }
    }
}
