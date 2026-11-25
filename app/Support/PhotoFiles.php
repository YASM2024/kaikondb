<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

class PhotoFiles
{
    public const DIRECTORY = 'photos';

    public static function basename(?string $name): string
    {
        $base = basename(str_replace('\\', '/', (string) $name));
        if ($base === '' || ! preg_match('/^[A-Za-z0-9._-]+$/', $base)) {
            return '';
        }

        return $base;
    }

    public static function relative(string $filename): string
    {
        $base = self::basename($filename);

        return $base === '' ? '' : self::DIRECTORY.'/'.$base;
    }

    public static function publicUrl(string $filename): string
    {
        return url('/storage/'.self::relative($filename));
    }

    public static function gatedUrl(string $filename): string
    {
        return route('photos.media', ['filename' => self::basename($filename)]);
    }

    /**
     * 承認済みは公開ディスク、未承認は非公開ディスクへ寄せる。
     */
    public static function syncBasename(string $filename, bool $approved): void
    {
        $relative = self::relative($filename);
        if ($relative === '') {
            return;
        }

        if ($approved) {
            self::move($relative, 'local', 'public');

            return;
        }

        self::move($relative, 'public', 'local');
    }

    public static function deleteBasename(string $filename): void
    {
        $relative = self::relative($filename);
        if ($relative === '') {
            return;
        }

        Storage::disk('public')->delete($relative);
        Storage::disk('local')->delete($relative);
    }

    public static function privateDirectory(): string
    {
        Storage::disk('local')->makeDirectory(self::DIRECTORY);

        return Storage::disk('local')->path(self::DIRECTORY);
    }

    private static function move(string $relative, string $fromDisk, string $toDisk): void
    {
        $from = Storage::disk($fromDisk);
        if (! $from->exists($relative)) {
            return;
        }

        $to = Storage::disk($toDisk);
        $to->makeDirectory(self::DIRECTORY);
        if ($to->exists($relative)) {
            $to->delete($relative);
        }

        $to->put($relative, $from->get($relative));
        $from->delete($relative);
    }
}
