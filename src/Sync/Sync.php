<?php

declare(strict_types=1);

namespace Futape\TidalArtistsSync\Sync;

use DateTimeImmutable;
use Futape\TidalArtistsSync\FileReaderWriter;
use Futape\TidalArtistsSync\StreamLogger;
use Futape\TidalArtistsSync\TidalClient;
use JsonException;

class Sync
{
    private const PLAYLIST_COMMENT = 'Created by TidalArtistsSync';
    private const PLAYLIST_NAME_FORMAT = "\u{1F464} %s";

    readonly private string $language;
    readonly private string $country;

    public function __construct(
        readonly private TidalClient $tidalClient,
        readonly private StreamLogger $logger,
        readonly private SyncContext $syncContext,
        readonly private string $locale,
        readonly private FileReaderWriter $fileReaderWriter,
        readonly private ?string $dumpPath = null,
    ) {
        [$this->language, $this->country] = explode('-', $locale);
    }

    public function startSync(): void
    {
        $this->logger->info('Start syncing artist playlists');

        $this->hydrateUserTracksCollectionMeta();

        if ($this->dumpPath !== null && ($lastSync = $this->readDump($this->dumpPath)) !== null) {
            if (!$this->checkTracksCollectionChanged($lastSync)) {
                $this->logger->info('User\'s track collection did not change since last sync. Stopping');

                return;
            }
        }

        $this->hydrateUserPlaylists();

        foreach ($this->syncContext->getPlaylists() as $playlist) {
            $this->initializeTracksRemovalQueue($playlist);
        }

        $this->forEachUserTrack(
            function (array $detailedTrack, array $artistNames): void {
                $this->handleUserTrack($detailedTrack, $artistNames);
            }
        );

        if ($this->dumpPath !== null) {
            $this->writeDump($this->dumpPath);
        }

        $this->logger->info('Adding tracks to artist playlists');
        foreach ($this->syncContext->getPlaylists() as $playlist) {
            $this->handleTracksQueuedForAddition($playlist);
        }
        $this->logger->info('Finished adding tracks to artist playlists');

        $this->logger->info('Removing orphaned tracks from artist playlists');
        foreach ($this->syncContext->getPlaylists() as $playlist) {
            $this->handleTracksQueuedForRemoval($playlist);
        }
        $this->logger->info('Finished removing orphaned tracks from artist playlists');

        $this->logger->info('Finished syncing artist playlists');
    }

    private function getPlaylistName(string $artistName): string
    {
        $sanitizedArtistName = transliterator_transliterate("{$this->language}-ASCII; Latin-ASCII", $artistName);
        if ($sanitizedArtistName === false) {
            $sanitizedArtistName = $artistName;
        }

        return sprintf(self::PLAYLIST_NAME_FORMAT, $sanitizedArtistName);
    }

    private function readDump(string $path): ?SyncContext
    {
        if (($json = $this->fileReaderWriter->readFile($path)) === false) {
            return null;
        }

        try {
            $context = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return null;
        }

        return SyncContext::fromArray($context);
    }

    private function writeDump(string $path): void
    {
        $this->fileReaderWriter->writeFile(
            $path,
            json_encode($this->syncContext, JSON_THROW_ON_ERROR|JSON_PRETTY_PRINT),
        );
    }

    private function hydrateUserTracksCollectionMeta(): void
    {
        $tracksCollectionRequest = $this->tidalClient->getUserCollectionTracksRequest(
            [
                'locale' => $this->locale,
            ]
        );
        $tracksCollection = $this->tidalClient->getParsedResponse($tracksCollectionRequest);

        $this->syncContext->setLastModified(
            new DateTimeImmutable($tracksCollection['data']['attributes']['lastModifiedAt'])
        );
    }

    private function checkTracksCollectionChanged(SyncContext $lastSync): bool
    {
        return $this->syncContext->getLastModified() != $lastSync->getLastModified();
    }

