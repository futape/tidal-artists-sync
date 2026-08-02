<?php

declare(strict_types=1);

namespace Futape\TidalArtistsSync\Oauth2;

class TidalProviderFactory
{
    public function createProvider(): TidalProvider
    {
        return new TidalProvider(
            [
                'clientId' => getenv('APP_CLIENT_ID'),
                'clientSecret' => getenv('APP_CLIENT_SECRET'),
                'redirectUri' => getenv('APP_REDIRECT_URI'),
            ]
        );
    }
}
