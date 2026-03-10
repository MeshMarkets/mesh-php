<?php

declare(strict_types=1);

namespace Mesh\Client;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Exception\RequestException;
use Mesh\Exception\MeshException;
use Psr\Http\Message\ResponseInterface;

class MeshClient
{
    private Client $http;
    private ?string $bearerToken = null;

    public function __construct(string $baseUrl)
    {
        $this->http = new Client([
            'base_uri' => rtrim($baseUrl, '/') . '/',
            'headers' => [
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ],
        ]);
    }

    public function setBearerToken(?string $token): void
    {
        $this->bearerToken = $token;
    }

    /**
     * @return array<string, mixed>
     */
    private function getHeaders(): array
    {
        $headers = [];
        if ($this->bearerToken !== null) {
            $headers['Authorization'] = 'Bearer ' . $this->bearerToken;
        }
        return $headers;
    }

    /**
     * @param array<string, string|int|null> $query
     * @return array<string, mixed>
     * @throws MeshException
     */
    private function request(string $method, string $path, array $query = [], ?array $body = null): array
    {
        $options = ['headers' => $this->getHeaders()];
        if (!empty($query)) {
            $options['query'] = array_filter($query, fn($v) => $v !== null && $v !== '');
        }
        if ($body !== null) {
            $options['json'] = $body;
        }

        try {
            $response = $this->http->request($method, $path, $options);
        } catch (RequestException $e) {
            $response = $e->getResponse();
            $statusCode = $response ? $response->getStatusCode() : 0;
            $message = $this->extractErrorMessage($response);
            throw new MeshException($message, $statusCode);
        } catch (GuzzleException $e) {
            throw new MeshException($e->getMessage(), 0);
        }

        $bodyStr = (string) $response->getBody();
        if ($bodyStr === '' || $response->getStatusCode() === 204) {
            return [];
        }
        $decoded = json_decode($bodyStr, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new MeshException('Invalid JSON response', $response->getStatusCode());
        }
        return $decoded;
    }

    private function extractErrorMessage(?ResponseInterface $response): string
    {
        if ($response === null) {
            return 'Request failed';
        }
        $body = (string) $response->getBody();
        $decoded = json_decode($body, true);
        if (is_array($decoded) && isset($decoded['message'])) {
            return (string) $decoded['message'];
        }
        return $body ?: $response->getReasonPhrase();
    }

    // Health
    public function getHealth(): array
    {
        return $this->request('GET', 'health');
    }

    // Users
    public function createOrGetUser(?string $email = null, ?string $phone = null, ?string $profilePhotoUrl = null, ?string $city = null): array
    {
        return $this->request('POST', 'users', [], array_filter([
            'email' => $email,
            'phone' => $phone,
            'profile_photo_url' => $profilePhotoUrl,
            'city' => $city,
        ], fn($v) => $v !== null));
    }

    public function getUser(string $id): array
    {
        return $this->request('GET', "users/{$id}");
    }

    public function updateUser(string $id, ?string $email = null, ?string $phone = null, ?string $profilePhotoUrl = null, ?string $city = null): array
    {
        return $this->request('PATCH', "users/{$id}", [], array_filter([
            'email' => $email,
            'phone' => $phone,
            'profile_photo_url' => $profilePhotoUrl,
            'city' => $city,
        ], fn($v) => $v !== null));
    }

    public function getTrustScore(string $userId): array
    {
        return $this->request('GET', "users/{$userId}/trust-score");
    }

    public function getTrustEvents(string $userId, int $limit = 50): array
    {
        return $this->request('GET', "users/{$userId}/trust-events", ['limit' => $limit]);
    }

    // Listings
    public function listListings(int $limit = 20, int $offset = 0, ?string $status = null, ?string $sellerId = null): array
    {
        return $this->request('GET', 'listings', [
            'limit' => $limit,
            'offset' => $offset,
            'status' => $status,
            'sellerId' => $sellerId,
        ]);
    }

    public function searchListings(
        ?float $lat = null,
        ?float $lng = null,
        ?float $radiusKm = null,
        ?string $category = null,
        ?float $minPrice = null,
        ?float $maxPrice = null,
        int $limit = 20,
        int $offset = 0
    ): array {
        $query = ['limit' => $limit, 'offset' => $offset];
        if ($lat !== null) $query['lat'] = $lat;
        if ($lng !== null) $query['lng'] = $lng;
        if ($radiusKm !== null) $query['radiusKm'] = $radiusKm;
        if ($category !== null) $query['category'] = $category;
        if ($minPrice !== null) $query['minPrice'] = $minPrice;
        if ($maxPrice !== null) $query['maxPrice'] = $maxPrice;
        return $this->request('GET', 'listings/search', $query);
    }

    public function getListing(string $id): array
    {
        return $this->request('GET', "listings/{$id}");
    }

