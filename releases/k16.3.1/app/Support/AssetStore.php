<?php

namespace App\Support;

use RuntimeException;
use Throwable;

// Used by the build CLI before Laravel is booted, and by the web application.
final class AssetStore
{
    public function __construct(
        private string $release,
        private string $public,
        private string $private,
    ) {
        if (! preg_match('/^k\d+(?:\.\d+)*$/D', $release)) {
            throw new RuntimeException('配布先の版名が不正です。');
        }
    }

    private function read(string $path): string
    {
        if (! is_file($path) || is_link($path) || ($bytes = file_get_contents($path)) === false) {
            throw new RuntimeException('配布一覧またはファイルが欠落しています。');
        }

        return $bytes;
    }

    private function check(array $index, string $dir): array
    {
        if (hash('sha256', $index['payload']) !== $index['id']) {
            throw new RuntimeException('配布一覧のハッシュが一致しません。');
        }
        $data = json_decode($index['payload'], true, 32, JSON_THROW_ON_ERROR);
        if ($data['release'] !== $this->release || empty($data['entries']) || empty($data['hashes'])) {
            throw new RuntimeException('配布対象の版または一覧が不正です。');
        }
        if (hash('sha256', $index['manifest']) !== $data['viteHash']) {
            throw new RuntimeException('Viteのマニフェストが配布一覧と一致しません。');
        }
        $manifest = json_decode($index['manifest'], true, 32, JSON_THROW_ON_ERROR);
        $hashes = $data['hashes'];
        if (! is_array($manifest) || ! $manifest || ! is_array($data['entries']) || ! is_array($hashes)
            || array_diff($data['entries'], array_keys($hashes))) {
            throw new RuntimeException('配布一覧の参照が不正です。');
        }
        foreach ($manifest as $item) {
            foreach ([$item['file'], ...($item['css'] ?? []), ...($item['assets'] ?? [])] as $ref) {
                if (! isset($hashes[$ref])) {
                    throw new RuntimeException('配布ファイルの参照先がありません。');
                }
            }
            foreach ([...($item['imports'] ?? []), ...($item['dynamicImports'] ?? [])] as $key) {
                if (! isset($manifest[$key])) {
                    throw new RuntimeException('モジュールの参照先がありません。');
                }
            }
        }
        if (is_link($dir) || is_link($dir.'/assets')) {
            throw new RuntimeException('配布先がリンクです。');
        }
        foreach ($hashes as $file => $hash) {
            if (! preg_match('~^assets/[A-Za-z0-9_.-]+\.(js|css|svg|ico|png|jpg|ttf|woff2?)$~D', $file)) {
                throw new RuntimeException('配布パスが不正です。');
            }
            $path = $dir.'/'.$file;
            if (! is_file($path) || is_link($path) || hash_file('sha256', $path) !== $hash) {
                throw new RuntimeException('配布ファイルの欠落または内容不一致があります。');
            }
        }

        return $data;
    }

    private function load(string $name): array
    {
        $raw = $this->read($this->private.'/'.$name.'.json');
        $index = json_decode($raw, true, 32, JSON_THROW_ON_ERROR);
        $token = $index['token'];
        if (! preg_match('/^[a-f0-9]{32}$/D', $token) || ! is_string($index['built'])) {
            throw new RuntimeException('配布世代が不正です。');
        }
        $data = $this->check($index, $this->public.'/'.$token);

        return [
            'id' => $index['id'], 'built' => $index['built'], 'updated' => $index['updated'] ?? null,
            'entries' => $data['entries'], 'hashes' => $data['hashes'],
            'folder' => $token.'/', 'revision' => hash('sha256', $raw),
            'raw' => $raw,
        ];
    }

    public function resolve(): array
    {
        try {
            return $this->load('distribution');
        } catch (Throwable $e) {
            $reason = get_class($e) === RuntimeException::class ? $e->getMessage() : '配布一覧を解析できません。';
            try {
                return $this->load('previous') + ['error' => $reason, 'recovered' => true];
            } catch (Throwable) {
                return ['error' => $reason.' 同じ版に復旧可能な配布物がありません。'];
            }
        }
    }

    private function replace(string $name, string $bytes): void
    {
        $path = $this->private.'/'.$name.'.json';
        $tmp = $path.'.'.bin2hex(random_bytes(8)).'.tmp';
        if (file_put_contents($tmp, $bytes) !== strlen($bytes) || ! rename($tmp, $path)) {
            throw new RuntimeException('配布一覧を切り替えられません。');
        }
    }

    // CLI supplies a private staging directory. A web refresh supplies only the expected revision.
    public function publish(?string $stage, ?string $revision = null): void
    {
        if (! is_dir($this->private) && ! mkdir($this->private, 0750, true) && ! is_dir($this->private)) {
            throw new RuntimeException('配布管理ディレクトリを作成できません。');
        }
        $lock = fopen($this->private.'/publish.lock', 'c');
        if (! $lock) {
            throw new RuntimeException('配布ロックを開けません。');
        }
        try {
            if (! flock($lock, LOCK_EX | LOCK_NB)) {
                throw new RuntimeException('別の更新が実行中です。');
            }
            $current = $this->resolve();
            if ($stage === null) {
                if (isset($current['error']) || $current['revision'] !== $revision) {
                    throw new RuntimeException('配布状態が変わりました。再確認してください。');
                }
                $stage = $this->public.'/'.rtrim($current['folder'], '/');
                $index = json_decode($current['raw'], true, 32, JSON_THROW_ON_ERROR);
                $index['updated'] = date(DATE_ATOM);
            } else {
                $index = json_decode($this->read($stage.'/candidate.json'), true, 32, JSON_THROW_ON_ERROR);
                $index['manifest'] = $this->read($stage.'/manifest.json');
            }
            $data = $this->check($index, $stage);
            if (! is_string($index['built']) || is_link($this->public)) {
                throw new RuntimeException('配布先またはビルド情報が不正です。');
            }
            if ($revision === null && ! isset($current['error']) && $current['id'] === $index['id']) {
                return;
            }
            $index['token'] = bin2hex(random_bytes(16));
            $target = $this->public.'/'.$index['token'];
            if (! mkdir($target, 0755, true) || ! mkdir($target.'/assets', 0755)) {
                throw new RuntimeException('新しい世代を作成できません。');
            }
            foreach ($data['hashes'] as $file => $hash) {
                if (! copy($stage.'/'.$file, $target.'/'.$file)) {
                    throw new RuntimeException('配布ファイルの複製に失敗しました。');
                }
            }
            $this->check($index, $target);
            $next = json_encode($index, JSON_THROW_ON_ERROR);
            if (! isset($current['error'])) {
                $this->replace('previous', $current['raw']);
            }
            $this->replace('distribution', $next);
        } finally {
            fclose($lock);
        }
    }
}
