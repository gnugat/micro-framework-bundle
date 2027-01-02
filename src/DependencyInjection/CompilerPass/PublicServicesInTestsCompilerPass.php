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

use Symfony\Component\DependencyInjection\Alias;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Reference;

/**
 * Makes the private services public in the `test` environment, so that tests can get them from the container.
 *
 * It runs twice, as making them public from the start would keep the unused ones too, even if they can't be created:
 *
 * 1. before the unused services are removed: lists all of them, with references that don't count as a use,
 *    but prevent the used ones from being inlined
 * 2. after: makes the ones that are still there public
 */
class PublicServicesInTestsCompilerPass implements CompilerPassInterface
{
    private const string LIST_ID = 'gnugat_micro_framework.test.private_services';

    #[\Override]
    public function process(ContainerBuilder $container): void
    {
        if ('test' !== $container->getParameter('kernel.environment')) {
            return;
        }

        if (!$container->hasDefinition(self::LIST_ID)) {
            $this->listPrivateServices($container);

            return;
        }

        $this->makePublic($container);
    }

    private function listPrivateServices(ContainerBuilder $container): void
    {
        $references = [];
        foreach ($container->getDefinitions() as $id => $definition) {
            if (!$definition->isPublic() && !$definition->isAbstract() && !$definition->hasErrors() && !str_starts_with($id, '.')) {
                $references[$id] = new Reference($id, ContainerInterface::IGNORE_ON_UNINITIALIZED_REFERENCE);
            }
        }
        foreach ($container->getAliases() as $id => $alias) {
            if (!$alias->isPublic() && !str_starts_with($id, '.')) {
                $serviceId = (string) $alias;
                while ($container->hasAlias($serviceId)) {
                    $serviceId = (string) $container->getAlias($serviceId);
                }
                $references[$id] = new Reference($serviceId, ContainerInterface::IGNORE_ON_UNINITIALIZED_REFERENCE);
            }
        }

        $container->register(self::LIST_ID, \stdClass::class)
            ->setPublic(true)
            ->setProperty('services', $references);
    }

    private function makePublic(ContainerBuilder $container): void
    {
        /** @var array<string, Reference> $references */
        $references = $container->getDefinition(self::LIST_ID)->getProperties()['services'];
        $container->removeDefinition(self::LIST_ID);

        foreach ($references as $id => $reference) {
            $serviceId = (string) $reference;
            if (!$container->hasDefinition($serviceId)) {
                continue;
            }

            $container->getDefinition($serviceId)->setPublic(true);
            if ($id !== $serviceId) {
                $container->setAlias($id, new Alias($serviceId, true));
            }
        }
    }
}
