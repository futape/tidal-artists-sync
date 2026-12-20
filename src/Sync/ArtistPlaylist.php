<?php

declare(strict_types=1);

namespace Futape\TidalArtistsSync\Sync;

use JsonSerializable;

class ArtistPlaylist implements JsonSerializable
{
    /** @var array<string|int, array{id: string, itemIds: array<string>}> */
    private array $tracks = [];

    /** @var array<string|int, string> */
    private array $tracksAdditionQueue = [];

    /** @var array<string|int, string> */
    private array $tracksRemovalQueue = [];

    public function __construct(
        readonly public string $name,
        readonly public string $id,
        public int $totalTracksCount = 0,
    ) {
    }

    public static function fromArray(array $data): self
    {
        $playlist = new self(
            $data['name'],
            $data['id'],
            $data['totalTracksCount'],
        );

        foreach ($data['tracks'] as $track) {
            $playlist->addTrack($track['id'], null);

            foreach ($track['itemIds'] as $itemId) {
                $playlist->addTrack($track['id'], $itemId);
            }
        }

        foreach ($data['tracksAdditionQueue'] as $trackId) {
            $playlist->queueTrackForAddition($trackId);
        }

        foreach ($data['tracksRemovalQueue'] as $trackId) {
            $playlist->queueTrackForRemoval($trackId);
        }

        return $playlist;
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
        return array_values($this->tracks);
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
        return array_values($this->tracksAdditionQueue);
    }

    public function queueTrackForAddition(string $trackId): void
    {
        $this->tracksAdditionQueue[$trackId] = $trackId;
    }

    public function unqueueTrackFromAddition(string $trackId): void
    {
        unset($this->tracksAdditionQueue[$trackId]);
    }

    public function getTracksRemovalQueue(): array
    {
        return array_values($this->tracksRemovalQueue);
    }

    public function queueTrackForRemoval(string $trackId): void
    {
        $this->tracksRemovalQueue[$trackId] = $trackId;
    }

    public function unqueueTrackFromRemoval(string $trackId): void
    {
        unset($this->tracksRemovalQueue[$trackId]);
    }
}
