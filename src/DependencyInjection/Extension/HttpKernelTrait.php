<?php

declare(strict_types=1);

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
use Symfony\Component\HttpKernel\Attribute\Lock;
use Symfony\Component\HttpKernel\Attribute\RateLimit;
use Symfony\Component\HttpKernel\Attribute\Serialize;
use Symfony\Component\HttpKernel\CacheClearer\CacheClearerInterface;
use Symfony\Component\HttpKernel\CacheWarmer\CacheWarmerInterface;
use Symfony\Component\HttpKernel\DataCollector\DataCollectorInterface;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

trait HttpKernelTrait
{
    /**
     * They're read by listeners that this bundle doesn't have: the last two are in SecurityBundle.
     */
    private const array CONTROLLER_ATTRIBUTES = [
        Cache::class,
        IsSignatureValid::class,
        Lock::class,
        RateLimit::class,
        Serialize::class,
        IsCsrfTokenValid::class,
        IsGranted::class,
    ];

    private function loadHttpKernel(array $configs, ContainerBuilder $container): void
    {
        $container->registerForAutoconfiguration(DataCollectorInterface::class)
            ->addTag('data_collector');
        $container->registerForAutoconfiguration(CacheClearerInterface::class)
            ->addTag('kernel.cache_clearer');
        $container->registerForAutoconfiguration(CacheWarmerInterface::class)
            ->addTag('kernel.cache_warmer');

        foreach (self::CONTROLLER_ATTRIBUTES as $class) {
            $container->registerAttributeForAutoconfiguration($class, static function (ChildDefinition $definition, object $attribute, \ReflectionClass|\ReflectionMethod $reflector) use ($class): void {
                $definition->addTag('gnugat_micro_framework.controller_attribute', [
                    'attribute' => $class,
                    'used_on' => $reflector instanceof \ReflectionMethod ? "{$reflector->class}::{$reflector->name}()" : $reflector->name,
                ]);
            });
        }
    }
}
