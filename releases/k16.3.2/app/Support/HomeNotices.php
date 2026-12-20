<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

final class HomeNotices
{
    private const FILE = 'home-notices.json';

    public static function all(): array
    {
        $disk = Storage::disk('local');
        if (! $disk->exists(self::FILE)) {
            return array_values(config('home_notices', []));
        }

        return json_decode($disk->get(self::FILE), true, flags: JSON_THROW_ON_ERROR);
    }

    public static function version(array $items): string
    {
        return hash('sha256', serialize($items));
    }

    public static function save(string $version, int $index, ?array $notice): bool
    {
        return Cache::lock('home-notices-write', 10)->block(3, function () use ($version, $index, $notice) {
            $items = self::all();
            if ($version !== self::version($items)) {
                return false;
            }
            if ($index === -1 && $notice !== null) {
                array_unshift($items, $notice);
            } elseif (! isset($items[$index])) {
                return false;
            } elseif ($notice === null) {
                unset($items[$index]);
            } else {
                $items[$index] = $notice;
            }

            $disk = Storage::disk('local');
            $json = json_encode(array_values($items), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            $tmp = self::FILE.'.tmp';
            if (! $disk->put($tmp, $json) || ! $disk->move($tmp, self::FILE)) {
                throw new \RuntimeException('お知らせを保存できませんでした。');
            }

            return true;
        });
    }
}
