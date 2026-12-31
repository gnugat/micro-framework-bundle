<?php

/*
 * This file is part of the gnugat/micro-framework-bundle package.
 *
 * (c) Loïc Faugeron <faugeron.loic@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Gnugat\MicroFrameworkBundle;

use Gnugat\MicroFrameworkBundle\DependencyInjection\CompilerPass\CacheClearerCompilerPass;
use Gnugat\MicroFrameworkBundle\DependencyInjection\CompilerPass\CacheWarmerCompilerPass;
use Gnugat\MicroFrameworkBundle\DependencyInjection\CompilerPass\ErrorListenersCompilerPass;
use Gnugat\MicroFrameworkBundle\DependencyInjection\CompilerPass\IgnoredControllerAttributesCompilerPass;
use Gnugat\MicroFrameworkBundle\DependencyInjection\CompilerPass\PublicControllersCompilerPass;
use Gnugat\MicroFrameworkBundle\DependencyInjection\CompilerPass\RouterMatchCommandCompilerPass;
use Symfony\Component\Console\ConsoleBundle;
use Symfony\Component\DependencyInjection\Compiler\PassConfig;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Kernel\RequiredBundle;
use Symfony\Component\DependencyInjection\Kernel\ServicesBundle;
use Symfony\Component\EventDispatcher\DependencyInjection\AddEventAliasesPass;
use Symfony\Component\HttpKernel\Bundle\Bundle;
use Symfony\Component\HttpKernel\KernelEvents;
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
    public function build(ContainerBuilder $container): void
    {
        $container->addCompilerPass(new CacheClearerCompilerPass());
        $container->addCompilerPass(new CacheWarmerCompilerPass());
        $container->addCompilerPass(new RoutingControllerPass());
        $container->addCompilerPass(new PublicControllersCompilerPass());
        $container->addCompilerPass(new RoutingResolverPass());
        // Allows the conditions of routes to use the services that have the `AsRoutingConditionService` attribute
        $container->addCompilerPass(new AddExpressionLanguageProvidersPass());
        $container->addCompilerPass(new RouterMatchCommandCompilerPass());
        $container->addCompilerPass(new IgnoredControllerAttributesCompilerPass());
        // Before MonologBundle's `LoggerChannelPass`
        $container->addCompilerPass(new ErrorListenersCompilerPass(), PassConfig::TYPE_BEFORE_OPTIMIZATION, 16);
        // Allows listeners to use the class of the event (e.g. `ResponseEvent`) as well as its name (e.g. `kernel.response`)
        $container->addCompilerPass(new AddEventAliasesPass(KernelEvents::ALIASES));
    }
}
