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
use Symfony\Component\HttpKernel\EventListener\CacheAttributeListener;

trait HttpKernelTrait
{
    /**
     * They're read by listeners that this bundle doesn't have.
     * It isn't a constant, as traits can only have some since PHP 8.2.
     */
    private static array $controllerAttributes = [
        Cache::class => CacheAttributeListener::class, // Since Symfony 6.2
    ];

    private function loadHttpKernel(array $configs, ContainerBuilder $container): void
    {
        foreach (self::$controllerAttributes as $class => $listener) {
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
