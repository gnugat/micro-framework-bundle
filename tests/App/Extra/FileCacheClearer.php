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

use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpKernel\CacheClearer\CacheClearerInterface;

class FileCacheClearer implements CacheClearerInterface
{
    public function __construct(
        private readonly Filesystem $filesystem,
        private readonly string $path,
    ) {
    }

    public static function createFilesystem(): Filesystem
    {
        return new Filesystem();
    }

    #[\Override]
    public function clear(string $cacheDir): void
    {
        $this->filesystem->remove($this->path);
    }
}
