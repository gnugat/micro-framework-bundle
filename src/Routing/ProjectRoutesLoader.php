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
use Symfony\Component\Routing\RouteCollection;

/**
 * Loads the routes of the application, for the `routing.project` resource.
 *
 * Same as Symfony's MicroKernelTrait, except the controllers are also loaded when there's no `config/routes.yaml`.
 */
class ProjectRoutesLoader extends Loader
{
    public function __construct(
        private readonly string $projectDir,
        string $env,
    ) {
        parent::__construct($env);
    }

    #[\Override]
    public function load(mixed $resource, ?string $type = null): RouteCollection
    {
        $hasYaml = is_file("{$this->projectDir}/config/routes.yaml");
        $hasPhp = is_file("{$this->projectDir}/config/routes.php");

        $routes = new RouteCollection();
        // With the curly braces, the directories don't have to exist
        foreach ([
            "{routes}/{$this->env}/*.{php,yaml}",
            '{routes}/*.{php,yaml}',
            $hasYaml ? '{routes}.yaml' : '{routes}.{php,yaml}',
        ] as $pattern) {
            $routes->addCollection($this->import("{$this->projectDir}/{config}/{$pattern}", 'glob'));
        }
        if (!$hasYaml && !$hasPhp) {
            $routes->addCollection($this->import('routing.controllers'));
        }

        return $routes;
    }

    #[\Override]
    public function supports(mixed $resource, ?string $type = null): bool
    {
        return 'routing.project' === $resource;
    }
}
