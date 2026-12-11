<?php

declare(strict_types=1);

namespace Sejongtf\LaravelUnipass\Tests;

/**
 * 테스트용 페이크 캐시. Cache 파사드의 store() 와 Http\Client 가 쓰는 get()/put() 만 흉내 낸다.
 * (illuminate/cache 에 의존하지 않기 위함)
 */
final class FakeCache
{
    /** @var array<string, mixed> */
    public array $items = [];

    /** @var array<int, int> put() 에 전달된 TTL 기록 */
    public array $ttls = [];

    public function store(?string $name = null): self
    {
        return $this;
    }

    public function get(string $key): mixed
    {
        return $this->items[$key] ?? null;
    }

    public function put(string $key, mixed $value, int $ttl): bool
    {
        $this->items[$key] = $value;
        $this->ttls[] = $ttl;

        return true;
    }
}
