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

namespace Gnugat\MicroFrameworkBundle\Service;

use Symfony\Component\Console\Application;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\HttpKernel\KernelInterface;

/**
 * Gives the container of the kernel to Symfony's `Application`, which gets the commands from it.
 */
class KernelApplication extends Application
{
    public function __construct(
        private readonly KernelInterface $kernel,
    ) {
        parent::__construct('Micro Symfony', Kernel::VERSION, new KernelContainer($kernel));

        $inputDefinition = $this->getDefinition();
        $inputDefinition->addOption(new InputOption('--env', '-e', InputOption::VALUE_REQUIRED, 'The Environment name.', $kernel->getEnvironment()));
        $inputDefinition->addOption(new InputOption('--no-debug', null, InputOption::VALUE_NONE, 'Switches off debug mode.'));
    }

    public function getKernel(): KernelInterface
    {
        return $this->kernel;
    }

    #[\Override]
    public function getLongVersion(): string
    {
        $debug = $this->kernel->isDebug() ? 'true' : 'false';

        return parent::getLongVersion()." (env: <comment>{$this->kernel->getEnvironment()}</>, debug: <comment>{$debug}</>)";
    }
}
