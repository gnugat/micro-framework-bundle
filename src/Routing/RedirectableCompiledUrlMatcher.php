<?php

/*
 * This file is part of the gnugat/micro-framework-bundle package.
 *
 * (c) Loïc Faugeron <faugeron.loic@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Gnugat\MicroFrameworkBundle\Routing;

use Symfony\Component\Routing\Matcher\CompiledUrlMatcher;
use Symfony\Component\Routing\Matcher\RedirectableUrlMatcherInterface;

/**
 * Redirects when the URL almost matches a route (trailing slash, https).
 *
 * Taken from symfony/framework-bundle's `RedirectableCompiledUrlMatcher`.
 */
class RedirectableCompiledUrlMatcher extends CompiledUrlMatcher implements RedirectableUrlMatcherInterface
{
    #[\Override]
    public function redirect(string $path, string $route, ?string $scheme = null): array
    {
        // Browsers use what follows `//` and `/\` as a host, even with tabs or new lines in between
        $path = preg_replace(['#^/[\t\n\r]*+\K/#', '#^/[\t\n\r]*+\K\\\\#'], ['%2F', '%5C'], $path);

        return [
            '_controller' => RedirectController::class,
            '_route' => $route,
            'path' => $path,
            'scheme' => $scheme,
        ];
    }
}
