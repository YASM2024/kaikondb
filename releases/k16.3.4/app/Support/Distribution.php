<?php

namespace App\Support;

use Illuminate\Support\Facades\File;
use RuntimeException;
use Throwable;

final class Distribution
{
    private string $root;
    private string $prefix;
    private ?array $active = null;

    public function __construct(?string $public = null, private ?string $private = null)
    {
        $this->prefix = 'build/'.basename(base_path());
        $this->root = ($public ?? public_path()).'/'.$this->prefix;
    }

    public function prepare(?string $publishId = null): string
    {
        $parent = dirname($this->root);
        if (is_file(public_path('hot')) || is_link($parent) || is_link($this->root)) {
            throw new RuntimeException('開発サーバーまたは公開先リンクを確認してください。');
        }
        $source = clone $this;
        $source->root = base_path('public/build');
        $build = $source->checkedBuild();
        $id = $build['id'];
        if ($publishId !== null && $id !== $publishId) {
            throw new RuntimeException('検査後に配布物が変更されました。');
        }
        if (file_exists($this->root)) {
            if ($this->checkedBuild()['id'] !== $id) {
                throw new RuntimeException('同じ版の異なる配布物が存在します。');
            }
            return $id;
        }
        if (! is_writable(is_dir($parent) ? $parent : dirname($parent))) {
            throw new RuntimeException('公開先に書き込めません。');
        }
        if ($publishId === null) {
            return $id;
        }

        File::ensureDirectoryExists($parent);
        $stage = clone $this;
        $stage->root = $parent.'/.stage-'.bin2hex(random_bytes(16));
        if (! mkdir($stage->root)) {
            throw new RuntimeException('展開先を作成できません。');
        }
        try {
            mkdir($stage->root.'/assets');
            foreach (['distribution.json', 'manifest.json', ...array_keys($build['hashes'])] as $file) {
                if (! copy($source->root.'/'.$file, $stage->root.'/'.$file)) {
                    throw new RuntimeException('公開ファイルをコピーできません。');
                }
            }
            if ($stage->checkedBuild()['id'] !== $id || file_exists($this->root)
                || is_link($this->root) || ! rename($stage->root, $this->root)) {
                throw new RuntimeException('公開ファイルを確定できません。');
            }
        } finally {
            if (is_dir($stage->root)) {
                File::deleteDirectory($stage->root);
            }
        }

        return $id;
    }

    private function checkedBuild(): array
    {
        foreach (['', '/assets', '/manifest.json', '/distribution.json'] as $part) {
            if (is_link($this->root.$part)) {
                throw new RuntimeException('配布物にリンクは使用できません。');
            }
        }
        $build = $this->load('distribution.json', true);
        if (isset($build['error'])) {
            throw new RuntimeException($build['error']);
        }
        if ($build['folder'] !== '') {
            $this->verify($build, '', true);
        }

        return $build;
    }

    public static function url(string $path): string
    {
        $key = ltrim($path, '/');
        $instance = app(self::class);
        if (app()->runningUnitTests() && ! config('app.test_distribution')) {
            return url($key);
        }

        $build = $instance->active ??= $instance->resolve();
        if (! isset($build['entries'][$key])) {
            throw new RuntimeException("配布一覧に対象ファイルがありません。対象 {$key}。対象版の同梱物と公開先を確認してください。");
        }

        return url($instance->prefix.'/'.$build['folder'].$build['entries'][$key]);
    }

    private function read(string $path): array
    {
        if (! is_file($path)) {
            throw new RuntimeException('配布一覧がありません。');
        }

        return json_decode(File::get($path), true, 32, JSON_THROW_ON_ERROR);
    }

    private function verify(array $build, string $folder, bool $full): void
    {
        foreach ($build['hashes'] as $file => $hash) {
            if (! preg_match('~^assets/[A-Za-z0-9_.-]+\.(js|css|svg|ico|ttf|woff2?)$~D', $file)) {
                throw new RuntimeException('配布パスが不正です。');
            }
            $path = $this->root.'/'.$folder.$file;
            if (! is_file($path) || is_link($path) || ($full && hash_file('sha256', $path) !== $hash)) {
                throw new RuntimeException('配布ファイルの欠落または内容不一致があります。');
            }
        }
    }

