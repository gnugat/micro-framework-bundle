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
use Twig\Environment;

class TwigController
{
    public function __construct(
        private readonly Environment $twig,
    ) {
    }

    #[Route('/twig', name: 'twig')]
    public function show(Request $request): Response
    {
        return new Response($this->twig->render('page.html.twig', ['name' => 'Twig']));
    }
}
