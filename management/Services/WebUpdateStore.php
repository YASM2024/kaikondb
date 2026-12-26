<?php

namespace Management\Services;

use RuntimeException;

// Shared by the release UI and the independent management process without loading either vendor tree.
final class WebUpdateStore
{
    private string $directory;

    public function __construct(?string $directory = null)
    {
        $this->directory = $directory ?? base_path('web-update');
    }

    public function enabled(): bool
    {
        foreach ([$this->directory, $this->directory.'/inbox', $this->directory.'/status'] as $path) {
            if (! is_dir($path) || is_link($path)) {
                return false;
            }
        }

        $lock = $this->directory.'/inbox/request.lock';

        return is_file($lock) && ! is_link($lock);
    }

    public function state(): array
    {
        return $this->read($this->directory.'/status/latest.json');
    }

    public function request(): array
    {
        return $this->read($this->directory.'/inbox/request.json');
    }

    private function read(string $path): array
    {
        clearstatcache(true, $path);
        if (is_link($path)) {
            throw new RuntimeException('アップデート情報にリンクは使用できません。');
        }
        if (! is_file($path)) {
            return [];
        }

        return json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
    }

    public function locked(callable $operation): mixed
    {
        $path = $this->directory.'/inbox/request.lock';
        if (is_link($path)) {
            throw new RuntimeException('ロックにリンクは使用できません。');
        }
        $handle = fopen($path, 'r+');
        if ($handle === false) {
            throw new RuntimeException('アップデート受付を開けません。');
        }
        try {
            if (! flock($handle, LOCK_EX | LOCK_NB)) {
                throw new RuntimeException('別のアップデート操作が進行中です。');
            }

            return $operation();
        } finally {
            fclose($handle);
        }
    }

    public function submit(array $request): void
    {
        $this->locked(function () use ($request): void {
            $state = $this->state();
            if ($this->request() || in_array($state['status'] ?? null, ['running', 'recovery_required'], true)) {
                throw new RuntimeException('処理中、または CLI での復旧確認が必要です。');
            }
            if ($request['action'] === 'apply' && (($state['status'] ?? null) !== 'ready'
                || $state['id'] !== $request['plan'] || $state['actor'] !== $request['actor'])) {
                throw new RuntimeException('この事前検査は承認できません。再検査してください。');
            }
            $this->write($this->directory.'/inbox/request.json', $request + [
                'id' => bin2hex(random_bytes(16)),
                'requested_at' => time(),
            ]);
        });
    }

    public function consume(): void
    {
        if (! unlink($this->directory.'/inbox/request.json')) {
            throw new RuntimeException('受付済みの申請を消去できません。');
        }
    }

    public function save(array $state): void
    {
        $state['updated_at'] = date(DATE_ATOM);
        $this->write($this->directory.'/status/latest.json', $state);
    }

    private function write(string $path, array $data): void
    {
        $tmp = $path.'.'.bin2hex(random_bytes(12));
        try {
            $json = json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            if (file_put_contents($tmp, $json, LOCK_EX) !== strlen($json) || ! rename($tmp, $path)) {
                throw new RuntimeException('アップデート情報を保存できません。');
            }
        } finally {
            if (is_file($tmp)) {
                unlink($tmp);
            }
        }
    }
}
