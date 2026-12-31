<?php

/*
 * This file is part of the gnugat/micro-framework-bundle package.
 *
 * (c) Loïc Faugeron <faugeron.loic@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Gnugat\MicroFrameworkBundle\DependencyInjection\Extension;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\DependencyInjection\ChildDefinition;
use Symfony\Component\DependencyInjection\ContainerBuilder;

trait ConsoleTrait
{
    private function loadConsole(array $configs, ContainerBuilder $container): void
    {
        $container->registerForAutoconfiguration(Command::class)
            ->addTag('console.command')
            ->addTag('console.command.service_arguments');

        // Commands that don't extend `Command`: invokable ones and methods
        $container->registerAttributeForAutoconfiguration(AsCommand::class, static function (ChildDefinition $definition, AsCommand $attribute, \ReflectionClass|\ReflectionMethod $reflector): void {
            if ($reflector instanceof \ReflectionClass && $reflector->isSubclassOf(Command::class)) {
                return;
            }

            $tagAttributes = [
                'command' => $attribute->name,
                'description' => $attribute->description,
                'help' => $attribute->help,
            ];
            if ($reflector instanceof \ReflectionMethod) {
                $tagAttributes['method'] = $reflector->getName();
            }
            $definition->addTag('console.command', $tagAttributes);
            $definition->addTag('console.command.service_arguments');
        });
    }
}
