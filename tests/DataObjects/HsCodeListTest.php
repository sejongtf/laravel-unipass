<?php

declare(strict_types=1);

use Sejongtf\LaravelUnipass\DataObjects\HsCodeList;
use Sejongtf\LaravelUnipass\Http\Client;

it('세율구분별 행을 HS부호 단위로 묶는다', function (): void {
    $list = HsCodeList::fromArray(Client::decode(<<<'XML'
        <hsSgnSrchRtnVo>
            <ntceInfo></ntceInfo>
            <tCnt>4</tCnt>
            <hsSgnSrchRsltVo>
                <qtyUt>U</qtyUt>
                <hsSgn>8471300000</hsSgn>
                <wghtUt>KG</wghtUt>
                <englPrnm></englPrnm>
                <txrt>8</txrt>
                <korePrnm>휴대용 자동자료처리기계</korePrnm>
                <txtpSgn>A</txtpSgn>
            </hsSgnSrchRsltVo>
            <hsSgnSrchRsltVo>
                <qtyUt>U</qtyUt>
                <hsSgn>8471300000</hsSgn>
                <wghtUt>KG</wghtUt>
                <englPrnm></englPrnm>
                <txrt>0</txrt>
                <korePrnm>휴대용 자동자료처리기계</korePrnm>
                <txtpSgn>C</txtpSgn>
            </hsSgnSrchRsltVo>
            <hsSgnSrchRsltVo>
                <qtyUt>U</qtyUt>
                <hsSgn>8471300000</hsSgn>
                <wghtUt>KG</wghtUt>
                <englPrnm></englPrnm>
                <txrt>0</txrt>
                <korePrnm>휴대용 자동자료처리기계</korePrnm>
                <txtpSgn>FUS1</txtpSgn>
            </hsSgnSrchRsltVo>
            <hsSgnSrchRsltVo>
                <qtyUt>U</qtyUt>
                <hsSgn>8424410000</hsSgn>
                <wghtUt>KG</wghtUt>
                <englPrnm></englPrnm>
                <txrt>8</txrt>
                <korePrnm>휴대용 방제기</korePrnm>
                <txtpSgn>A</txtpSgn>
            </hsSgnSrchRsltVo>
        </hsSgnSrchRtnVo>
        XML));

    // tCnt 는 행 수, codes 는 HS부호 수
    expect($list->isEmpty())->toBeFalse()
        ->and($list->count)->toBe(4)
        ->and($list->codes)->toHaveCount(2);

    $item = $list->first();
    expect($item->code)->toBe('8471300000')
        ->and($item->koreanName)->toBe('휴대용 자동자료처리기계')
        ->and($item->englishName)->toBeNull() // 한글 조회에서는 빈 엘리먼트
        ->and($item->name())->toBe('휴대용 자동자료처리기계')
        ->and($item->quantityUnit)->toBe('U')
        ->and($item->weightUnit)->toBe('KG')
        ->and($item->rates)->toBe(['A' => '8', 'C' => '0', 'FUS1' => '0'])
        ->and($item->basicRate())->toBe('8')
        ->and($item->rate('FUS1'))->toBe('0')
        ->and($item->rate('FEU1'))->toBeNull()
        ->and($item->raw)->toHaveCount(3);

    expect($list->code('8424410000')?->name())->toBe('휴대용 방제기')
        ->and($list->code('0000000000'))->toBeNull();
});

it('영문 조회 결과는 영문 품명을 쓴다', function (): void {
    $list = HsCodeList::fromArray(Client::decode(<<<'XML'
        <hsSgnSrchRtnVo>
            <tCnt>1</tCnt>
            <hsSgnSrchRsltVo>
                <hsSgn>8471300000</hsSgn>
                <englPrnm>Portable automatic data processing machines</englPrnm>
                <korePrnm></korePrnm>
                <txrt>8</txrt>
                <txtpSgn>A</txtpSgn>
            </hsSgnSrchRsltVo>
        </hsSgnSrchRtnVo>
        XML));

    expect($list->codes)->toHaveCount(1)
        ->and($list->first()->koreanName)->toBeNull()
        ->and($list->first()->name())->toBe('Portable automatic data processing machines');
});

it('조회 결과가 없으면 비어 있다', function (): void {
    $list = HsCodeList::fromArray(Client::decode(
        '<hsSgnSrchRtnVo><ntceInfo></ntceInfo><tCnt>0</tCnt></hsSgnSrchRtnVo>',
    ));

    expect($list->isEmpty())->toBeTrue()
        ->and($list->first())->toBeNull();
});
