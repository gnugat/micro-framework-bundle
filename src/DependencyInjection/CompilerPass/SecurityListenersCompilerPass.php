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

use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * SecurityBundle's listeners of `#[IsGranted]` and `#[IsCsrfTokenValid]` rely on services from FrameworkBundle.
 */
class SecurityListenersCompilerPass implements CompilerPassInterface
{
    public const string IS_GRANTED = 'controller.is_granted_attribute_listener';
    public const string IS_CSRF_TOKEN_VALID = 'controller.is_csrf_token_valid_attribute_listener';

    // The same as in the listeners
    private const array PRIORITIES = [
        self::IS_GRANTED => 20,
        self::IS_CSRF_TOKEN_VALID => 25,
    ];

    #[\Override]
    public function process(ContainerBuilder $container): void
    {
        if ($container->hasDefinition(self::IS_GRANTED) && !$container->has('argument_resolver.request_payload')) {
            // It maps the arguments that have `#[MapRequestPayload]`, there are none
            $container->getDefinition(self::IS_GRANTED)->setArgument(2, null);
        }

        // As soon as PHP has loaded the class of FrameworkBundle's `kernel.controller_attributes_listener`,
        // they expect it to call them: without it, the attributes would be ignored
        foreach (self::PRIORITIES as $id => $priority) {
            if ($container->hasDefinition($id) && !$container->has('kernel.controller_attributes_listener')) {
                $container->getDefinition($id)
                    ->clearTag('kernel.event_subscriber')
                    ->addTag('kernel.event_listener', [
                        'event' => KernelEvents::CONTROLLER_ARGUMENTS,
                        'method' => 'onKernelControllerArguments',
                        'priority' => $priority,
                    ]);
            }
        }
    }
}
