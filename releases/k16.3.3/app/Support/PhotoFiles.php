<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

class PhotoFiles
{
    public const DIRECTORY = 'photos';

    public static function validUpload(\Illuminate\Http\UploadedFile $file): bool
    {
        $info = @getimagesize($file->getPathname());
        if (! $info || max($info[0], $info[1]) > 8192 || $info[0] * $info[1] > 16_000_000) {
            return false;
        }

        $extensions = match ($info[2]) {
            IMAGETYPE_JPEG => ['jpg', 'jpeg'],
            IMAGETYPE_PNG => ['png'],
            IMAGETYPE_BMP => ['bmp'],
            default => [],
        };

        return in_array(strtolower($file->getClientOriginalExtension()), $extensions, true);
    }

    public static function basename(?string $name): string
    {
        $base = basename(str_replace('\\', '/', (string) $name));
        if (in_array($base, ['', '.', '..'], true) || ! preg_match('/^[A-Za-z0-9._-]+$/', $base)) {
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

    private static function move(string $relative, string $fromDisk, string $toDisk): void
    {
        $from = Storage::disk($fromDisk);
        if (! $from->exists($relative)) {
            return;
        }

        $to = Storage::disk($toDisk);
        $to->makeDirectory(self::DIRECTORY);
        $contents = $from->get($relative);
        if ($contents === null || ! $to->put($relative, $contents) || ! $from->delete($relative)) {
            throw new \RuntimeException('写真の公開状態を変更できませんでした。');
        }
    }
}
