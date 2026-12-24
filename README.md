# SampleSyncApp [![PHP Composer](https://github.com/aguilita1/SampleSyncApp/actions/workflows/php.yml/badge.svg?branch=main&event=push)](https://github.com/aguilita1/SampleSyncApp/actions/workflows/php.yml) [![PHP Version](https://img.shields.io/badge/PHP-v8.6.1-blue)](https://www.php.net/ChangeLog-8.php) [![Alpine Linux Version](https://img.shields.io/badge/Alpine_Linux-v3.25.1-blue)](https://alpinelinux.org/releases/) [![Composer Version](https://img.shields.io/badge/Composer-v2.11.3-blue)](https://github.com/composer/composer/releases)
A reference implementation to demonstrate how to use GitHub Actions with a simple PHP CLI synchronization application.
* Published Docker Images: [https://hub.docker.com/r/luigui/samplesyncapp](https://hub.docker.com/r/luigui/samplesyncapp)

## Docker Official Approved Base Images
* [PHP](https://github.com/docker-library/official-images/blob/master/library/php)
* [Composer](https://github.com/docker-library/official-images/blob/master/library/composer)

## Demonstrates Various Continuous Integration Tasks
* Checkout Code [``actions/checkout@v7``](https://github.com/marketplace/actions/checkout)
* Validate `composer.json` and `composer.lock`  run: `composer validate --strict`
* Cache Dev Composer dependencies [``actions/cache@v6``](https://github.com/marketplace/actions/cache)
* Install DEV Dependencies [``php-actions/composer@v6``](https://github.com/marketplace/actions/composer-php-actions)
* PHP Static Analysis [``php-actions/phpstan@v3``](https://github.com/marketplace/actions/phpstan-php-actions)
* ~~PHPUnit Tests [``php-actions/phpunit@1789d1964b1bfda259b1cb42a72b65299c2cae35``](https://github.com/marketplace/actions/phpunit-php-actions?version=v4)~~
  * ![PHPUnit Status](https://img.shields.io/badge/broken-compile_failed-red) Unable to use action with extension `Xdebug`; using temporary workaround (run: `vendor/bin/phpunit`).
* Install Prod Dependencies [``php-actions/composer@v6``](https://github.com/marketplace/actions/composer-php-actions)
* Setup Docker Buildx [``docker/setup-buildx-action@v4``](https://github.com/marketplace/actions/docker-setup-buildx)
* Docker Meta [``docker/metadata-action@v6``](https://github.com/marketplace/actions/docker-metadata-action)
* Login to Docker Hub [``docker/login-action@v4``](https://github.com/marketplace/actions/docker-login)
* Build and Push Docker Image [``docker/build-push-action@v7``](https://github.com/marketplace/actions/build-and-push-docker-images)
* Docker Scout [``docker/scout-action@v1.30.0``](https://github.com/marketplace/actions/docker-scout)
* Upload SARIF result [``github/codeql-action/upload-sarif@v4``](https://github.com/github/codeql-action)
