<?php

declare(strict_types=1);

use Sejongtf\LaravelUnipass\Support\Xml;

it('scalar 는 트림한 문자열을 반환한다', function (): void {
    expect(Xml::scalar(['key' => '  ABC  '], 'key'))->toBe('ABC')
        ->and(Xml::scalar(['key' => 0], 'key'))->toBe('0');
});

it('scalar 는 없는 키에 null 을 반환한다', function (): void {
    expect(Xml::scalar([], 'key'))->toBeNull();
});

it('scalar 는 빈 문자열을 null 로 본다', function (): void {
    expect(Xml::scalar(['key' => ''], 'key'))->toBeNull()
        ->and(Xml::scalar(['key' => '   '], 'key'))->toBeNull();
});

it('scalar 는 빈 엘리먼트를 null 로 정규화한다', function (): void {
    // 빈 엘리먼트(<vydf/>)는 빈 배열로 디코드된다
    expect(Xml::scalar(['key' => []], 'key'))->toBeNull();
});

it('listOf 는 없는 키나 스칼라 값에 빈 배열을 반환한다', function (): void {
    expect(Xml::listOf([], 'key'))->toBe([])
        ->and(Xml::listOf(['key' => 'scalar'], 'key'))->toBe([])
        ->and(Xml::listOf(['key' => []], 'key'))->toBe([]);
});

it('listOf 는 단건 연관배열을 리스트로 감싼다', function (): void {
    // 반복 엘리먼트가 단건이면 연관배열로 디코드된다 → [단건] 으로 정규화
    $row = ['cargMtNo' => 'A', 'prnm' => 'B'];

    expect(Xml::listOf(['vo' => $row], 'vo'))->toBe([$row]);
});

it('listOf 는 다건 리스트를 그대로 유지한다', function (): void {
    $rows = [['cargMtNo' => 'A'], ['cargMtNo' => 'B']];

    expect(Xml::listOf(['vo' => $rows], 'vo'))->toBe($rows);
});
