<?php

declare(strict_types=1);

// todo: refactor this

use Futape\TidalArtistsSync\StreamLogger;
use Futape\TidalArtistsSync\Oauth2\AccessTokenStore;
use Futape\TidalArtistsSync\Oauth2\TidalProviderFactory;
use Futape\TidalArtistsSync\TidalClient;

require_once __DIR__ . "/../vendor/autoload.php";

const PLAYLIST_COMMENT = 'Created by TidalArtistsSync';
const PLAYLIST_NAME_FORMAT = "\u{1F464} %s";

$logger = new StreamLogger(STDOUT, STDERR);
$provider = (new TidalProviderFactory())->createProvider();
$accessTokenStore = new AccessTokenStore($provider, $logger);
$client = new TidalClient($provider, $accessTokenStore, $logger);
$locale = getenv('APP_LOCALE');
[, $country] = explode('-', $locale);

$logger->info('Start syncing artist playlists');

$run = [
    'datetime' => date(DATE_ATOM),
    // todo: fetch GET userCollectionTracks/me and compare data.attributes.lastModifiedAt value with value that was stored from the last run. if it matches, nothing to do
    //'userCollectionTracksLastModifiedAt' => '',
];

/**
 * @var $artistPlaylists array<string, array{id: int, totalTracksCount: int, removeTracks: array<string, string>, addTracks: array<string>}>
 */
$artistPlaylists = [];
$run['playlists'] = &$artistPlaylists;

$playlistsRequest = $client->getPlaylistsRequest(
    [
        'filter' => [
            'owners.id' => 'me'
        ],
        'include' => ['items'],
        'countryCode' => $country,
    ]
);

for ($playlistsRequestIterator = 1; $playlistsRequest !== null; $playlistsRequestIterator++) {
    $logger->info("Fetching existing artist playlists ({$playlistsRequestIterator})");

    $playlists = $client->getParsedResponse($playlistsRequest);
    $playlistsRequest = isset($playlists['links']['next'])
        ? $client->getPlaylistsRequest(endpoint: $playlists['links']['next'])
        : null;

    foreach ($playlists['data'] as $playlist) {
        $playlistName = $playlist['attributes']['name'];

        if (($playlist['attributes']['description'] ?? null) !== PLAYLIST_COMMENT) {
            $logger->debug("Found non-artist playlist '{$playlistName}'. Skipping");

            continue;
        }

        $playlistTrackCount = $playlist['attributes']['numberOfItems'] ?? 0;

        $logger->debug("Found artist playlist '{$playlistName}' with {$playlistTrackCount} tracks");

        $artistPlaylists[$playlistName] = [
            'id' => $playlist['id'],
            'totalTracksCount' => $playlistTrackCount,
            'removeTracks' => [],
            'addTracks' => [],
        ];

        $playlistTracks = $playlist['relationships']['items'];
        $playlistTracksRequestIterator = 1;
        $playlistTracksRequest = null;

        do {
            if ($playlistTracksRequest !== null) {
                $logger->debug(
                    "Fetching further tracks for artist playlist '{$playlistName}' ({$playlistTracksRequestIterator})"
                );

                $playlistTracks = $client->getParsedResponse($playlistTracksRequest);
            }

            $playlistTracksRequest = isset($playlistTracks['links']['next'])
                ? $client->getPlaylistTracksRequest($playlist['id'], endpoint: $playlistTracks['links']['next'])
                : null;

            foreach ($playlistTracks['data'] as $playlistTrack) {
                // todo: check for type=tracks
                $logger->debug("Found playlist track #{$playlistTrack['id']} for artist playlist '{$playlistName}'");

                $artistPlaylists[$playlistName]['removeTracks'][$playlistTrack['id']] = $playlistTrack['meta']['itemId'];
            }

            $playlistTracksRequestIterator++;
        } while ($playlistTracksRequest !== null);
    }
}

$logger->info(sprintf('Found %d artist playlists', count($artistPlaylists)));

// todo: remove debug
var_dump($artistPlaylists);

$tracksRequest = $client->getUserCollectionTracksItemsRequest(
    [
        'sort' => ['-addedAt'],
        'locale' => $locale,
    ]
);

