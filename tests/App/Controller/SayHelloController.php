<?php

/*
 * This file is part of the gnugat/micro-framework-bundle package.
 *
 * (c) Loïc Faugeron <faugeron.loic@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace tests\Gnugat\MicroFrameworkBundle\App\Controller;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use tests\Gnugat\MicroFrameworkBundle\CustomBundle\src\CommandBus\SayHello;
use tests\Gnugat\MicroFrameworkBundle\CustomBundle\src\CommandBus\SayHelloHandler;

class SayHelloController
{
    private $sayHelloHandler;

    public function __construct(SayHelloHandler $sayHelloHandler)
    {
        $this->sayHelloHandler = $sayHelloHandler;
    }

    public function sayHello(Request $request): Response
    {
        return new Response($this->sayHelloHandler->handle(new SayHello(
            $request->attributes->get('name')
        )));
    }
}
