# Standalone Repository Setup

This document describes how to publish and use mesh-php as its own repository.

## Prerequisites

- PHP 8.1+

## Development

```bash
composer install
php -r "require 'vendor/autoload.php'; new \Mesh\Client\MeshClient('https://api.example.com'); echo 'OK';"
```

## Publishing

If publishing to Packagist, ensure `composer.json` has correct `homepage` and `support.source`. Then tag a release and submit to packagist.org.

## Usage (Consumers)

```bash
composer require mesh/php
```

```php
use Mesh\Client\MeshClient;

$client = new MeshClient('https://api.example.com');
$client->setBearerToken($session['access_token']);
$health = $client->getHealth();
```

## Dependencies on Other Repos

- **mesh-core**: All API calls; consumers pass base URL to constructor
