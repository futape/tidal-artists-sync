<?php

declare(strict_types=1);

namespace Futape\TidalArtistsSync;

use DomainException;
use Futape\TidalArtistsSync\Oauth2\AccessTokenStore;
use Futape\TidalArtistsSync\Oauth2\TidalProvider;
use GuzzleHttp\Exception\GuzzleException;
use InvalidArgumentException;
use JsonException;
use League\OAuth2\Client\Provider\Exception\IdentityProviderException;
use Psr\Http\Message\RequestInterface;
use RuntimeException;
use UnexpectedValueException;

class TidalClient
{
    private const REQUEST_RATE_MICROSECONDS = 5_000_000;

    private const REQUEST_RETRY_RATE_MICROSECONDS = 3_000_000;
    private const REQUEST_RETRY_MAX = 3;

    private ?float $lastRequestTimestamp = null;

    public function __construct(
        private readonly TidalProvider $provider,
        private readonly AccessTokenStore $tokenStore,
        private readonly StreamLogger $logger,
    ) {
    }

    /**
     * @throws GuzzleException
     * @throws IdentityProviderException
     * @throws RuntimeException
     * @throws UnexpectedValueException
     * @throws InvalidArgumentException
     * @throws JsonException
     */
    public function createRequest(
        string $method,
        string $endpoint,
        array $parameters = [],
        array $options = [],
    ): RequestInterface {
        $options['headers'] ??= [];
        $options['headers'] += [
            'accept' => 'application/vnd.api+json',
            'content-type' => 'application/vnd.api+json',
        ];

        $url = "https://openapi.tidal.com/v2{$endpoint}";
        if (($query = $this->buildQuery($parameters)) !== '') {
            $url .= (str_contains($url, '?') ? '&' : '?') . $query;
        }

        return $this->provider->getAuthenticatedRequest(
            $method,
            $url,
            $this->tokenStore->getToken(),
            $options
        );
    }

    private function buildQuery(array $parameters, string $keyPrefix = ''): string
    {
        // tidal api expects multiple values for one parameter to exist not in array-notation
        // (i.e `foo[0]=1&foo[1]=2` or `foo[]=1&foo[]=2`), but as multiple instances of that parameter
        // (i.e. `foo=1&foo=2`).
        // if a nested list-kind array is detected, which itself does not contain nested values, treat it the way, the
        // tidal api expects it.
        if (
            $keyPrefix !== '' &&
            array_is_list($parameters) &&
            !array_any($parameters, fn($value) => is_array($value))
        ) {
            $query = implode(
                "&{$keyPrefix}=",
                array_map(fn($value) => urlencode($value), $parameters),
            );

            return $query !== ''
                ? "{$keyPrefix}={$query}"
                : $query;
        }

        $query = '';

        foreach ($parameters as $key => $value) {
            $encodedKey = $keyPrefix !== ''
                ? $keyPrefix . urlencode("[{$key}]")
                : urlencode($key);

            if (is_array($value)) {
                if (($subQuery = $this->buildQuery($value, $encodedKey)) !== '') {
                    $query .= "&{$subQuery}";
                }
            } else {
                $query .= sprintf('&%s=%s', $encodedKey, urlencode($value));
            }
        }

        return ltrim($query, '&');
    }

