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

namespace tests\Gnugat\MicroFrameworkBundle\App\CacheWarmer;

use Symfony\Component\HttpKernel\CacheWarmer\CacheWarmerInterface;

class RecordDirectoriesCacheWarmer implements CacheWarmerInterface
{
    public ?string $cacheDir = null;
    public ?string $buildDir = null;

    #[\Override]
    public function warmUp(string $cacheDir, ?string $buildDir = null): array
    {
        $this->cacheDir = $cacheDir;
        $this->buildDir = $buildDir;

        return [];
    }

    #[\Override]
    public function isOptional(): bool
    {
        return true;
    }
}
