# SampleSyncApp [![PHP Composer](https://github.com/aguilita1/SampleSyncApp/actions/workflows/php.yml/badge.svg?branch=main&event=push)](https://github.com/aguilita1/SampleSyncApp/actions/workflows/php.yml) [![PHP Version](https://img.shields.io/badge/PHP-v8.6.1-blue)](https://www.php.net/ChangeLog-8.php) [![Alpine Linux Version](https://img.shields.io/badge/Alpine_Linux-v3.25.1-blue)](https://alpinelinux.org/releases/) [![Composer Version](https://img.shields.io/badge/Composer-v2.11.4-blue)](https://github.com/composer/composer/releases)
A reference implementation to demonstrate how to use GitHub Actions with a simple PHP CLI synchronization application.
* Published Docker Images: [https://hub.docker.com/r/luigui/samplesyncapp](https://hub.docker.com/r/luigui/samplesyncapp)

## Docker Official Approved Base Images
* [PHP](https://github.com/docker-library/official-images/blob/master/library/php)
* [Composer](https://github.com/docker-library/official-images/blob/master/library/composer)

## Demonstrates Various Continuous Integration Tasks
### PHP Quality Checks (`php-quality`)
- Checkout Code [`actions/checkout@v7`](https://github.com/marketplace/actions/checkout)
- Setup PHP 8.6 with `mbstring` & `xdebug` [`shivammathur/setup-php@v2`](https://github.com/marketplace/actions/setup-php-action)
- Validate Composer configuration `composer validate --strict`
- Cache Composer dependencies [`actions/cache@v6`](https://github.com/marketplace/actions/cache)
- Install Composer dependencies `composer install`
- Verify platform requirements `composer check-platform-reqs`
- Composer Security Audit `composer audit --locked`
- PHP Static Analysis `vendor/bin/phpstan` [v2.4.1](https://github.com/phpstan/phpstan/releases) 
- PHPUnit Tests with coverage `vendor/bin/phpunit` [v13.5.6](https://github.com/sebastianbergmann/phpunit/releases) 
- Annotate PR Checks from JUnit [`dorny/test-reporter@v3.3.3`](https://github.com/dorny/test-reporter)
- Publish Step Summary [`$GITHUB_STEP_SUMMARY`](https://docs.github.com/en/actions/reference/workflows-and-actions/workflow-commands)
- Upload Test & Coverage Artifacts [`actions/upload-artifact@v7`](https://github.com/marketplace/actions/upload-artifact)

### Docker Build & Security (`docker-build`)
- Set up QEMU [`docker/setup-qemu-action@v4`](https://github.com/marketplace/actions/docker-setup-qemu)
- Set up Docker Buildx [`docker/setup-buildx-action@v4`](https://github.com/marketplace/actions/docker-setup-buildx)
- Docker Meta [`docker/metadata-action@v6`](https://github.com/marketplace/actions/docker-metadata-action)
- Login to Docker Hub [`docker/login-action@v4`](https://github.com/marketplace/actions/docker-login)
- Build and Push Docker Image [`docker/build-push-action@v7`](https://github.com/marketplace/actions/build-and-push-docker-images)
- Docker Scout Vulnerability Scan [`docker/scout-action@v1.30.0`](https://github.com/marketplace/actions/docker-scout)
- Upload SARIF Security Results [`github/codeql-action/upload-sarif@v4`](https://github.com/github/codeql-action)

### AI-Powered Pull Request Reviews
- PR-Agent [the-pr-agent/pr-agent@v0.51.0](https://github.com/marketplace/actions/the-pr-agent)
- Gemini Primary and Fallback Models [`gemini/gemini-3.8-flash`, `gemini/gemini-3.6-flash`, `gemini/gemini-3.5-flash-lite`](https://aistudio.google.com/docs/models)