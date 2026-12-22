<?php

namespace App\GitHub;

use Closure;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;

final class PanelCache
{
    private function key(GitHub $gh, string $section): string
    {
        return 'git-local:v1:'.hash('sha256', $gh->stamp).':'.$section;
    }

    /**
     * @param  Closure(): array<mixed>  $fetch
     * @return array<mixed>
     */
    public function read(GitHub $gh, string $section, int $seconds, bool $fresh, Closure $fetch): array
    {
        $key = $this->key($gh, $section);
        if (! $fresh && is_string($cached = Cache::get($key))) {
            try {
                return Crypt::decrypt($cached);
            } catch (DecryptException) {
                Cache::forget($key);
            }
        }

        $data = $fetch();
        Cache::put($key, Crypt::encrypt($data), $seconds);

        return $data;
    }

    public function invalidate(GitHub $gh): void
    {
        foreach (['profile', 'queue'] as $section) {
            Cache::forget($this->key($gh, $section));
        }
    }
}
