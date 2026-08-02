<?php

declare(strict_types=1);

namespace Futape\TidalArtistsSync;

class StreamLogger
{
    public function __construct(
        readonly mixed $outputStream,
        readonly mixed $errorStream,
    ) {
    }

    public function error(string $message): void
    {
        $this->log('error', $message, $this->errorStream);
    }

    public function info(string $message): void
    {
        $this->log('info', $message);
    }

    public function warning(string $message): void
    {
        $this->log('warning', $message, $this->errorStream);
    }

    public function debug(string $message): void
    {
        $this->log('debug', $message, $this->errorStream);
    }

    /**
     * @param resource $stream
     */
    private function log(string $level, string $message, mixed $stream = null): void
    {
        fwrite(
            $stream ?? $this->outputStream,
            sprintf(
                '[%s] %s: %s%s',
                date(DATE_ATOM),
                mb_strtoupper(mb_substr($level, 0, 1)),
                $message,
                PHP_EOL,
            ),
        );
    }
}
