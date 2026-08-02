<?php

declare(strict_types=1);

namespace Futape\TidalArtistsSync\Oauth2;

use BadMethodCallException;
use League\OAuth2\Client\Provider\AbstractProvider;
use League\OAuth2\Client\Provider\Exception\IdentityProviderException;
use League\OAuth2\Client\Provider\ResourceOwnerInterface;
use League\OAuth2\Client\Token\AccessToken;
use League\OAuth2\Client\Tool\BearerAuthorizationTrait;
use Psr\Http\Message\ResponseInterface;

class TidalProvider extends AbstractProvider
{
    use BearerAuthorizationTrait;

    /**
     * Returns the base URL for authorizing a client.
     *
     * Eg. https://oauth.service.com/authorize
     */
    public function getBaseAuthorizationUrl(): string
    {
        return 'https://login.tidal.com/authorize';
    }

    /**
     * Returns the base URL for requesting an access token.
     *
     * Eg. https://oauth.service.com/token
     */
    public function getBaseAccessTokenUrl(array $params): string
    {
        return 'https://auth.tidal.com/v1/oauth2/token';
    }

    /**
     * Returns the URL for requesting the resource owner's details.
     *
     * @throws BadMethodCallException
     *
     * @todo implement https://tidal-music.github.io/tidal-api-reference/?accessTier=THIRD_PARTY#/users/get_users__id_
     */
    public function getResourceOwnerDetailsUrl(AccessToken $token): string
    {
        throw new BadMethodCallException(__METHOD__ . ' not implemented');
    }

    /**
     * Returns the default scopes used by this provider.
     *
     * This should only be the scopes that are required to request the details
     * of the resource owner, rather than all the available scopes.
     */
    protected function getDefaultScopes(): array
    {
        return [];
    }

    /**
     * Checks a provider response for errors.
     *
     * @param array|string $data Parsed response data
     *
     * @throws IdentityProviderException
     */
    protected function checkResponse(ResponseInterface $response, $data): void
    {
        if ($response->getStatusCode() < 200 || $response->getStatusCode() > 299) {
            throw new IdentityProviderException(
                'Provider response not successful',
                $response->getStatusCode(),
                (string) $response->getBody(),
            );
        }
    }

    /**
     * Generates a resource owner object from a successful resource owner
     * details request.
     *
     * @throws BadMethodCallException
     */
    protected function createResourceOwner(array $response, AccessToken $token): ResourceOwnerInterface
    {
        throw new BadMethodCallException(__METHOD__ . ' not implemented');
    }

    protected function getPkceMethod(): string
    {
        return self::PKCE_METHOD_S256;
    }

    protected function getScopeSeparator(): string
    {
        return ' ';
    }
}
