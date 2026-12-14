<?php

declare(strict_types=1);

use Sejongtf\LaravelUnipass\Exceptions\UnipassException;
use Sejongtf\LaravelUnipass\Resources\CargoClearance;
use Illuminate\Support\Carbon;
use Sejongtf\LaravelUnipass\Resources\Container;
use Sejongtf\LaravelUnipass\Resources\ExchangeRate;
use Sejongtf\LaravelUnipass\Resources\ExportFulfillment;
use Sejongtf\LaravelUnipass\Resources\HsCode;
use Sejongtf\LaravelUnipass\Resources\SeaArrivalReport;
use Sejongtf\LaravelUnipass\Resources\TariffRate;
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

it('관세환율 조회 파라미터를 매핑한다', function (): void {
    $resource = new ExchangeRate($this->client, unipassService('exchange_rate', 'trifFxrtInfoQry/retrieveTrifFxrtInfo'));

    $resource->forImport('20261211');
    expect($this->client->lastCall()['query'])->toBe(['crkyCn' => 'test-key', 'qryYymmDd' => '20261211', 'imexTp' => '2'])
        ->and($this->client->lastCall()['path'])->toBe('trifFxrtInfoQry/retrieveTrifFxrtInfo');

    // 구분자가 있는 문자열과 DateTimeInterface 도 받는다
    $resource->forExport('2026-12-11');
    expect($this->client->lastCall()['query'])->toBe(['crkyCn' => 'test-key', 'qryYymmDd' => '20261211', 'imexTp' => '1']);

    $resource->forImport(new DateTimeImmutable('2026-01-02'));
    expect($this->client->lastCall()['query']['qryYymmDd'])->toBe('20260102');
});

it('관세환율 조회일자를 생략하면 한국 시간 기준 오늘로 조회한다', function (): void {
    // UTC 15시 = 한국 시간 다음 날 0시
    Carbon::setTestNow(Carbon::parse('2026-12-10 15:00:00', 'UTC'));

    try {
        (new ExchangeRate($this->client, unipassService('exchange_rate', 'path')))->forImport();

        expect($this->client->lastCall()['query']['qryYymmDd'])->toBe('20261211');
    } finally {
        Carbon::setTestNow();
    }
});

it('관세환율 조회일자 형식이 틀리면 호출하지 않고 예외를 던진다', function (): void {
    $resource = new ExchangeRate($this->client, unipassService('exchange_rate', 'path'));

    expect(fn () => $resource->forImport('2026-12'))->toThrow(InvalidArgumentException::class, 'YYYYMMDD')
        ->and($this->client->calls)->toBe([]);
});

it('HS부호 조회 파라미터를 매핑한다', function (): void {
    $resource = new HsCode($this->client, unipassService('hs_code', 'hsSgnQry/searchHsSgn'));

    $resource->byCode('8471300000');
    expect($this->client->lastCall()['query'])->toBe(['crkyCn' => 'test-key', 'hsSgn' => '8471300000', 'koenTp' => '1'])
        ->and($this->client->lastCall()['path'])->toBe('hsSgnQry/searchHsSgn');

    // 구분자는 무시하고, 영문 조회는 koenTp=2
    $resource->byCode('8471.30-0000', english: true);
    expect($this->client->lastCall()['query'])->toBe(['crkyCn' => 'test-key', 'hsSgn' => '8471300000', 'koenTp' => '2']);

    $resource->byName('휴대용');
    expect($this->client->lastCall()['query'])->toBe(['crkyCn' => 'test-key', 'prnm' => '휴대용', 'koenTp' => '1']);

    $resource->byName('portable', english: true);
    expect($this->client->lastCall()['query'])->toBe(['crkyCn' => 'test-key', 'prnm' => 'portable', 'koenTp' => '2']);
});

it('HS부호가 10자리가 아니면 호출하지 않고 예외를 던진다', function (): void {
    $resource = new HsCode($this->client, unipassService('hs_code', 'path'));

    expect(fn () => $resource->byCode('8471.30'))->toThrow(InvalidArgumentException::class, '10자리')
        ->and($this->client->calls)->toBe([]);
});

it('관세율 조회 파라미터를 매핑한다', function (): void {
    $resource = new TariffRate($this->client, unipassService('tariff_rate', 'trrtQry/retrieveTrrt'));

    $resource->byHsCode('8471.30-0000');
    expect($this->client->lastCall()['query'])->toBe(['crkyCn' => 'test-key', 'hsSgn' => '8471300000'])
        ->and($this->client->lastCall()['path'])->toBe('trrtQry/retrieveTrrt');

    // 세율구분은 대문자로 맞춘다
    $resource->byHsCode('8471300000', 'fus1');
    expect($this->client->lastCall()['query'])->toBe(['crkyCn' => 'test-key', 'hsSgn' => '8471300000', 'trrtTpcd' => 'FUS1']);
});

it('관세율 조회 HS부호가 10자리가 아니면 호출하지 않고 예외를 던진다', function (): void {
    $resource = new TariffRate($this->client, unipassService('tariff_rate', 'path'));

    expect(fn () => $resource->byHsCode('847130'))->toThrow(InvalidArgumentException::class, '10자리')
        ->and($this->client->calls)->toBe([]);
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
