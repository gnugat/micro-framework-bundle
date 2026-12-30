<?php

/*
 * This file is part of the gnugat/micro-framework-bundle package.
 *
 * (c) Loïc Faugeron <faugeron.loic@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace tests\Gnugat\MicroFrameworkBundle\App\Extra;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Not registered by default: used by DefaultUriTest.
 */
#[AsCommand('generate-url')]
class GenerateUrlCommand extends Command
{
    public function __construct(
        private UrlGeneratorInterface $urlGenerator,
    ) {
        parent::__construct();
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $output->write($this->urlGenerator->generate('extra', [], UrlGeneratorInterface::ABSOLUTE_URL));

        return Command::SUCCESS;
    }
}
