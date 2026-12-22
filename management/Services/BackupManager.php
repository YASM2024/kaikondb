<?php

namespace Management\Services;

use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Facades\File;
use RuntimeException;

final class BackupManager
{
    private const ID = '/\A\d{8}_\d{6}_k\d+(?:\.\d+)*_[a-f0-9]{12}\z/';

    private string $share;

    private string $base;

    public function __construct(private BackupDatabase $database, ?string $share = null)
    {
        $this->share = $share ?? app()->environmentPath();
        $this->base = $this->share.'/backups';
    }

    public function ids(): array
    {
        if (is_link($this->base) || (is_dir($this->base)
            && realpath($this->base) !== realpath($this->share).DIRECTORY_SEPARATOR.'backups')) {
            throw new RuntimeException('バックアップ先にリンクは使用できません。');
        }
        if (! is_dir($this->base)) {
            return [];
        }

        return array_values(array_filter(scandir($this->base, SCANDIR_SORT_DESCENDING),
            fn ($name) => preg_match(self::ID, $name) && is_dir($this->base.'/'.$name)));
    }

    public function create(string $version): string
    {
        $previous = $this->ids();
        $key = $this->key(! $previous);
        $id = date('Ymd_His').'_'.$version.'_'.bin2hex(random_bytes(6));
        if (! preg_match(self::ID, $id)) {
            throw new RuntimeException('版名が不正です。');
        }
        $stage = $this->base.'/.partial-'.$id;
        mkdir($stage, 0700, true);
        try {
            $current = dirname($this->share).'/current';
            $env = $this->share.'/.env';
            $plain = file_get_contents($env);
            if (trim($plain) === '') {
                throw new RuntimeException('.env が空です。');
            }
            $encrypted = $this->cipher($key)->encryptString($plain);
            $this->write($stage.'/env.enc', $encrypted);
            $config = $this->projectConfig();
            if ($config !== null) {
                $this->write($stage.'/kaikon.enc', $this->cipher($key)->encryptString($config));
            }
            $this->write($stage.'/current', $version."\n");
            $files = $this->inventory($this->share, $stage);
            $database = $this->database->create($stage);
            if ($files !== $this->inventory($this->share) || $plain !== file_get_contents($env)
                || $config !== $this->projectConfig() || trim(file_get_contents($current)) !== $version) {
                throw new RuntimeException('保存中に共有ファイルまたは稼働版が変わりました。再実行してください。');
            }
            $saved = $this->inventory($stage, null, true);
            foreach ($files as $path => $expected) {
                if (! array_key_exists($path, $saved) || $saved[$path] !== $expected) {
                    throw new RuntimeException("コピー元と一致しません。$path");
                }
            }
            $manifest = [
                'format' => 1, 'id' => $id, 'created_at' => date(DATE_ATOM), 'version' => $version,
                'database' => $database, 'files' => $saved,
            ];
            $json = json_encode($manifest, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
            $this->write($stage.'/manifest.json', $json);
            $this->write($stage.'/manifest.hmac', $this->signature($json, $key));
            $this->validate($stage, $id, $key);
            if (! rename($stage, $this->base.'/'.$id)) {
                throw new RuntimeException('検証済みバックアップを確定できません。');
            }

            return $id;
        } finally {
            if (is_dir($stage)) {
                File::deleteDirectory($stage);
            }
        }
    }

    public function verify(string $id): array
    {
        if (! preg_match(self::ID, $id) || ! in_array($id, $this->ids(), true)) {
            throw new RuntimeException('指定されたバックアップがありません。');
        }

        return $this->validate($this->base.'/'.$id, $id, $this->key(false));
    }

    public function share(): string
    {
        return $this->share;
    }

    public function environment(string $id): string
    {
        if (! preg_match(self::ID, $id)) {
            throw new RuntimeException('バックアップ ID が不正です。');
        }

        return $this->cipher($this->key(false))->decryptString(file_get_contents($this->base.'/'.$id.'/env.enc'));
    }

    public function projectConfig(): ?string
    {
        $dir = $this->share.'/config';
        $path = $dir.'/kaikon.php';
        clearstatcache(true);
        if (is_link($dir) || is_link($path) || (file_exists($dir)
            && (! is_dir($dir) || realpath($dir) !== realpath($this->share).DIRECTORY_SEPARATOR.'config'))) {
            throw new RuntimeException('共有設定の保存先にリンクや不正なパスは使用できません。');
        }
        if (! file_exists($path)) {
            return null;
        }
        if (! is_file($path) || trim($config = file_get_contents($path)) === '') {
            throw new RuntimeException('share/config/kaikon.php を読み取れないか、空です。');
        }

        return $config;
    }

    public function savedProjectConfig(string $id): string
    {
        if (! preg_match(self::ID, $id)) {
            throw new RuntimeException('バックアップ ID が不正です。');
        }

        return $this->cipher($this->key(false))->decryptString(file_get_contents($this->base.'/'.$id.'/kaikon.enc'));
    }

    public function sharedFiles(): array
    {
        return $this->inventory($this->share);
    }

    private function validate(string $dir, string $id, string $key): array
    {
        if (is_link($dir) || realpath($dir) !== realpath($this->base).DIRECTORY_SEPARATOR.basename($dir)
            || is_link($dir.'/manifest.json') || is_link($dir.'/manifest.hmac')) {
            throw new RuntimeException('バックアップにリンクが含まれています。');
        }
        $json = file_get_contents($dir.'/manifest.json');
        if (! hash_equals($this->signature($json, $key), file_get_contents($dir.'/manifest.hmac'))) {
            throw new RuntimeException('マニフェストの署名が一致しません。鍵または保存内容を確認してください。');
        }
        $manifest = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
        if ($manifest['format'] !== 1 || $manifest['id'] !== $id
            || $manifest['files'] !== $this->inventory($dir, null, true)
            || trim(file_get_contents($dir.'/current')) !== $manifest['version']) {
            throw new RuntimeException('ファイルの欠落、追加、サイズまたは SHA-256 の不一致があります。');
        }
        $this->cipher($key)->decryptString(file_get_contents($dir.'/env.enc'));
        if (isset($manifest['files']['kaikon.enc'])) {
            $this->cipher($key)->decryptString(file_get_contents($dir.'/kaikon.enc'));
        }
        $this->database->verify($dir, $manifest['database']);

        return $manifest;
    }

    private function inventory(string $root, ?string $copyTo = null, bool $snapshot = false): array
    {
        clearstatcache(true);
        $canonical = realpath($root);
        $files = [];
        $pending = $snapshot ? [''] : ['public', 'storage/app'];
        while ($pending) {
            $relative = array_pop($pending);
            $path = $root.'/'.$relative;
            if (is_link($path) || ($relative !== '' && realpath($path) !== $canonical.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $relative))) {
                throw new RuntimeException("リンクは保存・検証できません。$relative");
            }
            if (is_dir($path)) {
                if ($relative !== '') {
                    $files[$relative.'/'] = null;
                    if ($copyTo !== null) {
                        mkdir($copyTo.'/'.$relative, 0700, true);
                    }
                }
                foreach (scandir($path) as $item) {
                    if ($item === '.' || $item === '..') {
                        continue;
                    }
                    $child = ltrim($relative.'/'.$item, '/');
                    if ($snapshot && in_array($child, ['manifest.json', 'manifest.hmac'], true)) {
                        continue;
                    }
                    if (! $snapshot && in_array($child, ['public/hot', 'storage/app/private/release.lock'], true)) {
                        continue;
                    }
                    if (! $snapshot && $child === 'public/storage'
                        && realpath($root.'/'.$child) === realpath($root.'/storage/app/public')) {
                        continue;
                    }
                    $pending[] = $child;
                }
            } elseif (is_file($path)) {
                $size = filesize($path);
                $hash = hash_file('sha256', $path);
                if ($size === false || $hash === false) {
                    throw new RuntimeException("ファイルの検査に失敗しました。$relative");
                }
                $files[$relative] = [$size, $hash];
                if ($copyTo !== null && ! copy($path, $copyTo.'/'.$relative)) {
                    throw new RuntimeException("コピー失敗: $relative");
                }
            } else {
                throw new RuntimeException("ファイルを読み取れません。$relative");
            }
        }
        ksort($files, SORT_STRING);

        return $files;
    }

