# Tests

`KernelTestCase` and `WebTestCase` are in `FrameworkBundle`. With `MicroFrameworkBundle`, tests use the kernel directly.

## SingletonTestKernel

In [worker mode](02-performance.md#worker-mode), Symfony stays in memory between requests.
With a singleton, it can also stay in memory between tests. Create it in `tests/SingletonTestKernel.php`:

```php
<?php

declare(strict_types=1);

namespace App\Tests;

use App\Kernel;

final class SingletonTestKernel
{
    private static ?Kernel $kernel = null;

    public static function get(): Kernel
    {
        if (null === self::$kernel) {
            self::$kernel = new Kernel('test', false);
            self::$kernel->boot();
        }

        return self::$kernel;
    }
}
```

All the tests then use the same connection to the database. With a new kernel in each test, each one opens its own:
after 100 of them, PostgreSQL refuses the next ones by default.

> **Note**: as in worker mode, services keep their data between tests.

## Cache

As debug is off, like in production, Symfony doesn't check if the code has changed since the cache was created.
To clear it only when it's needed, create `bin/sfcc-if-stale.sh`:

```sh
#!/usr/bin/env sh

if [ -d var/cache/test ] && [ -z "$(find src config .env* composer.lock -newer var/cache/test -print -quit)" ]; then
    exit 0
fi

php bin/console cache:clear --env=test --no-debug
```

Then run it before the tests:

```console
sh bin/sfcc-if-stale.sh && vendor/bin/phpunit
```

## Controllers

Send a `Request` to the kernel, and check the `Response`:

```php
<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Tests\SingletonTestKernel;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class HelloControllerTest extends TestCase
{
    #[Test]
    public function it_says_hello(): void
    {
        $response = SingletonTestKernel::get()->handle(Request::create('/hello?name=Igor'));

        self::assertSame(Response::HTTP_OK, $response->getStatusCode(), (string) $response->getContent());
        self::assertSame('Hello Igor', $response->getContent());
    }
}
```

## Commands

Run the command with `ApplicationTester`. For example with `app:greet`, which has a `name` argument:

```php
<?php

declare(strict_types=1);

namespace App\Tests\Command;

use App\Tests\SingletonTestKernel;
use Gnugat\MicroFrameworkBundle\Service\KernelApplication;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\ApplicationTester;

final class GreetCommandTest extends TestCase
{
    #[Test]
    public function it_greets(): void
    {
        $application = new KernelApplication(SingletonTestKernel::get());
        $application->setAutoExit(false);
        $tester = new ApplicationTester($application);

        $tester->run(['command' => 'app:greet', 'name' => 'Igor']);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode(), $tester->getDisplay());
        self::assertStringContainsString('Hello Igor', $tester->getDisplay());
    }
}
```
