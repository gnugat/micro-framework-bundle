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

use Symfony\Component\DependencyInjection\ChildDefinition;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Attribute\Cache;
use Symfony\Component\HttpKernel\Attribute\IsSignatureValid;
use Symfony\Component\HttpKernel\CacheClearer\CacheClearerInterface;
use Symfony\Component\HttpKernel\CacheWarmer\CacheWarmerInterface;
use Symfony\Component\HttpKernel\DataCollector\DataCollectorInterface;
use Symfony\Component\HttpKernel\EventListener\CacheAttributeListener;
use Symfony\Component\HttpKernel\EventListener\IsSignatureValidAttributeListener;

trait HttpKernelTrait
{
    /**
     * They're read by listeners that this bundle doesn't have.
     */
    private const CONTROLLER_ATTRIBUTES = [
        Cache::class => CacheAttributeListener::class,
        IsSignatureValid::class => IsSignatureValidAttributeListener::class, // Since Symfony 7.4
    ];

    private function loadHttpKernel(array $configs, ContainerBuilder $container): void
    {
        $container->registerForAutoconfiguration(DataCollectorInterface::class)
            ->addTag('data_collector');
        $container->registerForAutoconfiguration(CacheClearerInterface::class)
            ->addTag('kernel.cache_clearer');
        $container->registerForAutoconfiguration(CacheWarmerInterface::class)
            ->addTag('kernel.cache_warmer');

        foreach (self::CONTROLLER_ATTRIBUTES as $class => $listener) {
            if (!class_exists($class)) {
                continue;
            }
            $container->registerAttributeForAutoconfiguration($class, static function (ChildDefinition $definition, object $attribute, \ReflectionClass|\ReflectionMethod $reflector) use ($listener): void {
                $definition->addTag('gnugat_micro_framework.controller_attribute', [
                    'attribute' => $attribute::class,
                    'listener' => $listener,
                    'used_on' => $reflector instanceof \ReflectionMethod ? "{$reflector->class}::{$reflector->name}()" : $reflector->name,
                ]);
            });
        }
    }
}
