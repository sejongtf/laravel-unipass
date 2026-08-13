<?php

declare(strict_types=1);

use Sejongtf\LaravelUnipass\DataObjects\ExportFulfillment;
use Sejongtf\LaravelUnipass\Http\Client;

it('신고번호 조회는 헤더를 요약으로, 상세를 선적내역으로 매핑한다', function (): void {
    $result = ExportFulfillment::fromArray(Client::decode(<<<'XML'
        <expDclrNoPrExpFfmnBrkdQryRtnVo>
            <tCnt>1</tCnt>
            <ntceInfo/>
            <expDclrNoPrExpFfmnBrkdQryRsltVo>
                <expDclrNo>15210100057248</expDclrNo>
                <exppnConm>세종상사</exppnConm>
                <shpmCmplYn>Y</shpmCmplYn>
                <acptDt>20260110</acptDt>
            </expDclrNoPrExpFfmnBrkdQryRsltVo>
            <expDclrNoPrExpFfmnBrkdDtlQryRsltVo>
                <blNo>SJBL0389056</blNo>
                <shpmcmplYn>Y</shpmcmplYn>
                <tkofDt>20260112</tkofDt>
            </expDclrNoPrExpFfmnBrkdDtlQryRsltVo>
        </expDclrNoPrExpFfmnBrkdQryRtnVo>
        XML));

    expect($result->isEmpty())->toBeFalse()
        ->and($result->isCompleted())->toBeTrue()
        ->and($result->summary->exportDeclarationNo)->toBe('15210100057248')
        ->and($result->summary->exporterName)->toBe('세종상사');

    expect($result->shipments)->toHaveCount(1)
        ->and($result->shipments[0]->blNo)->toBe('SJBL0389056')
        ->and($result->shipments[0]->departureDate)->toBe('20260112')
        // 상세 VO 는 shpmcmplYn(소문자) 필드를 쓴다
        ->and($result->shipments[0]->isCompleted())->toBeTrue();
});

it('BL 조회는 첫 건을 요약으로 쓴다', function (): void {
    $result = ExportFulfillment::fromArray(Client::decode(<<<'XML'
        <expDclrNoPrExpFfmnBrkdQryRtnVo>
            <tCnt>2</tCnt>
            <ntceInfo/>
            <expDclrNoPrExpFfmnBrkdBlNoQryRsltVo>
                <expDclrNo>DECL-1</expDclrNo>
                <blNo>BL-1</blNo>
                <shpmCmplYn>N</shpmCmplYn>
            </expDclrNoPrExpFfmnBrkdBlNoQryRsltVo>
            <expDclrNoPrExpFfmnBrkdBlNoQryRsltVo>
                <expDclrNo>DECL-2</expDclrNo>
                <blNo>BL-2</blNo>
                <shpmCmplYn>Y</shpmCmplYn>
            </expDclrNoPrExpFfmnBrkdBlNoQryRsltVo>
        </expDclrNoPrExpFfmnBrkdQryRtnVo>
        XML));

    expect($result->count)->toBe(2)
        ->and($result->summary->exportDeclarationNo)->toBe('DECL-1')
        ->and($result->shipments)->toHaveCount(2)
        ->and($result->isCompleted())->toBeFalse() // 요약(첫 건) 기준
        ->and($result->shipments[1]->isCompleted())->toBeTrue();
});

it('조회 결과가 없으면 비어 있다', function (): void {
    $result = ExportFulfillment::fromArray(Client::decode(
        '<expDclrNoPrExpFfmnBrkdQryRtnVo><tCnt>0</tCnt><ntceInfo/></expDclrNoPrExpFfmnBrkdQryRtnVo>',
    ));

    expect($result->isEmpty())->toBeTrue()
        ->and($result->summary)->toBeNull()
        ->and($result->isCompleted())->toBeFalse();
});
