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
    public ?DateTimeInterface $lastModified = null;

    public function __construct(
        readonly public DateTimeInterface $datetime,
    ) {
    }

    public static function fromArray(array $data): self
    {
        $context = new self(new DateTimeImmutable($data['datetime']));
        $context->lastModified = new DateTimeImmutable($data['lastModified']);

        foreach ($context['playlists'] as $playlist) {
            $context->addPlaylist(ArtistPlaylist::fromArray($playlist));
        }

        return $context;
    }

    public function jsonSerialize(): array
    {
        return [
            'datetime' => $this->datetime->format(DateTimeInterface::ATOM),
            'lastModified' => $this->lastModified->format(DateTimeInterface::ATOM),
            'playlists' => $this->getPlaylists(),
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
