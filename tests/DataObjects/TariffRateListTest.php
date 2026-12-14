<?php

declare(strict_types=1);

use Sejongtf\LaravelUnipass\DataObjects\TariffRateList;
use Sejongtf\LaravelUnipass\Http\Client;

it('세율구분별 관세율을 매핑한다', function (): void {
    $list = TariffRateList::fromArray(Client::decode(<<<'XML'
        <trrtQryRtnVo>
            <ntceInfo></ntceInfo>
            <tCnt>3</tCnt>
            <trrtQryRsltVo>
                <basePrc></basePrc>
                <hsSgn>0703201000</hsSgn>
                <prutXamt></prutXamt>
                <trrtTpcd>A</trrtTpcd>
                <trrtTpNm>기본세율</trrtTpNm>
                <aplyEndDt>20261231</aplyEndDt>
                <aplyStrtDt>20260101</aplyStrtDt>
                <trrt>50</trrt>
            </trrtQryRsltVo>
            <trrtQryRsltVo>
                <basePrc></basePrc>
                <hsSgn>0703201000</hsSgn>
                <prutXamt>1800</prutXamt>
                <trrtTpcd>W2</trrtTpcd>
                <trrtTpNm>농림축산물양허관세(미추천)</trrtTpNm>
                <aplyEndDt>20261231</aplyEndDt>
                <aplyStrtDt>20260101</aplyStrtDt>
                <trrt>360</trrt>
            </trrtQryRsltVo>
            <trrtQryRsltVo>
                <basePrc></basePrc>
                <hsSgn>0703201000</hsSgn>
                <prutXamt></prutXamt>
                <trrtTpcd>FUS1</trrtTpcd>
                <trrtTpNm>한ㆍ미 FTA협정세율(선택1)</trrtTpNm>
                <aplyEndDt>20270630</aplyEndDt>
                <aplyStrtDt>20260701</aplyStrtDt>
                <trrt>0</trrt>
            </trrtQryRsltVo>
        </trrtQryRtnVo>
        XML));

    expect($list->isEmpty())->toBeFalse()
        ->and($list->count)->toBe(3)
        ->and($list->notice)->toBeNull()
        ->and($list->rates)->toHaveCount(3);

    $basic = $list->basic();
    expect($basic->hsCode)->toBe('0703201000')
        ->and($basic->typeName)->toBe('기본세율')
        ->and($basic->rate)->toBe('50')
        ->and($basic->amountPerUnit)->toBeNull() // 빈 엘리먼트 → null
        ->and($basic->basePrice)->toBeNull()
        ->and($basic->appliesFromAt()?->toDateString())->toBe('2026-01-01')
        ->and($basic->appliesUntilAt()?->toDateString())->toBe('2026-12-31')
        ->and($basic->isFta())->toBeFalse();

    // 종량세·선택세는 단위당세액이 함께 온다
    expect($list->type('w2')?->amountPerUnit)->toBe('1800')
        ->and($list->type('W2')?->rate)->toBe('360')
        ->and($list->type('C'))->toBeNull();

    expect($list->fta())->toHaveCount(1)
        ->and($list->fta()[0]->typeCode)->toBe('FUS1')
        ->and($list->fta()[0]->appliesFrom)->toBe('20260701');
});

it('단건 관세율을 리스트로 정규화한다', function (): void {
    $list = TariffRateList::fromArray(Client::decode(<<<'XML'
        <trrtQryRtnVo>
            <tCnt>1</tCnt>
            <trrtQryRsltVo>
                <hsSgn>8471300000</hsSgn>
                <trrtTpcd>FUS1</trrtTpcd>
                <trrt>0</trrt>
            </trrtQryRsltVo>
        </trrtQryRtnVo>
        XML));

    expect($list->rates)->toHaveCount(1)
        ->and($list->basic())->toBeNull()
        ->and($list->rates[0]->isFta())->toBeTrue();
});

it('조회 결과가 없으면 안내문과 함께 비어 있다', function (): void {
    $list = TariffRateList::fromArray(Client::decode(
        '<trrtQryRtnVo><ntceInfo>조회된 관세율 정보가 없습니다.</ntceInfo><tCnt>0</tCnt></trrtQryRtnVo>',
    ));

    expect($list->isEmpty())->toBeTrue()
        ->and($list->notice)->toBe('조회된 관세율 정보가 없습니다.')
        ->and($list->fta())->toBe([]);
});