    public function createListing(
        string $title,
        string $description,
        string $category,
        string $condition,
        float $price,
        ?string $currency = null,
        ?string $city = null,
        ?float $latitude = null,
        ?float $longitude = null
    ): array {
        return $this->request('POST', 'listings', [], array_filter([
            'title' => $title,
            'description' => $description,
            'category' => $category,
            'condition' => $condition,
            'price' => $price,
            'currency' => $currency,
            'city' => $city,
            'latitude' => $latitude,
            'longitude' => $longitude,
        ], fn($v) => $v !== null));
    }

    public function updateListing(string $id, ?string $title = null, ?string $description = null, ?float $price = null): array
    {
        return $this->request('PATCH', "listings/{$id}", [], array_filter([
            'title' => $title,
            'description' => $description,
            'price' => $price,
        ], fn($v) => $v !== null));
    }

    public function addListingPhoto(string $listingId, string $imageUrl): array
    {
        return $this->request('POST', "listings/{$listingId}/photos", [], ['image_url' => $imageUrl]);
    }

    public function archiveListing(string $id): array
    {
        return $this->request('POST', "listings/{$id}/archive", [], []);
    }

    // Media
    public function getPresignedUploadUrl(string $listingId, string $contentType): array
    {
        return $this->request('POST', 'media/presigned-upload', [], [
            'listing_id' => $listingId,
            'content_type' => $contentType,
        ]);
    }

    // Offers
    public function submitOffer(string $listingId, float $offerPrice, ?string $message = null): array
    {
        return $this->request('POST', 'offers', [], array_filter([
            'listing_id' => $listingId,
            'offer_price' => $offerPrice,
            'message' => $message,
        ], fn($v) => $v !== null));
    }

    public function acceptOffer(string $id): array
    {
        return $this->request('POST', "offers/{$id}/accept", [], []);
    }

    public function rejectOffer(string $id): array
    {
        return $this->request('POST', "offers/{$id}/reject", [], []);
    }

    public function withdrawOffer(string $id): array
    {
        return $this->request('POST', "offers/{$id}/withdraw", [], []);
    }

    public function listMyOffersAsBuyer(int $limit = 20, int $offset = 0): array
    {
        return $this->request('GET', 'offers/my/buyer', ['limit' => $limit, 'offset' => $offset]);
    }

    public function listOffersForListing(string $listingId): array
    {
        return $this->request('GET', "offers/listing/{$listingId}");
    }

    public function getOffer(string $id): array
    {
        return $this->request('GET', "offers/{$id}");
    }

    // Transactions
    public function listTransactionsAsBuyer(int $limit = 20, int $offset = 0, ?string $status = null): array
    {
        return $this->request('GET', 'transactions/my/buyer', [
            'limit' => $limit,
            'offset' => $offset,
            'status' => $status,
        ]);
    }

    public function listTransactionsAsSeller(int $limit = 20, int $offset = 0, ?string $status = null): array
    {
        return $this->request('GET', 'transactions/my/seller', [
            'limit' => $limit,
            'offset' => $offset,
            'status' => $status,
        ]);
    }

    public function getTransaction(string $id): array
    {
        return $this->request('GET', "transactions/{$id}");
    }

    // Escrow
    public function createPaymentIntent(string $transactionId): array
    {
        return $this->request('POST', 'escrow/create-payment-intent', [], ['transaction_id' => $transactionId]);
    }

    public function releaseEscrow(string $transactionId): array
    {
        return $this->request('POST', "escrow/release/{$transactionId}", [], []);
    }

    // Exchanges
    public function scheduleExchange(
        string $transactionId,
        ?string $locationName = null,
        ?string $address = null,
        ?string $scheduledAt = null
    ): array {
        return $this->request('POST', "transactions/{$transactionId}/exchange", [], array_filter([
            'location_name' => $locationName,
            'address' => $address,
            'scheduled_at' => $scheduledAt,
        ], fn($v) => $v !== null));
    }

    public function confirmExchange(string $exchangeId): array
    {
        return $this->request('PATCH', "exchanges/{$exchangeId}/confirm", [], []);
    }

    public function getExchange(string $transactionId): array
    {
        return $this->request('GET', "transactions/{$transactionId}/exchange");
    }

    // Reviews
    public function createReview(string $transactionId, int $rating, ?string $comment = null): array
    {
        return $this->request('POST', "transactions/{$transactionId}/reviews", [], array_filter([
            'rating' => $rating,
            'comment' => $comment,
        ], fn($v) => $v !== null));
    }

    public function listReviewsForTransaction(string $transactionId): array
    {
        return $this->request('GET', "transactions/{$transactionId}/reviews");
    }

    public function listReviewsForUser(string $userId, int $limit = 20, int $offset = 0): array
    {
        return $this->request('GET', "users/{$userId}/reviews", ['limit' => $limit, 'offset' => $offset]);
    }

    // Notifications
    public function listNotifications(int $limit = 50, int $offset = 0): array
    {
        return $this->request('GET', 'notifications', ['limit' => $limit, 'offset' => $offset]);
    }

    public function markNotificationRead(string $id): void
    {
        $this->request('PATCH', "notifications/{$id}/read", [], []);
    }
}
