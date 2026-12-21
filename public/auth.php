<?php

declare(strict_types=1);

require_once __DIR__ . "/../vendor/autoload.php";

use Futape\TidalArtistsSync\FileReaderWriter;
use Futape\TidalArtistsSync\Oauth2\AccessTokenStore;
use Futape\TidalArtistsSync\Oauth2\TidalProviderFactory;
use Futape\TidalArtistsSync\StreamLogger;

header('content-type: text/plain');

$client = (new TidalProviderFactory())->createProvider();

session_start();

if (!isset($_GET['code'])) {
    $authUrl = $client->getAuthorizationUrl(
        [
            'scope' => [
                'playlists.read',
                'playlists.write',
                'collection.read',
            ]
        ]
    );

    $_SESSION['oauth2state'] = $client->getState();
    $_SESSION['oauth2pkceCode'] = $client->getPkceCode();

    header('location: ' . $authUrl, response_code: 303);
    exit;
}

if (empty($_GET['state']) || empty($_SESSION["oauth2state"]) || $_GET['state'] !== $_SESSION['oauth2state']) {
    throw new RuntimeException('Invalid state');
}

$client->setPkceCode($_SESSION['oauth2pkceCode']);

$token = $client->getAccessToken(
    'authorization_code',
    [
        'code' => $_GET['code'],
    ]
);

echo "Access Token: {$token->getToken()}\n";
echo "Refresh Token: {$token->getRefreshToken()}\n";
printf("Expires: %s\n", $token->getExpires() === null ? 'N/A' : date(DATE_ATOM, $token->getExpires()));
printf("Already expired?: %s\n", $token->hasExpired() ? 'expired' : 'not expired');

$stderr = fopen('php://stderr', 'w');

(new AccessTokenStore($client, new StreamLogger($stderr, $stderr), new FileReaderWriter()))->setToken($token);
fclose($stderr);
