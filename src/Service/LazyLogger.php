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

use Psr\Log\AbstractLogger;
use Psr\Log\LoggerInterface;

/**
 * Only creates the logger when there's something to log.
 */
class LazyLogger extends AbstractLogger
{
    /**
     * @param \Closure(): LoggerInterface $createLogger
     */
    public function __construct(
        private readonly \Closure $createLogger,
    ) {
    }

    #[\Override]
    public function log($level, string|\Stringable $message, array $context = []): void
    {
        ($this->createLogger)()->log($level, $message, $context);
    }
}
