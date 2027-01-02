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

use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

class FakeCsrfTokenManager implements CsrfTokenManagerInterface
{
    #[\Override]
    public function getToken(string $tokenId): CsrfToken
    {
        return new CsrfToken($tokenId, 'valid');
    }

    #[\Override]
    public function refreshToken(string $tokenId): CsrfToken
    {
        return $this->getToken($tokenId);
    }

    #[\Override]
    public function removeToken(string $tokenId): ?string
    {
        return null;
    }

    #[\Override]
    public function isTokenValid(CsrfToken $token): bool
    {
        return 'valid' === $token->getValue();
    }
}
