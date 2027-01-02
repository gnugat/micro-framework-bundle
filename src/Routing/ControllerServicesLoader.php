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

namespace Gnugat\MicroFrameworkBundle\Routing;

use Symfony\Component\Config\Loader\Loader;
use Symfony\Component\Config\Resource\FileResource;
use Symfony\Component\Routing\RouteCollection;

/**
 * Loads the routes of the services that have the `Route` attribute, for the `routing.controllers` resource.
 *
 * Same as Symfony's AttributeServicesLoader, except it also refreshes the routes
 * when the container changes (e.g. when adding a controller), while debugging.
 */
class ControllerServicesLoader extends Loader
{
    /**
     * @param class-string[] $classes
     */
    public function __construct(
        private readonly array $classes,
        private readonly string $containerFile,
    ) {
        parent::__construct();
    }

    #[\Override]
    public function load(mixed $resource, ?string $type = null): RouteCollection
    {
        $routes = new RouteCollection();
        foreach ($this->classes as $class) {
            $routes->addCollection($this->import($class, 'attribute'));
        }
        if (is_file($this->containerFile)) {
            $routes->addResource(new FileResource($this->containerFile));
        }

        return $routes;
    }

    #[\Override]
    public function supports(mixed $resource, ?string $type = null): bool
    {
        return 'routing.controllers' === $resource;
    }
}