    /**
     * @throws UnexpectedValueException
     * @throws RuntimeException
     */
    public function getParsedResponse(RequestInterface $request): ?array
    {
        if (
            (
                $request->getMethod() === 'DELETE' ||
                $request->getMethod() === 'POST' ||
                $request->getMethod() === 'PATCH' ||
                $request->getMethod() === 'PUT'
            ) &&
            !$request->hasHeader('idempotency-key')
        ) {
            $request = $request->withHeader('idempotency-key', uniqid(more_entropy: true));
        }

        for ($retry = 0; true; $retry++) {
            if ($retry > self::REQUEST_RETRY_MAX) {
                throw new RuntimeException('Request retry limit exceeded');
            }

            if ($retry > 0) {
                $sleep = self::REQUEST_RETRY_RATE_MICROSECONDS;
                for ($i = 1; $i <= $retry; $i++) {
                    $sleep *= $i;
                }

                $this->logger->info(
                    sprintf(
                        'Sleeping for %d microseconds and retrying request',
                        $sleep,
                    )
                );

                $this->sleep($sleep);
            }

            // https://github.com/orgs/tidal-music/discussions/144
            if (
                $this->lastRequestTimestamp !== null &&
                ($elapsed = (int) ((microtime(true) - $this->lastRequestTimestamp) * 1_000_000)) < self::REQUEST_RATE_MICROSECONDS
            ) {
                $sleep = self::REQUEST_RATE_MICROSECONDS - $elapsed;

                $this->logger->debug(
                    sprintf(
                        'Sleeping for %d microseconds before sending request',
                        $sleep,
                    )
                );

                $this->sleep($sleep);
            }

            try {
                return ($response = $this->provider->getParsedResponse($request)) === ''
                    ? null
                    : $response;
            } catch (IdentityProviderException|UnexpectedValueException|GuzzleException $e) {
                $this->logger->error(
                    sprintf(
                        'Retrieving parsed response failed: %s (%s)%s%s',
                        $e->getMessage(),
                        $e->getCode(),
                        $e instanceof IdentityProviderException
                            ? "; Response: {$e->getResponseBody()}"
                            : '',
                        $e->getPrevious() !== null
                            ? "; Previous: {$e->getPrevious()->getMessage()} ({{$e->getPrevious()->getCode()})"
                            : '',
                    )
                );
            } finally {
                $this->lastRequestTimestamp = microtime(true);
            }
        }
    }

    private function sleep(int $microseconds): void
    {
        if ($microseconds >= 1_000_000) {
            $seconds = (int) floor($microseconds / 1_000_000);
            $microseconds -= $seconds * 1_000_000;

            sleep($seconds);
        }

        usleep($microseconds);
    }

    /**
     * @throws GuzzleException
     * @throws IdentityProviderException
     * @throws InvalidArgumentException
     * @throws JsonException
     * @throws RuntimeException
     * @throws UnexpectedValueException
     */
    public function getUserCollectionTracksRequest(
        array $parameters = [],
        ?string $endpoint = null,
    ): RequestInterface {
        return $this->createRequest(
            'GET',
            $endpoint ?? '/userCollectionTracks/me',
            $parameters,
        );
    }

    /**
     * @throws GuzzleException
     * @throws IdentityProviderException
     * @throws InvalidArgumentException
     * @throws JsonException
     * @throws RuntimeException
     * @throws UnexpectedValueException
     */
    public function getUserCollectionTracksItemsRequest(
        array $parameters = [],
        ?string $endpoint = null,
    ): RequestInterface {
        return $this->createRequest(
            'GET',
            $endpoint ?? '/userCollectionTracks/me/relationships/items',
            $parameters,
        );
    }

    /**
     * @throws GuzzleException
     * @throws IdentityProviderException
     * @throws InvalidArgumentException
     * @throws JsonException
     * @throws RuntimeException
     * @throws UnexpectedValueException
     */
    public function getTracksRequest(
        array $parameters = [],
        ?string $endpoint = null,
    ): RequestInterface {
        return $this->createRequest(
            'GET',
            $endpoint ?? '/tracks',
            $parameters,
        );
    }

    /**
     * @throws GuzzleException
     * @throws IdentityProviderException
     * @throws InvalidArgumentException
     * @throws JsonException
     * @throws RuntimeException
     * @throws UnexpectedValueException
     */
    public function getPlaylistsRequest(
        array $parameters = [],
        ?string $endpoint = null,
    ): RequestInterface {
        return $this->createRequest(
            'GET',
            $endpoint ?? '/playlists',
            $parameters,
        );
    }