    private function hydrateUserPlaylists(): void
    {
        $artistPlaylists = [];
        $playlistsRequest = $this->tidalClient->getPlaylistsRequest(
            [
                'filter' => [
                    'owners.id' => 'me'
                ],
                'includeLinkage' => ['items'],
                'countryCode' => $this->country,
            ]
        );

        for ($playlistsRequestIterator = 1; $playlistsRequest !== null; $playlistsRequestIterator++) {
            $this->logger->info("Fetching existing artist playlists ({$playlistsRequestIterator})");

            $playlists = $this->tidalClient->getParsedResponse($playlistsRequest);
            $playlistsRequest = isset($playlists['links']['next'])
                ? $this->tidalClient->getPlaylistsRequest(endpoint: $playlists['links']['next'])
                : null;

            foreach ($playlists['data'] as $playlist) {
                $playlistName = $playlist['attributes']['name'];

                if (($playlist['attributes']['description'] ?? null) !== self::PLAYLIST_COMMENT) {
                    $this->logger->debug("Found non-artist playlist '{$playlistName}'. Skipping");

                    continue;
                }

                $playlistTrackCount = $playlist['attributes']['numberOfItems'] ?? 0;

                $this->logger->debug("Found artist playlist '{$playlistName}' with {$playlistTrackCount} tracks");

                $artistPlaylist = new ArtistPlaylist(
                    $playlistName,
                    $playlist['id'],
                    $playlistTrackCount,
                );
                $this->hydratePlaylistTracks($artistPlaylist, $playlist['relationships']['items']);

                $artistPlaylists[] = $artistPlaylist;
            }
        }

        $this->logger->info(sprintf('Found %d artist playlists', count($artistPlaylists)));

        foreach ($artistPlaylists as $playlist) {
            $this->syncContext->addPlaylist($playlist);
        }
    }

    private function hydratePlaylistTracks(ArtistPlaylist $playlist, ?array $initialPlaylistTracks = null): void
    {
        $tracks = $initialPlaylistTracks;
        $tracksRequest = $tracks === null
            ? $this->tidalClient->getPlaylistTracksRequest($playlist->id)
            : null;
        $tracksRequestIterator = 1;

        do {
            if ($tracksRequest !== null) {
                $this->logger->debug(
                    "Fetching tracks for artist playlist '{$playlist->name}' ({$tracksRequestIterator})"
                );

                $tracks = $this->tidalClient->getParsedResponse($tracksRequest);
                $tracksRequestIterator++;
            }

            $tracksRequest = isset($tracks['links']['next'])
                ? $this->tidalClient->getPlaylistTracksRequest($playlist->id, endpoint: $tracks['links']['next'])
                : null;

            foreach ($tracks['data'] as $track) {
                // todo: check for type=tracks
                $this->logger->debug("Found playlist track #{$track['id']} for artist playlist '{$playlist->name}'");

                $playlist->addTrack($track['id'], $track['meta']['itemId']);
            }
        } while ($tracksRequest !== null);
    }

    private function initializeTracksRemovalQueue(ArtistPlaylist $playlist): void
    {
        foreach ($playlist->getTracks() as $track) {
            $playlist->queueTrackForRemoval($track['id']);
        }
    }

    private function forEachUserTrack(callable $callback): void
    {
        $tracksRequest = $this->tidalClient->getUserCollectionTracksItemsRequest(
            [
                'sort' => ['-addedAt'],
                'locale' => $this->locale,
            ]
        );

        for ($tracksRequestIterator = 1; $tracksRequest !== null; $tracksRequestIterator++) {
            // todo: check for type=tracks
            $this->logger->info("Fetching favorite tracks ({$tracksRequestIterator})");

            $tracks = $this->tidalClient->getParsedResponse($tracksRequest);
            $tracksRequest = isset($tracks['links']['next'])
                ? $this->tidalClient->getUserCollectionTracksItemsRequest(endpoint: $tracks['links']['next'])
                : null;

            $trackIds = array_map(fn($track) => $track['id'], $tracks['data']);
            [$detailedTracks, $artistNames] = $this->getDetailedTracks($trackIds);

            foreach ($detailedTracks as $detailedTrack) {
                $callback($detailedTrack, $artistNames);
            }
        }
    }

