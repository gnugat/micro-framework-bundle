# Tests

`KernelTestCase` and `WebTestCase` are in `FrameworkBundle`. With `MicroFrameworkBundle`, tests use the kernel directly.

First, install PHPUnit:

```console
composer require --dev phpunit/phpunit
```

## SingletonTestKernel

In [worker mode](02-performance.md#worker-mode), Symfony stays in memory between requests.
With a singleton, it can also stay in memory between tests. Create it in `tests/SingletonTestKernel.php`:

```php
<?php

declare(strict_types=1);

namespace App\Tests;

use App\Kernel;
use Gnugat\MicroFrameworkBundle\Service\KernelApplication;
use Symfony\Component\Console\Tester\ApplicationTester;

final class SingletonTestKernel
{
    private static ?ApplicationTester $application = null;
    private static ?Kernel $kernel = null;

    public static function get(): Kernel
    {
        if (null === self::$kernel) {
            self::$kernel = new Kernel('test', false);
            self::$kernel->boot();
        }

        return self::$kernel;
    }

    public static function getApplication(): ApplicationTester
    {
        if (null === self::$application) {
            $application = new KernelApplication(self::get());
            $application->setAutoExit(false);
            self::$application = new ApplicationTester($application);
        }

        return self::$application;
    }
}
```

This way, all the tests share one connection to the database. With a new kernel in each test, each one opens its own,
and after about 100 of them PostgreSQL refuses the next ones, with its default configuration.

> **Note**: as in worker mode, services keep their data between tests, so they have to be stateless.
> If one can't be, implement [`ResetInterface`](https://symfony.com/doc/current/service_container.html#resetting-services):
> Symfony calls its `reset()` method before the next request.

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
        $kernel = SingletonTestKernel::get();
        $request = Request::create('/hello?name=Igor');

        $response = $kernel->handle($request);

        self::assertSame(Response::HTTP_OK, $response->getStatusCode(), (string) $response->getContent());
        self::assertSame('Hello Igor', $response->getContent());
    }
}
```

## Commands

Run the command with the application, and check its status code and what it displays.
For example with `app:greet`, which has a `name` argument:

```php
<?php

declare(strict_types=1);

namespace App\Tests\Command;

use App\Tests\SingletonTestKernel;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;

final class GreetCommandTest extends TestCase
{
    #[Test]
    public function it_greets(): void
    {
        $application = SingletonTestKernel::getApplication();

        $application->run(['command' => 'app:greet', 'name' => 'Igor']);

        self::assertSame(Command::SUCCESS, $application->getStatusCode(), $application->getDisplay());
        self::assertStringContainsString('Hello Igor', $application->getDisplay());
    }
}
```

## Services

With `KernelTestCase`, `getContainer()` also gives access to private services. Here they have to be made public,
to get them with `SingletonTestKernel::get()->getContainer()->get(MyService::class)`.

To only do it in tests, add this at the end of `config/services.yaml`:

```yaml
when@test:
    services:
        _defaults:
            autowire: true
            autoconfigure: true

        App\Service\MyService:
            public: true
```
