<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| 테스트 케이스
|--------------------------------------------------------------------------
|
| 이 패키지는 라라벨 앱이 아닌 순수 라이브러리라 별도 베이스 TestCase 없이
| Pest 기본값(PHPUnit\Framework\TestCase)을 그대로 쓴다.
|
*/

pest()->in(__DIR__);

/*
|--------------------------------------------------------------------------
| 헬퍼
|--------------------------------------------------------------------------
*/

/**
 * 테스트용 서비스 레지스트리 항목 한 건.
 *
 * @return array{name: string, key: string, path: string, cache_ttl: int}
 */
function unipassService(string $name, string $path, int $cacheTtl = 0): array
{
    return ['name' => $name, 'key' => 'test-key', 'path' => $path, 'cache_ttl' => $cacheTtl];
}

/**
 * 지원하는 서비스가 모두 등록된 테스트용 설정.
 *
 * @return array<string, mixed>
 */
function unipassConfig(): array
{
    return [
        'services' => [
            'cargo_clearance' => ['key' => 'key-001', 'path' => 'path/001', 'cache_ttl' => 0],
            'export_fulfillment' => ['key' => 'key-002', 'path' => 'path/002', 'cache_ttl' => 0],
            'sea_arrival_report' => ['key' => 'key-021', 'path' => 'path/021', 'cache_ttl' => 0],
            'container' => ['key' => 'key-020', 'path' => 'path/020', 'cache_ttl' => 0],
            'exchange_rate' => ['key' => 'key-012', 'path' => 'path/012', 'cache_ttl' => 86400],
            'hs_code' => ['key' => 'key-018', 'path' => 'path/018', 'cache_ttl' => 86400],
            'tariff_rate' => ['key' => 'key-030', 'path' => 'path/030', 'cache_ttl' => 86400],
        ],
    ];
}
