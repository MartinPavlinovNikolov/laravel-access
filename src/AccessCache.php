<?php

namespace LaravelAccess;

use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Facades\Cache;

class AccessCache
{
    public function enabled(): bool
    {
        return (bool) config('access.cache.enabled', true);
    }

    public function remember(string $key, callable $callback): mixed
    {
        if (! $this->enabled()) {
            return $callback();
        }

        return $this->store()->remember(
            $this->versionedKey($key),
            now()->addMinutes((int) config('access.cache.expiration_time', 1440)),
            $callback,
        );
    }

    public function flush(): void
    {
        if (! $this->enabled()) {
            return;
        }

        $this->store()->forever($this->versionKey(), $this->version() + 1);
    }

    public function version(): int
    {
        return (int) $this->store()->get($this->versionKey(), 1);
    }

    protected function versionedKey(string $key): string
    {
        return config('access.cache.key', 'laravel-access').':v'.$this->version().':'.$key;
    }

    protected function versionKey(): string
    {
        return config('access.cache.key', 'laravel-access').':version';
    }

    protected function store(): Repository
    {
        $store = config('access.cache.store');

        return $store ? Cache::store($store) : Cache::store();
    }
}
