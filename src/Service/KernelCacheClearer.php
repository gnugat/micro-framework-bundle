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

use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpKernel\CacheClearer\CacheClearerInterface;

/**
 * Removes the cache directory (usually `var/cache/<env>`),
 * and the build directory (the same one by default) unless it's read-only.
 */
class KernelCacheClearer implements CacheClearerInterface
{
    public function __construct(
        private readonly ?string $buildDir = null,
    ) {
    }

    #[\Override]
    public function clear(string $cacheDir): void
    {
        $filesystem = new Filesystem();
        $filesystem->remove($cacheDir);
        if (null !== $this->buildDir && is_writable($this->buildDir) && is_writable(\dirname($this->buildDir))) {
            $filesystem->remove($this->buildDir);
        }
    }
}
