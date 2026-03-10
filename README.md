# Mesh PHP SDK

PHP client for the Mesh API. Uses Guzzle HTTP.

## Installation

```bash
composer require mesh/php
```

Or add to `composer.json`:

```json
{
  "require": {
    "mesh/php": "^1.0"
  },
  "repositories": [
    {
      "type": "path",
      "url": "../sdk/php"
    }
  ]
}
```

## Usage

```php
<?php

use Mesh\Client\MeshClient;
use Mesh\Exception\MeshException;

$client = new MeshClient('https://api.example.com');

// Set JWT token when user authenticates (Supabase session.access_token)
$client->setBearerToken($session->access_token);

try {
    // Public endpoints
    $health = $client->getHealth();
    $user = $client->getUser('user-id');
    $listings = $client->listListings(limit: 20);
    $search = $client->searchListings(lat: 37.7, lng: -122.4, radiusKm: 10);

    // Authenticated endpoints
    $me = $client->createOrGetUser(email: 'user@example.com');
    $offer = $client->submitOffer('listing-id', 99.99, 'Hi');
    $transactions = $client->listTransactionsAsBuyer();
} catch (MeshException $e) {
    echo "Error: " . $e->getMessage() . " (status: " . $e->getStatusCode() . ")";
}
```
