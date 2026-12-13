<?php

declare(strict_types=1);

namespace Futape\TidalArtistsSync\Sync;

use DateTimeInterface;
use JsonSerializable;

class SyncContext implements JsonSerializable
{
    /** @var array<string, ArtistPlaylist> */
    private array $playlists = [];

    public function __construct(
        readonly private DateTimeInterface $datetime,
    ) {
    }

    public function jsonSerialize(): array
    {
        return [
            'datetime' => $this->datetime->format(DateTimeInterface::ISO8601_EXPANDED),
            'playlists' => $this->playlists,
            // todo: fetch GET userCollectionTracks/me and compare data.attributes.lastModifiedAt value with value that was stored from the last run. if it matches, nothing to do
            //'userCollectionTracksLastModifiedAt' => '',
        ];
    }

    /**
     * @return array<ArtistPlaylist>
     */
    public function getPlaylists(): array
    {
        return array_values($this->playlists);
    }

    public function getPlaylist(string $name): ?ArtistPlaylist
    {
        return $this->playlists[$name] ?? null;
    }

    public function addPlaylist(ArtistPlaylist $playlist): void
    {
        $this->playlists[$playlist->name] = $playlist;
    }
}
