<?php

namespace App\Support;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Vite;
use RuntimeException;
use Throwable;

final class Distribution
{
    private AssetStore $store;
    private string $prefix;
    private string $history;
    private ?array $active = null;

    public function __construct(?string $public = null, ?string $private = null)
    {
        $release = basename(base_path());
        $this->prefix = 'build/'.$release;
        $meta = ($private ?? storage_path('app/private')).'/distribution/'.$release;
        $this->store = new AssetStore($release, ($public ?? public_path()).'/'.$this->prefix, $meta);
        $this->history = $meta.'/last.txt';
    }

    public static function isHot(): bool
    {
        return is_file(base_path('bootstrap/cache/vite.hot'));
    }

    public static function url(string $path): string
    {
        $key = ltrim($path, '/');
        if (self::isHot()) {
            return Vite::asset(str_starts_with($key, 'resources/') ? $key : 'resources/'.$key);
        }
        if (app()->runningUnitTests() && ! config('app.test_distribution')) {
            return url($key);
        }

        $instance = app(self::class);
        $build = $instance->active ??= $instance->store->resolve();
        if (! isset($build['entries'][$key])) {
            throw new RuntimeException($build['error'] ?? '配布一覧に対象ファイルがありません。');
        }

        return url($instance->prefix.'/'.$build['folder'].$build['entries'][$key]);
    }

    public function status(): array
    {
        $build = $this->store->resolve();
        unset($build['raw']);
        $this->active = $build;
        if (self::isHot()) {
            $build['error'] = '開発サーバー使用中です。';
        }
        if (is_file($this->history)) {
            $build['last'] = File::get($this->history);
        }

        return $build;
    }

    public function refresh(string $revision, int $actor): bool
    {
        $ok = false;
        try {
            if (self::isHot()) {
                throw new RuntimeException('開発サーバー使用中です。');
            }
            $this->store->publish(null, $revision);
            $this->active = null;
            $ok = true;
        } catch (Throwable $error) {
            report($error);
        } finally {
            $result = $ok ? '成功' : '失敗（配布状態、権限、空き容量を確認してください）';
            $message = now()->toIso8601String()." 操作者 #{$actor} {$this->prefix} {$result}";
            logger()->info($message, ['revision' => $revision]);
            try {
                File::replace($this->history, $message);
            } catch (Throwable $error) {
                report($error);
            }
        }

        return $ok;
    }
}
