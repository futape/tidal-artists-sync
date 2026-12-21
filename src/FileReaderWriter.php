<?php

declare(strict_types=1);

namespace Futape\TidalArtistsSync;

class FileReaderWriter
{
    public function readFile(string $path): string|false
    {
        return file_get_contents($path);
    }

    public function writeFile(string $path, string $contents): bool
    {
        return file_put_contents($path, $contents) !== false;
    }
}