for ($tracksRequestIterator = 1; $tracksRequest !== null; $tracksRequestIterator++) {
    // todo: check for type=tracks
    $logger->info("Fetching favorite tracks ({$tracksRequestIterator})");

    $tracks = $client->getParsedResponse($tracksRequest);
    $tracksRequest = isset($tracks['links']['next'])
        ? $client->getUserCollectionTracksItemsRequest(endpoint: $tracks['links']['next'])
        : null;

    $trackIds = array_map(fn($track) => $track['id'], $tracks['data']);
    $detailedTracksRequest = $client->getTracksRequest(
        [
            'include' => ['artists'],
            'filter' => [
                'id' => $trackIds,
            ],
            'countryCode' => $country,
        ]
    );

    for ($detailedTracksRequestIterator = 1; $detailedTracksRequest !== null; $detailedTracksRequestIterator++) {
        $logger->debug("Fetching tracks details ({$detailedTracksRequestIterator})");

        $detailedTracks = $client->getParsedResponse($detailedTracksRequest);
        $detailedTracksRequest = isset($detailedTracks['links']['next'])
            ? $client->getTracksRequest(endpoint: $detailedTracks['links']['next'])
            : null;

        $artistNames = [];
        foreach ($detailedTracks['included'] as $artist) {
            // todo: check for type=artists
            $artistNames[$artist['id']] = $artist['attributes']['name'];
        }

        $indexedTrackIds = array_flip($trackIds);
        $indexedDetailedTracks = array_combine(
            array_map(fn($track) => $track['id'], $detailedTracks['data']),
            array_values($detailedTracks['data']),
        );

        if (count($missingDetailedTracks = array_diff_key($indexedTrackIds, $indexedDetailedTracks)) > 0) {
            $logger->warning(
                sprintf(
                    'Could not look up details for %d tracks: %s. Those track will not be processed',
                    count($missingDetailedTracks),
                    implode(', ', $missingDetailedTracks)
                )
            );
        }

        $sortedDetailedTracks = array_values(
            array_replace(
                array_intersect_key($indexedTrackIds, $indexedDetailedTracks),
                $indexedDetailedTracks,
            )
        );

        foreach ($sortedDetailedTracks as $track) {
            $trackName = $track['attributes']['title'];

            $logger->info("Processing track '{$trackName}'");

            $trackArtists = $track['relationships']['artists']['data'];

            if (isset($track['relationships']['artists']['links']['next'])) {
                $logger->warning(sprintf(
                    'Track appears to have more than %d artists. Only %1$d artists are processed',
                    count($trackArtists),
                ));
            }

            foreach ($trackArtists as $artist) {
                $artistName = $artistNames[$artist['id']];

                $logger->info("Processing track artist '{$artistName}'");

                $playlistName = sprintf(PLAYLIST_NAME_FORMAT, $artistName);

                if (!isset($artistPlaylists[$playlistName])) {
                    $logger->info("Creating new artist playlist '{$playlistName}'");

                    $createdArtistPlaylist = $client->getParsedResponse(
                        $client->createPlaylistRequest(
                            $playlistName,
                            PLAYLIST_COMMENT,
                            'UNLISTED',
                            [
                                'countryCode' => $country,
                            ]
                        )
                    );
                    $artistPlaylists[$playlistName] = [
                        'id' => $createdArtistPlaylist['data']['id'],
                        'totalTracksCount' => 0,
                        'removeTracks' => [],
                        'addTracks' => [],
                    ];
                }

                $logger->info("Registering track '{$trackName}' for artist playlist '{$playlistName}'");

                $artistPlaylists[$playlistName]['addTracks'][] = $track['id'];
            }
        }
    }
}

file_put_contents(
    __DIR__ . '/../var/sync.json',
    json_encode($run, JSON_THROW_ON_ERROR|JSON_PRETTY_PRINT),
);

// todo: remove debug
var_dump($artistPlaylists);

$logger->info('Adding tracks to artist playlists');

foreach ($artistPlaylists as $artistPlaylistName => &$artistPlaylist) {
    if (count($artistPlaylist['addTracks']) === 0) {
        $logger->info("No tracks to add to artist playlist '{$artistPlaylistName}'. Skipping");

        continue;
    }

    $logger->info("Adding tracks to artist playlist '{$artistPlaylistName}'");

    $addTracks = [];

    foreach ($artistPlaylist['addTracks'] as $trackId) {
        if (isset($artistPlaylist['removeTracks'][$trackId])) {
            $logger->info(
                "Track #{$trackId} already contained in artist playlist '{$artistPlaylistName}'. Skipping"
            );

            unset($artistPlaylist['removeTracks'][$trackId]);

            continue;
        }

        $logger->info("Queueing track #{$trackId} to be added to artist playlist '{$artistPlaylistName}'");

        $addTracks[] = $trackId;
    }

    if (count($addTracks) === 0) {
        $logger->info("All tracks already added to artist playlist '{$artistPlaylistName}'. Skipping");

        continue;
    }

    foreach (array_chunk($addTracks, 50) as $addTracksIterator => $trackIds) {
        $logger->info(
            sprintf(
                'Adding %d queued tracks to artist playlist \'%s\' (%d)',
                count($trackIds),
                $artistPlaylistName,
                $addTracksIterator + 1,
            )
        );

        $client->getParsedResponse(
            $client->addItemsToPlaylistRequest(
                $artistPlaylist['id'],
                $trackIds,
                [
                    'countryCode' => $country,
                ]
            )
        );
    }

    $artistPlaylist['totalTracksCount'] += count($addTracks);
}

unset($artistPlaylist);

$logger->info('Finished adding tracks to artist playlists');

$logger->info('Removing orphaned tracks from artist playlists');

// todo: remove debug
var_dump($artistPlaylists);

foreach ($artistPlaylists as $artistPlaylistName => $artistPlaylist) {
    if (count($artistPlaylist['removeTracks']) === $artistPlaylist['totalTracksCount']) {
        $logger->info("Removing orphaned artist playlist '{$artistPlaylistName}'");

        $client->getParsedResponse($client->deletePlaylistRequest($artistPlaylist['id']));

        continue;
    }

    if (count($artistPlaylist['removeTracks']) === 0) {
        $logger->info("No tracks to remove from artist playlist '{$artistPlaylistName}'. Skipping");

        continue;
    }

    foreach (array_chunk($artistPlaylist['removeTracks'], 50, true) as $removeTracksIterator => $removeTracks) {
        $logger->info(
            sprintf(
                'Removing %d orphaned tracks from artist playlist \'%s\' (%d)',
                count($removeTracks),
                $artistPlaylistName,
                $removeTracksIterator
            )
        );

        $client->getParsedResponse(
            $client->removeItemsFromPlaylistRequest(
                $artistPlaylist['id'],
                array_map(
                    fn ($trackId, $itemId) => [
                        'id' => (string) $trackId,
                        'itemId' => $itemId,
                    ],
                    array_keys($removeTracks),
                    array_values($removeTracks),
                )
            )
        );
    }
}

$logger->info('Finished removing orphaned tracks from artist playlists');

$logger->info('Finished syncing artist playlists');
