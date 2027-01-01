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

namespace Gnugat\MicroFrameworkBundle\Command;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\HttpKernel\CacheClearer\CacheClearerInterface;
use Symfony\Component\HttpKernel\KernelInterface;

class CacheClearCommand extends Command
{
    public function __construct(
        private readonly CacheClearerInterface $cacheClearer,
        private readonly CacheClearerInterface $kernelCacheClearer,
        private readonly string $cacheDir,
        private readonly KernelInterface $kernel,
    ) {
        parent::__construct();
    }

    #[\Override]
    protected function configure(): void
    {
        $this->setName('cache:clear');
        $this->setDescription('Clears the cache, then warms it up');
        $this->addOption('no-warmup', null, InputOption::VALUE_NONE, 'Only clears the cache');
        $this->setHelp(<<<'HELP'
            Executes all <info>CacheClearerInterface</info> implementations registered with the <info>kernel.cache_clearer</info> tag.
            It then removes the cache directory.

            The cache is warmed up afterwards, as with <info>cache:warmup</info>. To only clear it:

                php bin/console cache:clear --no-warmup
            HELP
        );
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->comment("Clearing the cache (<info>{$this->cacheDir}</info>)");

        $this->cacheClearer->clear($this->cacheDir);
        // The services that aren't created yet can't be loaded once the files of the container are removed
        $this->kernel->shutdown();
        $this->getApplication()?->setDispatcher(new EventDispatcher());
        $this->kernelCacheClearer->clear($this->cacheDir);

        $io->success('Cache cleared');

        if ($input->getOption('no-warmup')) {
            return Command::SUCCESS;
        }

        // Creates the container again, with the current configuration
        $this->kernel->boot();

        /** @var CacheWarmupCommand $cacheWarmup */
        $cacheWarmup = $this->kernel->getContainer()->get('cache_warmup_command');

        return $cacheWarmup->run(new ArrayInput([]), $output);
    }
}
