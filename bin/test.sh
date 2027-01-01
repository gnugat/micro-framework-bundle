#!/usr/bin/env sh

rm -rf var
composer --quiet dump --optimize
# The bundles that require `symfony/framework-bundle` are tested separately, as the other tests have to run without it
composer --quiet --working-dir=compatibility update

vendor/bin/phpunit && \
  compatibility/vendor/bin/phpunit --configuration=compatibility && \
  PHP_CS_FIXER_IGNORE_ENV=1 vendor/bin/php-cs-fixer fix --allow-risky=yes
