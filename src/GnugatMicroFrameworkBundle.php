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
use Gnugat\MicroFrameworkBundle\DependencyInjection\CompilerPass\ConsoleCommandCompilerPass;
use Gnugat\MicroFrameworkBundle\DependencyInjection\CompilerPass\ErrorListenersCompilerPass;
use Gnugat\MicroFrameworkBundle\DependencyInjection\CompilerPass\IgnoredControllerAttributesCompilerPass;
use Gnugat\MicroFrameworkBundle\DependencyInjection\CompilerPass\RoutingResolverCompilerPass;
use Gnugat\MicroFrameworkBundle\Service\LazyLogger;
use Symfony\Component\Config\Resource\ClassExistenceResource;
use Symfony\Component\Console\ConsoleEvents;
use Symfony\Component\Console\DependencyInjection\AddConsoleCommandPass;
use Symfony\Component\DependencyInjection\Compiler\PassConfig;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\ErrorHandler\ErrorHandler;
use Symfony\Component\EventDispatcher\DependencyInjection\AddEventAliasesPass;
use Symfony\Component\EventDispatcher\DependencyInjection\RegisterListenersPass;
use Symfony\Component\HttpKernel\Bundle\Bundle;
use Symfony\Component\HttpKernel\DependencyInjection\ResettableServicePass;
use Symfony\Component\HttpKernel\KernelEvents;

class GnugatMicroFrameworkBundle extends Bundle
{
    public function boot(): void
    {
        // Registered by the Runtime component
        $callable = set_error_handler(null);
        restore_error_handler();
        if (!\is_array($callable) || !$callable[0] instanceof ErrorHandler) {
            return;
        }

        [$errorHandler] = $callable;
        $container = $this->container;
        $errorHandler->setDefaultLogger(new LazyLogger(static fn () => $container->get('error_handler_logger')), replace: true);
        if (!$container->getParameter('kernel.debug')) {
            // By default, it throws exceptions for the PHP warnings
            $errorHandler->throwAt(0, true);
        }
    }

    public function build(ContainerBuilder $container): void
    {
        parent::build($container);

        $container->addCompilerPass(new CacheClearerCompilerPass());
        $container->addCompilerPass(new CacheWarmerCompilerPass());
        $container->addCompilerPass(new ConsoleCommandCompilerPass());
        // After the passes that can still add `kernel.reset` tags
        $container->addCompilerPass(new ResettableServicePass(), PassConfig::TYPE_BEFORE_OPTIMIZATION, -32);
        $container->addCompilerPass(new RoutingResolverCompilerPass());
        $container->addCompilerPass(new IgnoredControllerAttributesCompilerPass());
        // Before MonologBundle's `LoggerChannelPass`
        $container->addCompilerPass(new ErrorListenersCompilerPass(), PassConfig::TYPE_BEFORE_OPTIMIZATION, 16);
        // Allows listeners to use the class of the event (e.g. `ResponseEvent`) as well as its name (e.g. `kernel.response`)
        $container->addCompilerPass(new AddEventAliasesPass(array_merge(
            ConsoleEvents::ALIASES,
            KernelEvents::ALIASES,
        )));
        $container->addCompilerPass(
            new RegisterListenersPass(),
            PassConfig::TYPE_BEFORE_REMOVING,
        );
        $this->addCompilerPassIfExists(
            $container,
            AddConsoleCommandPass::class,
            PassConfig::TYPE_BEFORE_REMOVING,
        );
    }

    private function addCompilerPassIfExists(
        ContainerBuilder $container,
        string $class,
        string $type = PassConfig::TYPE_BEFORE_OPTIMIZATION,
        int $priority = 0,
    ): void {
        $container->addResource(new ClassExistenceResource($class));

        if (class_exists($class)) {
            $container->addCompilerPass(new $class(), $type, $priority);
        }
    }
}
