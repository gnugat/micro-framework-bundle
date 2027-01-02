# Tests

`KernelTestCase` and `WebTestCase` are in `FrameworkBundle`. With `MicroFrameworkBundle`,
tests extend PHPUnit's `TestCase` and use `SingletonTestKernel`.

First, install PHPUnit:

```console
composer require --dev phpunit/phpunit
```

## SingletonTestKernel

Here's what it replaces in `FrameworkBundle`:

| `KernelTestCase` and `WebTestCase`   | `SingletonTestKernel`          |
|--------------------------------------|--------------------------------|
| `self::bootKernel()`                 | `::get()`                      |
| `self::createClient()->request(...)` | `::get()->handle(...)`         |
| `self::runCommand(...)`              | `::getApplication()->run(...)` |
| `self::getContainer()`               | `::get()->getContainer()`      |

`KernelTestCase` and `WebTestCase` create a new kernel for each test. `SingletonTestKernel` only creates one,
in the `test` environment with debug off, and keeps it in memory between tests,
as [worker mode](02-performance.md#worker-mode) does between requests.

This way, all the tests share the same connection to the database, and they run faster:

![Time taken by PHPUnit: 19 ms instead of 58 ms for 200 "Hello World" tests, and 2.5 s instead of 3.6 s for the 780 tests of a real production project](06-tests-time.png)

The class of the kernel comes from the `KERNEL_CLASS` environment variable, which Symfony Flex sets in `.env.test`
when installing PHPUnit. In a project with many kernels, pass the class: `SingletonTestKernel::get(ApiKernel::class)`.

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

use Gnugat\MicroFrameworkBundle\Test\SingletonTestKernel;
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

use Gnugat\MicroFrameworkBundle\Test\SingletonTestKernel;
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

        self::assertSame(Command::SUCCESS, $application->getStatusCode(), $application->getErrorOutput());
        self::assertStringContainsString('Hello Igor', $application->getDisplay());
    }
}
```

`getApplication()` returns a `StderrApplicationTester`. With Symfony's `ApplicationTester`, the errors are
in `getDisplay()` with the rest, unless each call to `run()` has the `capture_stderr_separately` option.
Here they're always in `getErrorOutput()`, for example to check what's displayed when the name is missing:

```php
    #[Test]
    public function it_needs_a_name(): void
    {
        $application = SingletonTestKernel::getApplication();

        $application->run(['command' => 'app:greet']);

        self::assertSame(Command::FAILURE, $application->getStatusCode());
        self::assertStringContainsString('missing: "name"', $application->getErrorOutput());
    }
```

> **Note**: `getApplication()` uses the same application as `bin/console`.
> If the project has its own, give it to `StderrApplicationTester`, after calling `setAutoExit(false)`:
>
> ```php
> $application = new MyApplication(SingletonTestKernel::get());
> $application->setAutoExit(false);
>
> $tester = new StderrApplicationTester($application);
> ```

## Services

In the `test` environment, private services can be fetched from the container too:

```php
<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Service\Greeter;
use Gnugat\MicroFrameworkBundle\Test\SingletonTestKernel;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class GreeterTest extends TestCase
{
    #[Test]
    public function it_greets(): void
    {
        $container = SingletonTestKernel::get()->getContainer();
        $greeter = $container->get(Greeter::class);

        self::assertSame('Hello Igor', $greeter->greet('Igor'));
    }
}
```

> **Note**: as with `KernelTestCase`, Symfony removes the services that no other service uses.
> To test one of them, make it public.
