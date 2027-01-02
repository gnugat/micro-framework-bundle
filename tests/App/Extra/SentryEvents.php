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

use Sentry\Event;

/**
 * Keeps the events, instead of sending them to Sentry.
 */
class SentryEvents
{
    /** @var list<Event> */
    public array $events = [];

    public function __invoke(Event $event): ?Event
    {
        $this->events[] = $event;

        return null;
    }
}
