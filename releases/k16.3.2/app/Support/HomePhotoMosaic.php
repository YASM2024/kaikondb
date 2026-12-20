<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use App\Models\Photo;

class HomePhotoMosaic
{
    public const BACKGROUND_USER_ID = 1;

    public const TILE_WIDTH = 200;

    public const TILE_HEIGHT = 140;

    public const DESKTOP_COLUMNS = 10;

    public const DESKTOP_ROWS = 4;

    public const MOBILE_COLUMNS = 2;

    public const MOBILE_ROWS = 4;

    public const DESKTOP_FILENAME = 'home-mosaic.jpg';

    public const MOBILE_FILENAME = 'home-mosaic-sm.jpg';

    public function build(): void
    {
        $photos = $this->backgroundPhotos();
        $this->write(
            self::DESKTOP_FILENAME,
            $photos,
            self::DESKTOP_COLUMNS,
            self::DESKTOP_ROWS
        );
        $this->write(
            self::MOBILE_FILENAME,
            array_slice($photos, 0, self::MOBILE_COLUMNS * self::MOBILE_ROWS),
            self::MOBILE_COLUMNS,
            self::MOBILE_ROWS
        );
    }

    /**
     * 背景に出ている写真の承認・取消・削除なら true。
     */
    public static function usesBackground(Photo $photo, bool $wasApproved): bool
    {
        return (int) $photo->user_id === self::BACKGROUND_USER_ID
            && ($wasApproved || $photo->approved_at !== null);
    }

    /**
     * @return array{mobile: ?string, desktop: ?string}
     */
    public function publicUrls(): array
    {
        return [
            'mobile' => $this->versionedUrl(self::MOBILE_FILENAME),
            'desktop' => $this->versionedUrl(self::DESKTOP_FILENAME),
        ];
    }

    /**
     * @return list<Photo>
     */
    private function backgroundPhotos(): array
    {
        return Photo::query()
            ->where('user_id', self::BACKGROUND_USER_ID)
            ->whereNotNull('approved_at')
            ->orderByDesc('id')
            ->limit(self::DESKTOP_COLUMNS * self::DESKTOP_ROWS)
            ->get(['id', 'thumbnail_url'])
            ->all();
    }

    /**
     * @param list<Photo> $photos
     */
    private function write(string $filename, array $photos, int $columns, int $rows): void
    {
        $disk = Storage::disk('public');
        $relative = 'photos/'.$filename;

        if ($photos === []) {
            $disk->delete($relative);

            return;
        }

        $disk->makeDirectory('photos');

        $width = $columns * self::TILE_WIDTH;
        $height = $rows * self::TILE_HEIGHT;
        $manager = new ImageManager(Driver::class);
        $canvas = $manager->createImage($width, $height)->fill('#ffffff');
        $placed = 0;

        foreach ($photos as $index => $photo) {
            if ($index >= $columns * $rows) {
                break;
            }

            $thumbName = basename((string) $photo->thumbnail_url);
            if ($thumbName === '') {
                continue;
            }

            $thumbRelative = 'photos/'.$thumbName;
            if (!$disk->exists($thumbRelative)) {
                continue;
            }

            $column = intdiv($index, $rows);
            $rowFromBottom = $index % $rows;
            $x = $column * self::TILE_WIDTH;
            $y = ($rows - 1 - $rowFromBottom) * self::TILE_HEIGHT;

            $thumb = $manager->decodePath($disk->path($thumbRelative));
            $thumb->scaleDown(width: self::TILE_WIDTH, height: self::TILE_HEIGHT);
            $canvas->insert($thumb, $x, $y);
            $placed++;
        }

        if ($placed === 0) {
            $disk->delete($relative);

            return;
        }

        $canvas->encodeUsingFileExtension('jpg', quality: 80)->save($disk->path($relative));
    }

    private function versionedUrl(string $filename): ?string
    {
        $disk = Storage::disk('public');
        $relative = 'photos/'.$filename;
        if (!$disk->exists($relative)) {
            return null;
        }

        return url('/storage/'.$relative).'?v='.$disk->lastModified($relative);
    }
}
