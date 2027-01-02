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

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\AsRoutingConditionService;

#[AsRoutingConditionService('has_token')]
class HasToken
{
    public function check(Request $request): bool
    {
        return $request->query->has('token');
    }
}
