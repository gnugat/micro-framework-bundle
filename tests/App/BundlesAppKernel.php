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

namespace tests\Gnugat\MicroFrameworkBundle\App;

/**
 * To try other bundles with this one.
 */
class BundlesAppKernel extends MinimalAppKernel
{
    /**
     * @param list<class-string> $otherBundles
     */
    public function __construct(
        string $projectDir,
        bool $debug,
        private readonly array $otherBundles,
    ) {
        parent::__construct($projectDir, $debug);
    }

    #[\Override]
    public function registerBundles(): iterable
    {
        yield from parent::registerBundles();
        foreach ($this->otherBundles as $bundle) {
            yield new $bundle();
        }
    }
}
