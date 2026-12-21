<?php

declare(strict_types=1);

use Futape\TidalArtistsSync\FileReaderWriter;
use Futape\TidalArtistsSync\StreamLogger;
use Futape\TidalArtistsSync\Oauth2\AccessTokenStore;
use Futape\TidalArtistsSync\Oauth2\TidalProviderFactory;
use Futape\TidalArtistsSync\Sync\Sync;
use Futape\TidalArtistsSync\Sync\SyncContext;
use Futape\TidalArtistsSync\TidalClient;

require_once __DIR__ . "/../vendor/autoload.php";

$logger = new StreamLogger(STDOUT, STDERR);
$provider = (new TidalProviderFactory())->createProvider();
$fileReaderWriter = new FileReaderWriter();
$sync = new Sync(
    new TidalClient($provider, new AccessTokenStore($provider, $logger, $fileReaderWriter), $logger),
    $logger,
    new SyncContext(new DateTimeImmutable()),
    getenv('APP_LOCALE'),
    $fileReaderWriter,
    __DIR__ . '/../var/sync.json',
);

$sync->startSync();
