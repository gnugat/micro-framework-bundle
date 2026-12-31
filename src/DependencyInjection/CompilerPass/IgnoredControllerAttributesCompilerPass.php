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

/**
 * Some attributes protect controllers (e.g. `#[IsSignatureValid]`): it's better to fail than to ignore them.
 */
class IgnoredControllerAttributesCompilerPass implements CompilerPassInterface
{
    #[\Override]
    public function process(ContainerBuilder $container): void
    {
        $controllerAttributes = $container->findTaggedServiceIds('gnugat_micro_framework.controller_attribute');
        if ([] === $controllerAttributes || $this->hasListener($container)) {
            return;
        }

        $tag = current($controllerAttributes)[0];

        throw new LogicException("The \"#[{$tag['attribute']}]\" attribute on \"{$tag['used_on']}\" would be ignored: MicroFrameworkBundle doesn't support controller attributes. Remove it, or register the \"".ControllerAttributesListener::class.'" service and the listener for this attribute.');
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
