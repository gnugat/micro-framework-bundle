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

use Symfony\Component\DependencyInjection\EnvVarProcessorInterface;

class ReverseEnvVarProcessor implements EnvVarProcessorInterface
{
    public function getEnv(string $prefix, string $name, \Closure $getEnv): mixed
    {
        return strrev($getEnv($name));
    }

    public static function getProvidedTypes(): array
    {
        return ['reverse' => 'string'];
    }
}
