<?php

declare(strict_types=1);

use Sejongtf\LaravelUnipass\DataObjects\ExchangeRateList;
use Sejongtf\LaravelUnipass\Http\Client;

it('통화별 환율을 매핑한다', function (): void {
    $list = ExchangeRateList::fromArray(Client::decode(<<<'XML'
        <trifFxrtInfoQryRtnVo>
            <ntceInfo></ntceInfo>
            <tCnt>2</tCnt>
            <trifFxrtInfoQryRsltVo>
                <cntySgn>US</cntySgn>
                <mtryUtNm>US Dollar</mtryUtNm>
                <fxrt>1329.32</fxrt>
                <currSgn>USD</currSgn>
                <aplyBgnDt>20261206</aplyBgnDt>
                <imexTp>2</imexTp>
            </trifFxrtInfoQryRsltVo>
            <trifFxrtInfoQryRsltVo>
                <cntySgn>JP</cntySgn>
                <mtryUtNm>Yen</mtryUtNm>
                <fxrt>8.2917</fxrt>
                <currSgn>JPY</currSgn>
                <aplyBgnDt>20261206</aplyBgnDt>
                <imexTp>2</imexTp>
            </trifFxrtInfoQryRsltVo>
        </trifFxrtInfoQryRtnVo>
        XML));

    expect($list->isEmpty())->toBeFalse()
        ->and($list->count)->toBe(2)
        ->and($list->notice)->toBeNull()
        ->and($list->rates)->toHaveCount(2);

    $usd = $list->rates[0];
    expect($usd->currencyCode)->toBe('USD')
        ->and($usd->currencyName)->toBe('US Dollar')
        ->and($usd->countryCode)->toBe('US')
        ->and($usd->rate)->toBe('1329.32')
        ->and($usd->appliesFrom)->toBe('20261206')
        ->and($usd->appliesFromAt()?->toDateString())->toBe('2026-12-06')
        ->and($usd->isImport())->toBeTrue();

    // 통화부호로 찾기 (대소문자 무시)
    expect($list->currency('jpy')?->rate)->toBe('8.2917')
        ->and($list->currency('EUR'))->toBeNull();
});

it('단건 환율을 리스트로 정규화한다', function (): void {
    $list = ExchangeRateList::fromArray(Client::decode(<<<'XML'
        <trifFxrtInfoQryRtnVo>
            <tCnt>1</tCnt>
            <trifFxrtInfoQryRsltVo>
                <currSgn>USD</currSgn>
                <imexTp>1</imexTp>
            </trifFxrtInfoQryRsltVo>
        </trifFxrtInfoQryRtnVo>
        XML));

    expect($list->rates)->toHaveCount(1)
        ->and($list->rates[0]->isImport())->toBeFalse();
});

it('고시되지 않은 날짜면 비어 있다', function (): void {
    $list = ExchangeRateList::fromArray(Client::decode(
        '<trifFxrtInfoQryRtnVo><ntceInfo></ntceInfo><tCnt>0</tCnt></trifFxrtInfoQryRtnVo>',
    ));

    expect($list->isEmpty())->toBeTrue()
        ->and($list->currency('USD'))->toBeNull();
});
