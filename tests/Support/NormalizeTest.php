<?php

declare(strict_types=1);

use Sejongtf\LaravelUnipass\Support\Normalize;

it('HS부호의 구분자를 지우고 10자리로 맞춘다', function (): void {
    expect(Normalize::hsCode('8471300000'))->toBe('8471300000')
        ->and(Normalize::hsCode('8471.30-0000'))->toBe('8471300000')
        ->and(Normalize::hsCode(' 8471 30 0000 '))->toBe('8471300000');
});

it('HS부호가 10자리가 아니면 예외를 던진다', function (string $hsCode): void {
    Normalize::hsCode($hsCode);
})->with(['8471', '847130', '84713000001', ''])->throws(InvalidArgumentException::class, '10자리');
