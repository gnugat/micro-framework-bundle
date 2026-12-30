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

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Kernel\FileLocator;
use Symfony\Component\HttpKernel\CacheClearer\CacheClearerInterface;
use Symfony\Component\HttpKernel\CacheWarmer\CacheWarmerInterface;
use Symfony\Component\HttpKernel\Config\FileLocator as HttpKernelFileLocator;
use Symfony\Component\HttpKernel\DataCollector\DataCollectorInterface;

trait HttpKernelTrait
{
    private function loadHttpKernel(array $configs, ContainerBuilder $container): void
    {
        $container->registerForAutoconfiguration(DataCollectorInterface::class)
            ->addTag('data_collector');
        $container->registerForAutoconfiguration(CacheClearerInterface::class)
            ->addTag('kernel.cache_clearer');
        $container->registerForAutoconfiguration(CacheWarmerInterface::class)
            ->addTag('kernel.cache_warmer');

        // Since Symfony 8.1, it replaces the one from the HttpKernel component
        if (class_exists(FileLocator::class)) {
            $container->getDefinition('file_locator')->setClass(FileLocator::class);
            $container->setAlias(FileLocator::class, 'file_locator');
            $container->getAlias(HttpKernelFileLocator::class)
                ->setDeprecated('gnugat/micro-framework-bundle', '0.10.1', 'The "%alias_id%" alias is deprecated, use "'.FileLocator::class.'" instead.');
        }
    }
}
