<?php

declare(strict_types=1);

namespace Futape\TidalArtistsSync\Oauth2;

use Futape\TidalArtistsSync\StreamLogger;
use GuzzleHttp\Exception\GuzzleException;
use InvalidArgumentException;
use JsonException;
use League\OAuth2\Client\Provider\Exception\IdentityProviderException;
use League\OAuth2\Client\Token\AccessToken;
use League\OAuth2\Client\Token\AccessTokenInterface;
use RuntimeException;
use UnexpectedValueException;

// todo: add (debug) logging
class AccessTokenStore
{
    private const EXPIRATION_BUFFER = 60;
    // todo: add .json suffix
    private const TOKEN_FILE_PATH = __DIR__ . '/../../var/accesstoken';

    private ?AccessTokenInterface $token = null;

    public function __construct(
        private readonly TidalProvider $provider,
        private readonly StreamLogger $logger,
    ) {
    }

    /**
     * @throws RuntimeException
     * @throws GuzzleException
     * @throws InvalidArgumentException
     * @throws JsonException
     * @throws IdentityProviderException
     * @throws UnexpectedValueException
     */
    public function getToken(): AccessTokenInterface
    {
        if ($this->token === null) {
            $this->token = new AccessToken(
                json_decode(file_get_contents(self::TOKEN_FILE_PATH), true, flags: JSON_THROW_ON_ERROR)
            );
        }

        if (
            !$this->token->hasExpired() &&
            $this->token->getExpires() >= $this->token->getTimeNow() + self::EXPIRATION_BUFFER
        ) {
            return $this->token;
        }

        if ($this->token->getRefreshToken() === null) {
            throw new RuntimeException('Access token expired, no refresh token available');
        }

        $this->logger->debug('Refreshing access token');

        $newToken = $this->provider->getAccessToken(
            'refresh_token',
            [
                'refresh_token' => $this->token->getRefreshToken(),
            ]
        );

        if ($newToken->getRefreshToken() === null) {
            $this->logger->debug('Keeping old refresh token');

            $newToken->setRefreshToken($this->token->getRefreshToken());
        }

        $this->setToken($newToken);

        return $this->getToken();
    }

    /**
     * @throws JsonException
     */
    public function setToken(AccessTokenInterface $token): void
    {
        $this->logger->debug('Setting access token');

        file_put_contents(
            self::TOKEN_FILE_PATH,
            json_encode($token, flags: JSON_THROW_ON_ERROR)
        );

        $this->token = $token;
    }
}