    private function key(bool $initialize): string
    {
        $file = $this->share.'/.backup-key';
        if (is_link($file)) {
            throw new RuntimeException('鍵ファイルにリンクは使用できません。');
        }
        if (! is_file($file) && $initialize) {
            $handle = fopen($file, 'xb');
            try {
                chmod($file, 0600);
                if (fwrite($handle, random_bytes(32)) !== 32) {
                    throw new RuntimeException('鍵を書き込めません。');
                }
            } finally {
                fclose($handle);
            }
        }
        if (! is_file($file) || strlen($key = file_get_contents($file)) !== 32) {
            throw new RuntimeException('share/.backup-key がないか破損しています。元の鍵を復元してください。');
        }

        return $key;
    }

    private function cipher(string $key): Encrypter
    {
        return new Encrypter(hash_hkdf('sha256', $key, 32, 'kaikon-env-v1'), 'aes-256-gcm');
    }

    private function signature(string $json, string $key): string
    {
        return hash_hmac('sha256', $json, hash_hkdf('sha256', $key, 32, 'kaikon-manifest-v1'));
    }

    private function write(string $path, string $content): void
    {
        if (file_put_contents($path, $content) !== strlen($content)) {
            throw new RuntimeException('バックアップファイルの書き込みに失敗しました。');
        }
    }
}
