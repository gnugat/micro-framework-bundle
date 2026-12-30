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

use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\RequestContext;

/**
 * Used by `RedirectableCompiledUrlMatcher`.
 */
class RedirectController
{
    private $requestContext;

    public function __construct(RequestContext $requestContext)
    {
        $this->requestContext = $requestContext;
    }

    public function __invoke(Request $request): Response
    {
        $scheme = $request->attributes->get('scheme') ?? $request->getScheme();
        $port = 'https' === $scheme ? $this->requestContext->getHttpsPort() : $this->requestContext->getHttpPort();
        $isDefaultPort = $port === ('https' === $scheme ? 443 : 80);

        $url = "{$scheme}://{$request->getHost()}".($isDefaultPort ? '' : ":{$port}")
            ."{$request->getBaseUrl()}{$request->attributes->get('path')}";
        $queryString = $request->server->get('QUERY_STRING') ?: $request->getQueryString();
        if (null !== $queryString && '' !== $queryString) {
            $url .= "?{$queryString}";
        }

        return new RedirectResponse($url, Response::HTTP_MOVED_PERMANENTLY);
    }
}
