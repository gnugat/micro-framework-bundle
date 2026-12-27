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

use Gnugat\MicroFrameworkBundle\Routing\ControllerServicesLoader;
use Symfony\Component\DependencyInjection\ChildDefinition;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\DependencyInjection\RoutingControllerPass;

trait RoutingTrait
{
    private function loadRouting(array $configs, ContainerBuilder $container): void
    {
        // Since Symfony 7.4, routes can be loaded from the services that have the `Route` attribute,
        // by using `routing.controllers` as a resource
        $supportsControllers = class_exists(RoutingControllerPass::class);
        if ($supportsControllers) {
            $container->register('routing.loader.attribute.services', ControllerServicesLoader::class)
                ->setArguments([
                    [], // Set by RoutingControllerPass
                    '%kernel.build_dir%/%kernel.container_class%.php',
                ])
                ->addTag('routing.loader', ['priority' => -10]);
            $container->registerAttributeForAutoconfiguration(Route::class, static function (ChildDefinition $definition, Route $attribute, \ReflectionClass|\ReflectionMethod $reflector): void {
                $definition->addTag('routing.controller');
            });
        }

        if (false === $container->hasParameter('router.resource')) {
            $directory = $container->getParameter('kernel.project_dir').'/config/routings';
            // Hidden files (e.g. `.gitkeep`) are ignored, they aren't loaded either
            $hasRoutings = $container->fileExists($directory) && [] !== glob("{$directory}/*");
            if ($supportsControllers && !$hasRoutings) {
                $container->setParameter('router.resource', 'routing.controllers');
                $container->setParameter('router.resource_type', null);
            } else {
                $container->setParameter(
                    'router.resource',
                    '%kernel.project_dir%/config/routings',
                );
            }
        }
        if (false === $container->hasParameter('router.resource_type')) {
            $container->setParameter('router.resource_type', 'directory');
        }
        $kernelEnvironment = $container->getParameter('kernel.environment');
        $kernelContainerClass = $container->getParameter(
            'kernel.container_class',
        );
        $container->setParameter(
            'router.cache_class_prefix',
            $kernelContainerClass.ucfirst($kernelEnvironment),
        );
    }
}
