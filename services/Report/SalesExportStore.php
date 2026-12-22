<?php

namespace App\User\Services\Report;

/**
 * The days already read for a sales export, between the requests of the page. Private files of the server, kept for an
 * hour at most. The key ties them to a session, a shop and a period.
 */
class SalesExportStore
{
    private const LIFETIME = 3600;

    private string $directory;

    public function __construct(?string $directory = null)
    {
        $this->directory = $directory ?? sys_get_temp_dir() . '/tfb-panel-sales-export';
    }

    /** @throws \RuntimeException when the day cannot be kept */
    public function put(string $key, string $day, array $data): void
    {
        if (!is_dir($this->directory) && !@mkdir($this->directory, 0700, true) && !is_dir($this->directory)) {
            throw new \RuntimeException('Sales export: no temporary directory', 500);
        }
        $this->purge();
        $file = $this->file($key, $day);
        // tempnam() creates the file readable by its owner only.
        $temporary = @tempnam($this->directory, 'new');
        $bytes = gzcompress(json_encode($data, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE));
        if ($temporary === false || @file_put_contents($temporary, $bytes) !== strlen($bytes) || !@rename($temporary, $file)) {
            if ($temporary !== false) @unlink($temporary);
            throw new \RuntimeException('Sales export: day not kept', 500);
        }
    }

    /** Null when the day was not read, or too long ago. */
    public function get(string $key, string $day): ?array
    {
        $this->purge();
        $file = $this->file($key, $day);
        $bytes = is_file($file) ? @file_get_contents($file) : false;
        $data = $bytes === false ? null : json_decode((string)@gzuncompress($bytes), true);
        return is_array($data) ? $data : null;
    }

    private function purge(): void
    {
        foreach (glob($this->directory . '/*') ?: [] as $file) {
            if (is_file($file) && (int)@filemtime($file) < time() - self::LIFETIME) @unlink($file);
        }
    }

    private function file(string $key, string $day): string
    {
        return $this->directory . '/' . hash('sha256', $key) . '-' . $day;
    }
}
