<?php

declare(strict_types=1);

use Sejongtf\LaravelUnipass\Exceptions\UnipassException;
use Sejongtf\LaravelUnipass\Tests\FakeClient;
use Sejongtf\LaravelUnipass\Unipass;

beforeEach(function (): void {
    $this->client = new FakeClient;
    $this->unipass = new Unipass($this->client, unipassConfig());
});

it('각 리소스가 레지스트리에서 자기 서비스를 찾아 쓴다', function (): void {
    $this->unipass->cargoClearance()->byCargoNo('A');
    expect($this->client->lastCall()['path'])->toBe('path/001')
        ->and($this->client->lastCall()['query']['crkyCn'])->toBe('key-001');

    $this->unipass->exportFulfillment()->byBl('B');
    expect($this->client->lastCall()['path'])->toBe('path/002')
        ->and($this->client->lastCall()['query']['crkyCn'])->toBe('key-002');

    $this->unipass->seaArrivalReport()->byCallSign('C');
    expect($this->client->lastCall()['path'])->toBe('path/021')
        ->and($this->client->lastCall()['query']['crkyCn'])->toBe('key-021');

    $this->unipass->containers()->byCargoNo('D');
    expect($this->client->lastCall()['path'])->toBe('path/020')
        ->and($this->client->lastCall()['query']['crkyCn'])->toBe('key-020');

    $this->unipass->exchangeRates()->forImport('20261211');
    expect($this->client->lastCall()['path'])->toBe('path/012')
        ->and($this->client->lastCall()['query']['crkyCn'])->toBe('key-012')
        ->and($this->client->lastCall()['cacheTtl'])->toBe(86400);

    $this->unipass->hsCodes()->byCode('8471300000');
    expect($this->client->lastCall()['path'])->toBe('path/018')
        ->and($this->client->lastCall()['query']['crkyCn'])->toBe('key-018')
        ->and($this->client->lastCall()['cacheTtl'])->toBe(86400);

    $this->unipass->tariffRates()->byHsCode('8471300000');
    expect($this->client->lastCall()['path'])->toBe('path/030')
        ->and($this->client->lastCall()['query']['crkyCn'])->toBe('key-030')
        ->and($this->client->lastCall()['cacheTtl'])->toBe(86400);
});

it('전송 계층 클라이언트를 그대로 노출한다', function (): void {
    expect($this->unipass->client())->toBe($this->client);
});

it('등록되지 않은 서비스는 호출 시 예외를 던진다', function (): void {
    $unipass = new Unipass(new FakeClient, ['services' => []]);

    $unipass->cargoClearance()->byCargoNo('A');
})->throws(UnipassException::class, 'unipass.services.cargo_clearance.key');
