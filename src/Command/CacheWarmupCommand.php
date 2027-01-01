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
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Dumper\Preloader;
use Symfony\Component\HttpKernel\CacheWarmer\CacheWarmerInterface;

class CacheWarmupCommand extends Command
{
    public function __construct(
        private readonly CacheWarmerInterface $cacheWarmer,
        private readonly string $cacheDir,
        private readonly string $buildDir,
        private readonly string $containerClass,
    ) {
        parent::__construct();
    }

    #[\Override]
    protected function configure(): void
    {
        $this->setName('cache:warmup');
        $this->setDescription('Warms up an empty cache');
        $this->setHelp(<<<'HELP'
            Executes all <info>CacheWarmerInterface</info> implementations registered with the <info>kernel.cache_warmer</info> tag.
            It will for example create an optimized <info>UrlMatcherInterface</info> and <info>UrlGeneratorInterface</info>.

            To warm up a cache that isn't empty, use <info>cache:clear</info> which removes it first.
            HELP
        );
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->comment("Warming up the cache (<info>{$this->cacheDir}</info>)");

        $classes = $this->cacheWarmer->warmUp($this->cacheDir, $this->buildDir);
        $preloadFile = "{$this->buildDir}/{$this->containerClass}.preload.php";
        // The build directory can be read-only
        if ($classes && is_writable($preloadFile)) {
            Preloader::append($preloadFile, $classes);
        }

        $io->success('Cache warmed up');

        return Command::SUCCESS;
    }
}
