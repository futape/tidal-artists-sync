<?php

declare(strict_types=1);

namespace Futape\TidalArtistsSync\Sync;

use JsonSerializable;

class ArtistPlaylist implements JsonSerializable
{
    /** @var array<string, array{id: string, itemIds: array<string>}> */
    private array $tracks = [];

    /** @var array<string, true> */
    private array $tracksAdditionQueue = [];

    /** @var array<string, true> */
    private array $tracksRemovalQueue = [];

    public function __construct(
        readonly public string $name,
        readonly public string $id,
        public int $totalTracksCount = 0,
    ) {
    }

    public function jsonSerialize(): array
    {
        return [
            'name' => $this->name,
            'id' => $this->id,
            'totalTracksCount' => $this->totalTracksCount,
            'tracks' => $this->getTracks(),
            'tracksAdditionQueue' => $this->getTracksAdditionQueue(),
            'tracksRemovalQueue' => $this->getTracksRemovalQueue(),
        ];
    }

    public function getTracks(): array
    {
        return array_keys($this->tracks);
    }

    public function getTrack(string $trackId): ?array
    {
        return $this->tracks[$trackId] ?? null;
    }

    public function addTrack(string $trackId, ?string $itemId): void
    {
        $this->tracks[$trackId] ??= [
            'id' => $trackId,
            'itemIds' => [],
        ];

        if ($itemId !== null) {
            $this->tracks[$trackId]['itemIds'][] = $itemId;
        }
    }

    public function removeTrack(string $trackId): void
    {
        unset($this->tracks[$trackId]);
    }

    public function getTracksAdditionQueue(): array
    {
        return array_keys($this->tracksAdditionQueue);
    }

    public function queueTrackForAddition(string $trackId): void
    {
        $this->tracksAdditionQueue[$trackId] = true;
    }

    public function unqueueTrackFromAddition(string $trackId): void
    {
        unset($this->tracksAdditionQueue[$trackId]);
    }

    public function getTracksRemovalQueue(): array
    {
        return array_keys($this->tracksRemovalQueue);
    }

    public function queueTrackForRemoval(string $trackId): void
    {
        $this->tracksRemovalQueue[$trackId] = true;
    }

    public function unqueueTrackFromRemoval(string $trackId): void
    {
        unset($this->tracksRemovalQueue[$trackId]);
    }
}
