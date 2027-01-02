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
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class RouterController
{
    public function __construct(
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {
    }

    #[Route('/words/{word}', requirements: ['word' => '\w+'])]
    public function word(Request $request): Response
    {
        return new Response($request->attributes->get('word'));
    }

    #[Route('/bytes/{word}', requirements: ['word' => '\w+'], options: ['utf8' => false])]
    public function byte(Request $request): Response
    {
        return new Response($request->attributes->get('word'));
    }

    #[Route('/numbers/{number}', name: 'number', requirements: ['number' => '\d+'])]
    public function number(Request $request): Response
    {
        return new Response($request->attributes->get('number'));
    }

    #[Route('/generate')]
    public function generate(Request $request): Response
    {
        return new Response($this->urlGenerator->generate('number', ['number' => 'one']));
    }

    #[Route('/route-name')]
    public function routeName(Request $request): Response
    {
        return new Response($request->attributes->get('_route'));
    }
}
