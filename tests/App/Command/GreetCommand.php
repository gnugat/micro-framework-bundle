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

namespace tests\Gnugat\MicroFrameworkBundle\App\Command;

use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'greet', description: 'Greets someone', aliases: ['hi'], help: 'Give it a name')]
class GreetCommand
{
    public function __invoke(OutputInterface $output, #[Argument] string $name): int
    {
        $output->writeln("Hello {$name}");

        return Command::SUCCESS;
    }
}
