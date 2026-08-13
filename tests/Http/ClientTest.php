<?php

declare(strict_types=1);

use Illuminate\Container\Container;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Http;
use Sejongtf\LaravelUnipass\Exceptions\UnipassException;
use Sejongtf\LaravelUnipass\Http\Client;

beforeEach(function (): void {
    // Http 파사드가 동작하도록 최소 컨테이너를 파사드 루트로 지정한다
    Facade::setFacadeApplication(new Container);

    $this->client = new Client([
        'base_url' => 'https://unipass.customs.go.kr:38010/ext/rest',
        'timeout' => 15,
    ]);
});

afterEach(function (): void {
    Facade::clearResolvedInstances();
    Facade::setFacadeApplication(null);
});

it('XML 을 배열로 디코드한다', function (): void {
    $data = Client::decode(<<<'XML'
        <cargCsclPrgsInfoQryRtnVo>
            <tCnt>1</tCnt>
            <ntceInfo/>
            <cargCsclPrgsInfoQryVo>
                <cargMtNo>00ANLU083N59007001</cargMtNo>
                <prnm><![CDATA[TEST & GOODS]]></prnm>
            </cargCsclPrgsInfoQryVo>
        </cargCsclPrgsInfoQryRtnVo>
        XML);

    expect($data['tCnt'])->toBe('1')
        ->and($data['ntceInfo'])->toBe([]) // 빈 엘리먼트는 빈 배열
        ->and($data['cargCsclPrgsInfoQryVo']['cargMtNo'])->toBe('00ANLU083N59007001')
        ->and($data['cargCsclPrgsInfoQryVo']['prnm'])->toBe('TEST & GOODS');
});

it('잘못된 XML 이면 예외를 던진다', function (): void {
    Client::decode('this is not xml');
})->throws(UnipassException::class);

it('tCnt 가 -1 이면 ntceInfo 를 오류 메시지로 본다', function (): void {
    expect(Client::errorMessage(['tCnt' => '-1', 'ntceInfo' => '인증키가 존재하지 않습니다.']))
        ->toBe('인증키가 존재하지 않습니다.');
});

it('ntceInfo 가 비었으면 기본 오류 메시지를 쓴다', function (): void {
    expect(Client::errorMessage(['tCnt' => '-1', 'ntceInfo' => []]))
        ->toBe('UNI-PASS 요청이 실패했습니다.');
});

it('정상 응답이면 오류 메시지가 없다', function (): void {
    expect(Client::errorMessage(['tCnt' => '1', 'ntceInfo' => []]))->toBeNull()
        ->and(Client::errorMessage([]))->toBeNull();
});

it('서비스 경로와 쿼리로 요청한다', function (): void {
    Http::fake([
        '*' => Http::response('<rtnVo><tCnt>1</tCnt><vo><cargMtNo>A</cargMtNo></vo></rtnVo>'),
    ]);

    $data = $this->client->get('cargCsclPrgsInfoQry/retrieveCargCsclPrgsInfo', [
        'crkyCn' => 'test-key',
        'cargMtNo' => '00ANLU083N59007001',
    ]);

    expect($data['vo']['cargMtNo'])->toBe('A');

    Http::assertSent(static function (Request $request): bool {
        return str_starts_with(
            $request->url(),
            'https://unipass.customs.go.kr:38010/ext/rest/cargCsclPrgsInfoQry/retrieveCargCsclPrgsInfo',
        )
            && $request['crkyCn'] === 'test-key'
            && $request['cargMtNo'] === '00ANLU083N59007001';
    });
});

it('HTTP 실패면 예외를 던진다', function (): void {
    Http::fake(['*' => Http::response('server error', 500)]);

    $this->client->get('cargCsclPrgsInfoQry/retrieveCargCsclPrgsInfo');
})->throws(UnipassException::class, 'HTTP 500');

it('UNI-PASS 오류 응답을 예외로 바꾼다', function (): void {
    Http::fake([
        '*' => Http::response('<rtnVo><tCnt>-1</tCnt><ntceInfo>인증키가 존재하지 않습니다.</ntceInfo></rtnVo>'),
    ]);

    $this->client->get('cargCsclPrgsInfoQry/retrieveCargCsclPrgsInfo');
})->throws(UnipassException::class, '인증키가 존재하지 않습니다.');
