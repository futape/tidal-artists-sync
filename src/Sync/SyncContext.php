<?php

declare(strict_types=1);

namespace Futape\TidalArtistsSync\Sync;

use DateTimeImmutable;
use DateTimeInterface;
use JsonSerializable;

class SyncContext implements JsonSerializable
{
    /** @var array<string, ArtistPlaylist> */
    private array $playlists = [];
    private ?DateTimeInterface $lastModified = null;

    public function __construct(
        readonly public DateTimeInterface $datetime,
    ) {
    }

    public static function fromArray(array $data): self
    {
        $context = new self(new DateTimeImmutable($data['datetime']));
        $context->setLastModified(new DateTimeImmutable($data['lastModified']));

        foreach ($data['playlists'] as $playlist) {
            $context->addPlaylist(ArtistPlaylist::fromArray($playlist));
        }

        return $context;
    }

    public function jsonSerialize(): array
    {
        return [
            'datetime' => $this->datetime->format(DateTimeInterface::ATOM),
            'lastModified' => $this->getLastModified()?->format(DateTimeInterface::ATOM),
            'playlists' => $this->getPlaylists(),
        ];
    }

    public function setLastModified(?DateTimeInterface $lastModified): void
    {
        $this->lastModified = $lastModified !== null
            ? new DateTimeImmutable($lastModified->format(DateTimeInterface::ATOM))
            : null;
    }

    public function getLastModified(): ?DateTimeInterface
    {
        return $this->lastModified;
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
