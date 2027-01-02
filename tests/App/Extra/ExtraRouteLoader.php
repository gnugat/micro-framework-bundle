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

namespace tests\Gnugat\MicroFrameworkBundle\App\Extra;

use Symfony\Component\Routing\Attribute\AsRouteLoader;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;

#[AsRouteLoader]
class ExtraRouteLoader
{
    public function __invoke(): RouteCollection
    {
        $routes = new RouteCollection();
        $routes->add('from_loader', new Route('/from-loader', ['_controller' => ExtraController::class]));

        return $routes;
    }
}