    private function load(string $name, bool $full): array
    {
        $index = $this->read($this->root.'/'.$name);
        if (! isset($index['payload'], $index['id'], $index['built'])
            || hash('sha256', $index['payload']) !== $index['id']) {
            throw new RuntimeException('配布一覧のハッシュが一致しません。');
        }
        $build = json_decode($index['payload'], true, 32, JSON_THROW_ON_ERROR);
        if (empty($build['entries']) || empty($build['hashes'])
            || array_diff($build['entries'], array_keys($build['hashes']))) {
            throw new RuntimeException('配布一覧の参照が不正です。');
        }

        $build['id'] = $index['id'];
        $build['built'] = $index['built'];
        if ($full && $name === 'distribution.json') {
            $manifest = $this->root.'/manifest.json';
            if (! is_file($manifest) || hash_file('sha256', $manifest) !== ($build['viteHash'] ?? null)) {
                $build['error'] = 'Viteのマニフェストが配布一覧と一致しません。配布ファイルを確認してください。';
            }
        }
        $build['folder'] = '';
        $pointer = $this->root.'/generation-'.$build['id'].'.json';
        if (is_file($pointer)) {
            try {
                $generation = $this->read($pointer);
                if (! preg_match('/^[a-f0-9]{32}$/D', $generation['token'])) {
                    throw new RuntimeException('配布世代が不正です。');
                }
                $this->verify($build, $generation['token'].'/', $full);
                $build['folder'] = $generation['token'].'/';
                $build['updated'] = $generation['updated'];
            } catch (Throwable) {
                $build['error'] = '再取得用の配布物が不正です。元のビルドを使用します。';
            }
        }
        if ($build['folder'] === '') {
            $this->verify($build, '', $full);
        }
        $build['revision'] = hash('sha256', $build['id'].$build['folder']);

        return $build;
    }

    private function resolve(bool $full = false): array
    {
        try {
            return $this->load('distribution.json', $full);
        } catch (Throwable $error) {
            $reason = get_class($error) === RuntimeException::class ? $error->getMessage() : '配布一覧を解析できません。';
            try {
                return $this->load('previous.json', $full) + ['error' => $reason];
            } catch (Throwable) {
                return ['error' => $reason];
            }
        }
    }

    public function status(): array
    {
        $build = $this->resolve(true);
        $this->active = $build;
        if (is_file(public_path('hot'))) {
            $build['error'] = '開発サーバー使用中です。';
        }
        $last = $this->history();
        if (is_file($last)) {
            $build['last'] = File::get($last);
        }

        return $build;
    }

    private function history(): string
    {
        return ($this->private ?? storage_path('framework')).'/distribution-'.basename(base_path()).'.txt';
    }

    public function refresh(string $revision, int $actor): bool
    {
        $lock = null;
        $ok = false;
        try {
            $lock = fopen($this->history().'.lock', 'c');
            if (! flock($lock, LOCK_EX | LOCK_NB)) {
                throw new RuntimeException('別の更新が実行中です。');
            }
            $build = $this->status();
            if (isset($build['error']) || $build['revision'] !== $revision) {
                throw new RuntimeException('配布状態が変わりました。再確認してください。');
            }
            $token = bin2hex(random_bytes(16));
            $target = $this->root.'/'.$token;
            File::makeDirectory($target.'/assets', 0755, true);
            foreach ($build['hashes'] as $file => $hash) {
                if (! copy($this->root.'/'.$build['folder'].$file, $target.'/'.$file)) {
                    throw new RuntimeException('複製に失敗しました。');
                }
            }
            $this->verify($build, $token.'/', true);
            if (($this->resolve()['revision'] ?? null) !== $revision) {
                throw new RuntimeException('更新中に配布状態が変わりました。');
            }
            $pointer = $this->root.'/generation-'.$build['id'].'.json';
            File::replace($pointer, json_encode(['token' => $token, 'updated' => now()->toIso8601String()], JSON_THROW_ON_ERROR));
            $this->active = null;
            $ok = true;
        } catch (Throwable $error) {
            report($error);
        } finally {
            $result = $ok ? '成功' : '失敗（配布状態、権限、空き容量を確認してください）';
            $message = now()->toIso8601String()." 操作者 #{$actor} {$this->prefix} {$result}";
            logger()->info($message, ['revision' => $revision]);
            if (is_resource($lock)) {
                fclose($lock);
            }
            try {
                File::replace($this->history(), $message);
            } catch (Throwable $error) {
                report($error);
            }
        }

        return $ok;
    }
}
