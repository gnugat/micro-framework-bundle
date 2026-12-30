<?php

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

/**
 * Some attributes protect controllers (e.g. `#[IsSignatureValid]`): it's better to fail than to ignore them.
 */
class IgnoredControllerAttributesCompilerPass implements CompilerPassInterface
{
    #[\Override]
    public function process(ContainerBuilder $container): void
    {
        foreach ($container->findTaggedServiceIds('gnugat_micro_framework.controller_attribute') as $tags) {
            foreach ($tags as $tag) {
                if (!$this->hasListener($container, $tag['listener'])) {
                    throw new LogicException("The \"#[{$tag['attribute']}]\" attribute on \"{$tag['used_on']}\" would be ignored: MicroFrameworkBundle doesn't support controller attributes. Remove it, or register the \"{$tag['listener']}\" service.");
                }
            }
        }
    }

    private function hasListener(ContainerBuilder $container, string $listener): bool
    {
        foreach ($container->getDefinitions() as $id => $definition) {
            if ($listener === ($definition->getClass() ?? $id)) {
                return true;
            }
        }

        return false;
    }
}
