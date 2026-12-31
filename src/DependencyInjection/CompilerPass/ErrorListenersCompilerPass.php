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

namespace Gnugat\MicroFrameworkBundle\DependencyInjection\CompilerPass;

use Psr\Log\LogLevel;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\HttpKernel\Log\Logger;

/**
 * Done once all the bundles are loaded, so they can set the `http_kernel.error_controller` parameter and the logger.
 */
class ErrorListenersCompilerPass implements CompilerPassInterface
{
    private const array LOGGER_ARGUMENTS = [
        'console.error_listener' => 0,
        'exception_listener' => 1,
    ];

    #[\Override]
    public function process(ContainerBuilder $container): void
    {
        if (null === $container->getParameter('http_kernel.error_controller')) {
            foreach (['error_controller', 'error_renderer', 'exception_listener'] as $id) {
                $container->removeDefinition($id);
            }
        } elseif ($container->getParameter('kernel.debug')) {
            // Allows the exception page to have styles and scripts, when the application sets a Content-Security-Policy
            $container->getDefinition('exception_listener')
                ->addTag('kernel.event_listener', ['event' => 'kernel.response', 'method' => 'removeCspHeader', 'priority' => -128]);
        }

        if ($container->has('logger')) {
            $container->setAlias('error_handler_logger', 'logger')->setPublic(true);

            return;
        }
        // Without a logger (e.g. from MonologBundle), the errors are written in stderr
        foreach (self::LOGGER_ARGUMENTS as $id => $index) {
            if ($container->hasDefinition($id)) {
                $container->getDefinition($id)->replaceArgument($index, new Definition(Logger::class));
            }
        }
        // Deprecations have the "info" level, they're only useful when debugging
        $container->register('error_handler_logger', Logger::class)
            ->setArguments([$container->getParameter('kernel.debug') ? LogLevel::INFO : LogLevel::WARNING])
            ->setPublic(true);
    }
}
