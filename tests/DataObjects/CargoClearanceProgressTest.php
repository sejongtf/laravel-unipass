<?php

declare(strict_types=1);

use Sejongtf\LaravelUnipass\DataObjects\CargoClearanceProgress;
use Sejongtf\LaravelUnipass\Http\Client;

it('단건 조회 결과와 진행 이력을 매핑한다', function (): void {
    // 실제 응답과 동일하게 XML 디코드를 거쳐 검증한다
    $progress = CargoClearanceProgress::fromArray(Client::decode(<<<'XML'
        <cargCsclPrgsInfoQryRtnVo>
            <tCnt>1</tCnt>
            <ntceInfo/>
            <cargCsclPrgsInfoQryVo>
                <cargMtNo>00ANLU083N59007001</cargMtNo>
                <csclPrgsStts>통관완료</csclPrgsStts>
                <mblNo>MBL123</mblNo>
                <hblNo>HBL456</hblNo>
                <prnm>AUTO PARTS</prnm>
                <etprDt>20260115</etprDt>
                <cntrNo>TCNU1234567</cntrNo>
                <cntrGcnt>2</cntrGcnt>
                <pckGcnt>100</pckGcnt>
                <vydf/>
                <spcnCargCd/>
                <mtTrgtCargYnNm>Y</mtTrgtCargYnNm>
                <rlseDtyPridPassTpcd>N</rlseDtyPridPassTpcd>
                <dclrDelyAdtxYn>Y</dclrDelyAdtxYn>
            </cargCsclPrgsInfoQryVo>
            <cargCsclPrgsInfoDtlQryVo>
                <cargTrcnRelaBsopTpcd>수입신고수리</cargTrcnRelaBsopTpcd>
                <prcsDttm>20260116143000</prcsDttm>
                <shedNm>부산신항 CFS</shedNm>
            </cargCsclPrgsInfoDtlQryVo>
            <cargCsclPrgsInfoDtlQryVo>
                <cargTrcnRelaBsopTpcd>반출신고</cargTrcnRelaBsopTpcd>
                <prcsDttm>20260117090000</prcsDttm>
                <shedNm/>
            </cargCsclPrgsInfoDtlQryVo>
        </cargCsclPrgsInfoQryRtnVo>
        XML));

    expect($progress->isEmpty())->toBeFalse()
        ->and($progress->isList())->toBeFalse()
        ->and($progress->count)->toBe(1)
        ->and($progress->status())->toBe('통관완료');

    $summary = $progress->summary();
    expect($summary->cargoManagementNo)->toBe('00ANLU083N59007001')
        ->and($summary->masterBlNo)->toBe('MBL123')
        ->and($summary->houseBlNo)->toBe('HBL456')
        ->and($summary->containerNo)->toBe('TCNU1234567')
        ->and($summary->containerCount)->toBe(2)
        ->and($summary->packageCount)->toBe(100)
        ->and($summary->voyage)->toBeNull() // 빈 엘리먼트 → null
        ->and($summary->entryDateAt()?->toDateString())->toBe('2026-01-15')
        ->and($summary->field('prnm'))->toBe('AUTO PARTS')
        ->and($summary->specialCargoCode)->toBeNull()
        ->and($summary->managementTargetCargo)->toBe('Y')
        ->and($summary->releaseDutyPenalty)->toBe('N')
        ->and($summary->lateDeclarationSurcharge)->toBe('Y');

    expect($progress->events)->toHaveCount(2)
        ->and($progress->latestEvent()->processType)->toBe('수입신고수리')
        ->and($progress->latestEvent()->processedAtCarbon()?->toDateTimeString())->toBe('2026-01-16 14:30:00')
        ->and($progress->events[1]->shedName)->toBeNull();
});

it('BL 다건 조회 결과를 리스트로 매핑한다', function (): void {
    // HBL/MBL 다건 조회: [N00] 안내 + 요약 N건, 이력 없음
    $progress = CargoClearanceProgress::fromArray(Client::decode(<<<'XML'
        <cargCsclPrgsInfoQryRtnVo>
            <tCnt>2</tCnt>
            <ntceInfo>[N00] 조회 결과가 여러 건입니다.</ntceInfo>
            <cargCsclPrgsInfoQryVo>
                <cargMtNo>CARGO-1</cargMtNo>
            </cargCsclPrgsInfoQryVo>
            <cargCsclPrgsInfoQryVo>
                <cargMtNo>CARGO-2</cargMtNo>
            </cargCsclPrgsInfoQryVo>
        </cargCsclPrgsInfoQryRtnVo>
        XML));

    expect($progress->isList())->toBeTrue()
        ->and($progress->isEmpty())->toBeFalse()
        ->and($progress->count)->toBe(2)
        ->and($progress->summaries)->toHaveCount(2)
        ->and($progress->events)->toBe([])
        ->and($progress->summary()->cargoManagementNo)->toBe('CARGO-1')
        ->and($progress->summaries[1]->cargoManagementNo)->toBe('CARGO-2');
});

it('조회 결과가 없으면 비어 있다', function (): void {
    $progress = CargoClearanceProgress::fromArray(Client::decode(
        '<cargCsclPrgsInfoQryRtnVo><tCnt>0</tCnt><ntceInfo/></cargCsclPrgsInfoQryRtnVo>',
    ));

    expect($progress->isEmpty())->toBeTrue()
        ->and($progress->isList())->toBeFalse()
        ->and($progress->summary())->toBeNull()
        ->and($progress->status())->toBeNull()
        ->and($progress->latestEvent())->toBeNull();
});

it('날짜 형식이 잘못되면 Carbon 대신 null 을 반환한다', function (): void {
    $progress = CargoClearanceProgress::fromArray([
        'cargCsclPrgsInfoQryVo' => ['etprDt' => '2026'],
        'cargCsclPrgsInfoDtlQryVo' => ['prcsDttm' => 'invalid', 'rlbrDttm' => []],
    ]);

    expect($progress->summary()->entryDateAt())->toBeNull()
        ->and($progress->latestEvent()->processedAtCarbon())->toBeNull()
        ->and($progress->latestEvent()->releaseAtCarbon())->toBeNull();
});
