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

use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\RequestContext;

/**
 * Sets the start of the URLs generated in commands, from the `DEFAULT_URI` environment variable.
 *
 * It's a listener so that the variable is only read by commands: requests have their own host,
 * and don't need to pay for it.
 */
class DefaultUriListener
{
    private $requestContext;
    private $requestStack;
    private $defaultUri;

    public function __construct(RequestContext $requestContext, RequestStack $requestStack, ?string $defaultUri)
    {
        $this->requestContext = $requestContext;
        $this->requestStack = $requestStack;
        $this->defaultUri = $defaultUri;
    }

    public function onConsoleCommand(): void
    {
        // A command can also be run while handling a request
        if (null === $this->defaultUri || '' === $this->defaultUri || null !== $this->requestStack->getCurrentRequest()) {
            return;
        }

        // Same as `RequestContext::fromUri()`, from Symfony 5.1
        $uri = parse_url($this->defaultUri) ?: [];
        $scheme = $uri['scheme'] ?? 'http';
        $this->requestContext
            ->setBaseUrl($uri['path'] ?? '')
            ->setHost($uri['host'] ?? 'localhost')
            ->setScheme($scheme)
            ->setHttpPort('http' === $scheme ? $uri['port'] ?? 80 : 80)
            ->setHttpsPort('https' === $scheme ? $uri['port'] ?? 443 : 443);
    }
}