    private function getDetailedTracks(array $trackIds): array
    {
        $detailedTracks = [];
        // artist names indexed by artist IDs
        $artistNames = [];
        $tracksRequest = $this->tidalClient->getTracksRequest(
            [
                'include' => ['artists'],
                'filter' => [
                    'id' => $trackIds,
                ],
                'countryCode' => $this->country,
            ]
        );

        for ($tracksRequestIterator = 1; $tracksRequest !== null; $tracksRequestIterator++) {
            $this->logger->debug("Fetching tracks details ({$tracksRequestIterator})");

            $tracks = $this->tidalClient->getParsedResponse($tracksRequest);
            $tracksRequest = isset($tracks['links']['next'])
                ? $this->tidalClient->getTracksRequest(endpoint: $tracks['links']['next'])
                : null;

            foreach ($tracks['included'] as $artist) {
                // todo: check for type=artists
                $artistNames[$artist['id']] = $artist['attributes']['name'];
            }

            array_push($detailedTracks, ...$tracks['data']);
        }

        return [
            $this->alignTrackDetailsWithTrackIds($detailedTracks, $trackIds),
            $artistNames,
        ];
    }

    private function handleUserTrack(array $track, array $artistNames): void
    {
        $trackName = $track['attributes']['title'];

        $this->logger->info("Processing track '{$trackName}'");

        $trackArtists = $track['relationships']['artists']['data'];

        if (isset($track['relationships']['artists']['links']['next'])) {
            $this->logger->warning(sprintf(
                'Track appears to have more than %d artists. Only %1$d artists will be processed',
                count($trackArtists),
            ));
        }

        foreach ($trackArtists as $artist) {
            if (!isset($artistNames[$artist['id']])) {
                $this->logger->error("Unknown artist #{$artist['id']}. Skipping");
            }

            $artistName = $artistNames[$artist['id']];
            $playlistName = $this->getPlaylistName($artistName);

            $this->logger->info("Processing track artist '{$artistName}'");

            if ($this->syncContext->getPlaylist($playlistName) === null) {
                $this->logger->info("Creating new artist playlist '{$playlistName}'");

                $createdArtistPlaylist = $this->tidalClient->getParsedResponse(
                    $this->tidalClient->createPlaylistRequest(
                        $playlistName,
                        self::PLAYLIST_COMMENT,
                        'UNLISTED',
                        [
                            'countryCode' => $this->country,
                        ]
                    )
                );

                $this->syncContext->addPlaylist(
                    new ArtistPlaylist(
                        $playlistName,
                        $createdArtistPlaylist['data']['id'],
                    )
                );
            }

            $this->logger->info("Queue track '{$trackName}' for artist playlist '{$playlistName}'");

            $this->syncContext->getPlaylist($playlistName)->queueTrackForAddition($track['id']);
        }
    }

    private function alignTrackDetailsWithTrackIds(array $detailedTracks, array $trackIds): array
    {
        // index track IDs array and track details array by track ID
        $indexedTrackIds = array_flip($trackIds);
        $indexedDetailedTracks = array_combine(
            array_map(fn($track) => $track['id'], $detailedTracks),
            array_values($detailedTracks),
        );

        // check if both array contain the same tracks
        if (count($missingDetailedTracks = array_diff_key($indexedTrackIds, $indexedDetailedTracks)) > 0) {
            $this->logger->warning(
                sprintf(
                    'Details are missing for %d tracks: %s. Those tracks will be skipped',
                    count($missingDetailedTracks),
                    implode(', ', $missingDetailedTracks)
                )
            );
        }

        // bring track details in same order as given track IDs
        return array_values(
            array_replace(
                array_intersect_key($indexedTrackIds, $indexedDetailedTracks),
                $indexedDetailedTracks,
            )
        );
    }