    /**
     * @throws GuzzleException
     * @throws IdentityProviderException
     * @throws InvalidArgumentException
     * @throws JsonException
     * @throws RuntimeException
     * @throws UnexpectedValueException
     */
    public function getPlaylistTracksRequest(
        string $playlistId,
        array $parameters = [],
        ?string $endpoint = null,
    ): RequestInterface {
        return $this->createRequest(
            'GET',
            $endpoint ?? sprintf('/playlists/%s/relationships/items', $playlistId),
            $parameters,
        );
    }

    /**
     * @throws GuzzleException
     * @throws IdentityProviderException
     * @throws InvalidArgumentException
     * @throws JsonException
     * @throws RuntimeException
     * @throws UnexpectedValueException
     */
    public function createPlaylistRequest(
        string $name,
        ?string $description = null,
        ?string $accessType = null,
        array $parameters = []
    ): RequestInterface {
        $attributes = [
            'name' => $name,
        ];
        if ($description !== null) {
            $attributes['description'] = $description;
        }
        if ($accessType !== null) {
            $attributes['accessType'] = $accessType;
        }

        return $this->createRequest(
            'POST',
            '/playlists',
            $parameters,
            [
                'body' => json_encode(
                    [
                        'data' => [
                            'type' => 'playlists',
                            'attributes'=> $attributes,
                        ]
                    ],
                    JSON_THROW_ON_ERROR,
                )
            ]
        );
    }

    /**
     * @throws GuzzleException
     * @throws IdentityProviderException
     * @throws InvalidArgumentException
     * @throws JsonException
     * @throws RuntimeException
     * @throws UnexpectedValueException
     */
    public function deletePlaylistRequest(
        string $playlistId,
        array $parameters = [],
    ): RequestInterface {
        return $this->createRequest(
            'DELETE',
            sprintf('/playlists/%s', $playlistId),
            $parameters,
        );
    }

    /**
     * @param array<string> $itemIds
     * @return RequestInterface
     * @throws GuzzleException
     * @throws IdentityProviderException
     * @throws InvalidArgumentException
     * @throws JsonException
     * @throws RuntimeException
     * @throws UnexpectedValueException*@throws DomainException
     */
    public function addItemsToPlaylistRequest(
        string $playlistId,
        array $itemIds,
        array $parameters = []
    ): RequestInterface {
        if (count($itemIds) < 1 || count($itemIds) > 50) {
            throw new DomainException('Size of item IDS array must be between 1 and 50');
        }

        return $this->createRequest(
            'POST',
            sprintf('/playlists/%s/relationships/items', $playlistId),
            $parameters,
            [
                'body' => json_encode(
                    // todo: add meta.onDuplicates=SKIP
                    [
                        'data' => array_map(fn($itemId) => ['type' => 'tracks', 'id' => $itemId], $itemIds)
                    ],
                    JSON_THROW_ON_ERROR,
                )
            ]
        );
    }

    /**
     * @param array<array{id: string, itemId: string}> $items
     *
     * @throws GuzzleException
     * @throws IdentityProviderException
     * @throws InvalidArgumentException
     * @throws JsonException
     * @throws RuntimeException
     * @throws UnexpectedValueException
     * @throws DomainException
     */
    public function removeItemsFromPlaylistRequest(
        string $playlistId,
        array $items,
        array $parameters = []
    ): RequestInterface {
        if (count($items) < 1 || count($items) > 50) {
            throw new DomainException('Size of items array must be between 1 and 50');
        }

        return $this->createRequest(
            'DELETE',
            sprintf('/playlists/%s/relationships/items', $playlistId),
            $parameters,
            [
                'body' => json_encode(
                    [
                        'data' => array_map(
                            fn($item) =>
                                [
                                    'type' => 'tracks',
                                    'id' => $item['id'],
                                    'meta' => [
                                        'itemId' => $item['itemId'],
                                    ],
                                ],
                            $items
                        )
                    ],
                    JSON_THROW_ON_ERROR,
                )
            ]
        );
    }
}
