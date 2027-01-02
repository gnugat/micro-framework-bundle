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

namespace tests\Gnugat\MicroFrameworkBundle\App\Extra;

use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'count')]
class CountCommands
{
    #[AsCommand(name: 'up', description: 'Adds one')]
    public function up(OutputInterface $output, #[Argument] int $number): int
    {
        $output->writeln((string) ($number + 1));

        return Command::SUCCESS;
    }

    #[AsCommand(name: 'down', description: 'Removes one')]
    public function down(OutputInterface $output, #[Argument] int $number): int
    {
        $output->writeln((string) ($number - 1));

        return Command::SUCCESS;
    }
}
