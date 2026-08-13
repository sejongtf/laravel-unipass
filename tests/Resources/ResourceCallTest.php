<?php

declare(strict_types=1);

use Sejongtf\LaravelUnipass\Exceptions\UnipassException;
use Sejongtf\LaravelUnipass\Resources\CargoClearance;
use Sejongtf\LaravelUnipass\Resources\Container;
use Sejongtf\LaravelUnipass\Resources\ExportFulfillment;
use Sejongtf\LaravelUnipass\Resources\SeaArrivalReport;
use Sejongtf\LaravelUnipass\Tests\FakeClient;

beforeEach(function (): void {
    $this->client = new FakeClient;
});

it('화물통관진행정보 조회 파라미터를 매핑한다', function (): void {
    $resource = new CargoClearance($this->client, unipassService('cargo_clearance', 'cargCsclPrgsInfoQry/retrieveCargCsclPrgsInfo'));

    $resource->byCargoNo('00ANLU083N59007001');
    expect($this->client->lastCall()['query'])->toBe(['crkyCn' => 'test-key', 'cargMtNo' => '00ANLU083N59007001'])
        ->and($this->client->lastCall()['path'])->toBe('cargCsclPrgsInfoQry/retrieveCargCsclPrgsInfo')
        ->and($this->client->lastCall()['cacheTtl'])->toBe(0);

    $resource->byHouseBl('605118340404', 2026);
    expect($this->client->lastCall()['query'])->toBe(['crkyCn' => 'test-key', 'hblNo' => '605118340404', 'blYy' => '2026']);

    $resource->byMasterBl('MBL123', '2026');
    expect($this->client->lastCall()['query'])->toBe(['crkyCn' => 'test-key', 'mblNo' => 'MBL123', 'blYy' => '2026']);
});

it('null 과 빈 문자열 파라미터를 제거한다', function (): void {
    $resource = new CargoClearance($this->client, unipassService('cargo_clearance', 'path'));

    $resource->query(['cargMtNo' => 'A', 'hblNo' => null, 'blYy' => '']);

    expect($this->client->lastCall()['query'])->toBe(['crkyCn' => 'test-key', 'cargMtNo' => 'A']);
});

it('수출이행내역 조회 파라미터를 매핑한다', function (): void {
    $resource = new ExportFulfillment($this->client, unipassService('export_fulfillment', 'expDclrNoPrExpFfmnBrkdQry/retrieveExpDclrNoPrExpFfmnBrkd'));

    $resource->byDeclarationNo('15210100057248');
    expect($this->client->lastCall()['query'])->toBe(['crkyCn' => 'test-key', 'expDclrNo' => '15210100057248']);

    $resource->byBl('SJBL0389056');
    expect($this->client->lastCall()['query'])->toBe(['crkyCn' => 'test-key', 'blNo' => 'SJBL0389056']);
});

it('입항보고 조회 파라미터를 매핑한다', function (): void {
    $resource = new SeaArrivalReport($this->client, unipassService('sea_arrival_report', 'etprRprtQryBrkdQry/retrieveetprRprtQryBrkd'));

    $resource->bySubmissionNo('16SRDJA0023');
    expect($this->client->lastCall()['query'])->toBe(['crkyCn' => 'test-key', 'ioprSbmtNo' => '16SRDJA0023']);

    $resource->byCallSign('3FBO6');
    expect($this->client->lastCall()['query'])->toBe(['crkyCn' => 'test-key', 'shipCallSgn' => '3FBO6']);
});

it('컨테이너내역 조회 파라미터를 매핑한다', function (): void {
    $resource = new Container($this->client, unipassService('container', 'cntrQryBrkdQry/retrieveCntrQryBrkd'));

    $resource->byCargoNo('00ANLU083N59007001');
    expect($this->client->lastCall()['query'])->toBe(['crkyCn' => 'test-key', 'cargMtNo' => '00ANLU083N59007001']);
});

it('서비스별 cache_ttl 을 클라이언트로 전달한다', function (): void {
    $resource = new Container($this->client, unipassService('container', 'path', 3600));

    $resource->byCargoNo('A');

    expect($this->client->lastCall()['cacheTtl'])->toBe(3600);
});

it('인증키가 비어 있으면 서비스 이름과 함께 예외를 던진다', function (): void {
    $resource = new CargoClearance($this->client, ['name' => 'cargo_clearance', 'key' => '', 'path' => 'path']);

    $resource->byCargoNo('A');
})->throws(UnipassException::class, 'unipass.services.cargo_clearance.key');
