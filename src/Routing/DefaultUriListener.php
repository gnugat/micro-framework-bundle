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
    public function __construct(
        private readonly RequestContext $requestContext,
        private readonly RequestStack $requestStack,
        private readonly string $baseUrl,
        private readonly string $defaultUri,
    ) {
    }

    public function onConsoleCommand(): void
    {
        // The request context already uses the parameter
        if ('' !== $this->baseUrl || '' === $this->defaultUri) {
            return;
        }

        // A command can also be run while handling a request
        if (null !== $this->requestStack->getCurrentRequest()) {
            return;
        }

        $defaultContext = RequestContext::fromUri($this->defaultUri);
        $this->requestContext
            ->setBaseUrl($defaultContext->getBaseUrl())
            ->setHost($defaultContext->getHost())
            ->setScheme($defaultContext->getScheme())
            ->setHttpPort($defaultContext->getHttpPort())
            ->setHttpsPort($defaultContext->getHttpsPort());
    }
}
