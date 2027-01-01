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

use Gnugat\MicroFrameworkBundle\Service\KernelApplication;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\Routing\Attribute\Route;

class RunCommandController
{
    public function __construct(
        private readonly KernelInterface $kernel,
    ) {
    }

    #[Route('/run-command', methods: ['GET'])]
    public function __invoke(Request $request): Response
    {
        $application = new KernelApplication($this->kernel);
        $application->setAutoExit(false);
        $output = new BufferedOutput();
        $application->run(new ArrayInput(['command' => 'generate-url']), $output);

        return new Response($output->fetch());
    }
}
