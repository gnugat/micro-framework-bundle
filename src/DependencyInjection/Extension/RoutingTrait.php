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

use Gnugat\MicroFrameworkBundle\Routing\ControllerServicesLoader;
use Gnugat\MicroFrameworkBundle\Routing\ProjectRoutesLoader;
use Symfony\Component\DependencyInjection\ChildDefinition;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\Routing\Attribute\Route;

trait RoutingTrait
{
    private function loadRouting(array $configs, ContainerBuilder $container): void
    {
        // Routes can be loaded from the services that have the `Route` attribute,
        // by using `routing.controllers` as a resource
        $container->register('routing.loader.attribute.services', ControllerServicesLoader::class)
            ->setArguments([
                [], // Set by RoutingControllerPass
                '%kernel.build_dir%/%kernel.container_class%.php',
            ])
            ->addTag('routing.loader', ['priority' => -10]);

        // Used by default: the files where Symfony applications have their routes
        $container->register('routing.loader.project', ProjectRoutesLoader::class)
            ->setArguments(['%kernel.project_dir%', '%kernel.environment%'])
            ->addTag('routing.loader', ['priority' => -10]);

        $container->registerAttributeForAutoconfiguration(Route::class, static function (ChildDefinition $definition, Route $attribute, \ReflectionClass|\ReflectionMethod $reflector): void {
            $definition->addTag('routing.controller');
        });
    }

    /**
     * RouterBundle needs to know where the routes are.
     */
    private function prependRouting(ContainerBuilder $container): void
    {
        foreach ($container->getExtensionConfig('router') as $config) {
            if (isset($config['resource'])) {
                return;
            }
        }

        $resource = 'routing.project';
        $type = null;

        if ($container->hasParameter('router.resource')) {
            $resource = $container->getParameter('router.resource');
            $type = 'directory';
        }

        if ($container->hasParameter('router.resource_type')) {
            $type = $container->getParameter('router.resource_type');
        }

        $container->prependExtensionConfig('router', ['resource' => $resource, 'type' => $type]);
    }
}
