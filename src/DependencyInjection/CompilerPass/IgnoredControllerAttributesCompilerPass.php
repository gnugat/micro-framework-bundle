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
use Symfony\Component\DependencyInjection\Exception\LogicException;
use Symfony\Component\HttpKernel\EventListener\ControllerAttributesListener;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Some attributes protect controllers (e.g. `#[IsSignatureValid]`): it's better to fail than to ignore them.
 */
class IgnoredControllerAttributesCompilerPass implements CompilerPassInterface
{
    // The other ones need `ControllerAttributesListener`
    private const array SECURITY_LISTENERS = [
        IsGranted::class => SecurityListenersCompilerPass::IS_GRANTED,
        IsCsrfTokenValid::class => SecurityListenersCompilerPass::IS_CSRF_TOKEN_VALID,
    ];

    #[\Override]
    public function process(ContainerBuilder $container): void
    {
        $hasListener = $this->hasListener($container);
        foreach ($container->findTaggedServiceIds('gnugat_micro_framework.controller_attribute') as $tags) {
            foreach ($tags as $tag) {
                $securityListener = self::SECURITY_LISTENERS[$tag['attribute']] ?? null;
                if (null === $securityListener && !$hasListener) {
                    $this->fail($tag, 'Remove it, or register the "'.ControllerAttributesListener::class.'" service and the listener for this attribute.');
                }
                if (null !== $securityListener && !$container->has($securityListener)) {
                    $this->fail($tag, "Remove it, or register the \"{$securityListener}\" service (from SecurityBundle).");
                }
            }
        }
    }

    /**
     * @param array{attribute: string, used_on: string} $tag
     */
    private function fail(array $tag, string $solution): never
    {
        throw new LogicException("The \"#[{$tag['attribute']}]\" attribute on \"{$tag['used_on']}\" would be ignored: MicroFrameworkBundle doesn't have its listener. {$solution}");
    }

    private function hasListener(ContainerBuilder $container): bool
    {
        foreach ($container->getDefinitions() as $id => $definition) {
            if (ControllerAttributesListener::class === ($definition->getClass() ?? $id)) {
                return true;
            }
        }

        return false;
    }
}
