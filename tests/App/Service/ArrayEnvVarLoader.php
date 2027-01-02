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

namespace tests\Gnugat\MicroFrameworkBundle\App\Service;

use Symfony\Component\DependencyInjection\EnvVarLoaderInterface;

class ArrayEnvVarLoader implements EnvVarLoaderInterface
{
    #[\Override]
    public function loadEnvVars(): array
    {
        return ['MICRO_FRAMEWORK_BUNDLE_LOADED' => 'from the loader'];
    }
}