    private function handleTracksQueuedForAddition(ArtistPlaylist $playlist): void
    {
        if (count($playlist->getTracksAdditionQueue()) === 0) {
            $this->logger->info("No tracks to add to artist playlist '{$playlist->name}'. Skipping");

            return;
        }

        $this->logger->info("Adding tracks to artist playlist '{$playlist->name}'");

        $addTracks = [];

        foreach ($playlist->getTracksAdditionQueue() as $trackId) {
            $playlist->unqueueTrackFromRemoval($trackId);

            if ($playlist->getTrack($trackId) !== null) {
                $this->logger->info(
                    "Track #{$trackId} already contained in artist playlist '{$playlist->name}'. Skipping"
                );

                continue;
            }

            $this->logger->info("Queueing track #{$trackId} to be added to artist playlist '{$playlist->name}'");

            $addTracks[] = $trackId;
        }

        if (count($addTracks) === 0) {
            $this->logger->info("No tracks left to be added to artist playlist '{$playlist->name}'. Skipping");

            return;
        }

        foreach (array_chunk($addTracks, 50) as $addTracksIterator => $trackIds) {
            $this->logger->info(
                sprintf(
                    'Adding %d queued tracks to artist playlist \'%s\' (%d)',
                    count($trackIds),
                    $playlist->name,
                    $addTracksIterator + 1,
                )
            );

            $this->tidalClient->getParsedResponse(
                $this->tidalClient->addItemsToPlaylistRequest(
                    $playlist->id,
                    $trackIds,
                    [
                        'countryCode' => $this->country,
                    ]
                )
            );
        }

        foreach ($addTracks as $trackId) {
            // todo: do we get the item ID back from the addItemsToPlaylistRequest request? - yes, as data[].meta.itemId
            $playlist->addTrack($trackId, null);
            $playlist->totalTracksCount++;
        }
    }

    private function handleTracksQueuedForRemoval(ArtistPlaylist $playlist): void
    {
        if (count($playlist->getTracksRemovalQueue()) === $playlist->totalTracksCount) {
            $this->logger->info("Removing orphaned artist playlist '{$playlist->name}'");

            $this->tidalClient->getParsedResponse($this->tidalClient->deletePlaylistRequest($playlist->id));

            return;
        }

        if (count($playlist->getTracksRemovalQueue()) === 0) {
            $this->logger->info("No tracks to remove from artist playlist '{$playlist->name}'. Skipping");

            return;
        }

        $removeTracks = [];

        foreach ($playlist->getTracksRemovalQueue() as $trackId) {
            $playlist->unqueueTrackFromAddition($trackId);

            $itemIds = $playlist->getTrack($trackId)['itemIds'] ?? [];

            if (count($itemIds) === 0) {
                $this->logger->error("Unknown item ID for track #{$trackId} in artist playlist '{$playlist->name}'. Skipping");

                continue;
            }

            $this->logger->info("Queueing track #{$trackId} to be removed from artist playlist '{$playlist->name}'");

            array_push(
                $removeTracks,
                ...array_map(
                    // schema as expected by removeItemsFromPlaylistRequest payload
                    fn($itemId) => [
                        'id' => $trackId,
                        'itemId' => $itemId,
                    ],
                    $itemIds
                )
            );
        }

        if (count($removeTracks) === 0) {
            $this->logger->info("No tracks left to be removed from artist playlist '{$playlist->name}'. Skipping");

            return;
        }

        foreach (array_chunk($removeTracks, 50) as $removeTracksIterator => $tracks) {
            $this->logger->info(
                sprintf(
                    'Removing %d orphaned tracks from artist playlist \'%s\' (%d)',
                    count($tracks),
                    $playlist->name,
                    $removeTracksIterator
                )
            );

            $this->tidalClient->getParsedResponse(
                $this->tidalClient->removeItemsFromPlaylistRequest(
                    $playlist->id,
                    $tracks,
                )
            );
        }

        foreach ($removeTracks as $track) {
            $playlist->removeTrack($track['id']);
            $playlist->totalTracksCount--;
        }
    }
}
