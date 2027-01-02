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

namespace Gnugat\MicroFrameworkBundle;

use Gnugat\MicroFrameworkBundle\DependencyInjection\CompilerPass\ErrorListenersCompilerPass;
use Gnugat\MicroFrameworkBundle\DependencyInjection\CompilerPass\IgnoredControllerAttributesCompilerPass;
use Gnugat\MicroFrameworkBundle\DependencyInjection\CompilerPass\PublicControllersCompilerPass;
use Gnugat\MicroFrameworkBundle\DependencyInjection\CompilerPass\PublicServicesInTestsCompilerPass;
use Gnugat\MicroFrameworkBundle\DependencyInjection\CompilerPass\RouterMatchCommandCompilerPass;
use Gnugat\MicroFrameworkBundle\DependencyInjection\CompilerPass\SecurityListenersCompilerPass;
use Gnugat\MicroFrameworkBundle\Service\LazyLogger;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\ConsoleBundle;
use Symfony\Component\DependencyInjection\Compiler\PassConfig;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Kernel\RequiredBundle;
use Symfony\Component\DependencyInjection\Kernel\ServicesBundle;
use Symfony\Component\ErrorHandler\ErrorHandler;
use Symfony\Component\EventDispatcher\DependencyInjection\AddEventAliasesPass;
use Symfony\Component\HttpKernel\Bundle\Bundle;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\HttpKernel\Log\Logger;
use Symfony\Component\Routing\DependencyInjection\AddExpressionLanguageProvidersPass;
use Symfony\Component\Routing\DependencyInjection\RoutingControllerPass;
use Symfony\Component\Routing\DependencyInjection\RoutingResolverPass;
use Symfony\Component\Routing\RouterBundle;

#[RequiredBundle(ServicesBundle::class)]
#[RequiredBundle(ConsoleBundle::class)]
#[RequiredBundle(RouterBundle::class)]
class GnugatMicroFrameworkBundle extends Bundle
{
    #[\Override]
    public function boot(): void
    {
        // Registered by the Runtime component
        $callable = set_error_handler(null);
        restore_error_handler();
        $container = $this->container;
        if (null === $container || !\is_array($callable) || !$callable[0] instanceof ErrorHandler) {
            return;
        }

        [$errorHandler] = $callable;
        $errorHandler->setDefaultLogger(new LazyLogger(function (): LoggerInterface {
            /** @var LoggerInterface|null $logger */
            $logger = $this->container?->get('error_handler_logger');

            // There's no container while `cache:clear` creates the new one
            return $logger ?? new Logger();
        }), replace: true);
        if (!$container->getParameter('kernel.debug')) {
            // By default, it throws exceptions for the PHP warnings
            $errorHandler->throwAt(0, true);
        }
    }

    #[\Override]
    public function build(ContainerBuilder $container): void
    {
        $container->addCompilerPass(new RoutingControllerPass());
        $container->addCompilerPass(new PublicControllersCompilerPass());
        $container->addCompilerPass(new RoutingResolverPass());
        // Allows the conditions of routes to use the services that have the `AsRoutingConditionService` attribute
        $container->addCompilerPass(new AddExpressionLanguageProvidersPass());
        $container->addCompilerPass(new RouterMatchCommandCompilerPass());
        // After SecurityBundle's `RegisterCsrfFeaturesPass`
        $container->addCompilerPass(new SecurityListenersCompilerPass(), PassConfig::TYPE_BEFORE_OPTIMIZATION, -16);
        $container->addCompilerPass(new IgnoredControllerAttributesCompilerPass(), PassConfig::TYPE_BEFORE_OPTIMIZATION, -16);
        // Before MonologBundle's `LoggerChannelPass`
        $container->addCompilerPass(new ErrorListenersCompilerPass(), PassConfig::TYPE_BEFORE_OPTIMIZATION, 16);
        $publicServicesInTests = new PublicServicesInTestsCompilerPass();
        $container->addCompilerPass($publicServicesInTests, PassConfig::TYPE_BEFORE_REMOVING, -32);
        $container->addCompilerPass($publicServicesInTests, PassConfig::TYPE_AFTER_REMOVING);
        // Allows listeners to use the class of the event (e.g. `ResponseEvent`) as well as its name (e.g. `kernel.response`)
        $container->addCompilerPass(new AddEventAliasesPass(KernelEvents::ALIASES));
    }
}
