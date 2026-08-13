<?php

declare(strict_types=1);

use Sejongtf\LaravelUnipass\DataObjects\SeaArrivalReportList;
use Sejongtf\LaravelUnipass\Http\Client;

it('단건 입항보고를 리스트로 정규화한다', function (): void {
    $list = SeaArrivalReportList::fromArray(Client::decode(<<<'XML'
        <etprRprtQryBrkdQryRtnVo>
            <tCnt>1</tCnt>
            <ntceInfo/>
            <etprRprtQryBrkdQryVo>
                <cstmSgn>020</cstmSgn>
                <mrn>16SRDJA0023</mrn>
                <shipFlgtNm>HANJIN BUSAN</shipFlgtNm>
                <etprDttm>20260120063000</etprDttm>
                <alCrmbPecnt>21</alCrmbPecnt>
                <alPsngPecnt/>
            </etprRprtQryBrkdQryVo>
        </etprRprtQryBrkdQryRtnVo>
        XML));

    expect($list->isEmpty())->toBeFalse()
        ->and($list->count)->toBe(1)
        ->and($list->reports)->toHaveCount(1);

    $report = $list->first();
    expect($report->vesselName)->toBe('HANJIN BUSAN')
        ->and($report->mrn)->toBe('16SRDJA0023')
        ->and($report->crewCount)->toBe(21)
        ->and($report->passengerCount)->toBeNull() // 빈 엘리먼트 → null
        ->and($report->arrivalAtCarbon()?->toDateTimeString())->toBe('2026-01-20 06:30:00');
});

it('조회 결과가 없으면 비어 있다', function (): void {
    $list = SeaArrivalReportList::fromArray(Client::decode(
        '<etprRprtQryBrkdQryRtnVo><tCnt>0</tCnt><ntceInfo/></etprRprtQryBrkdQryRtnVo>',
    ));

    expect($list->isEmpty())->toBeTrue()
        ->and($list->first())->toBeNull();
});

it('입항일시 형식이 잘못되면 Carbon 대신 null 을 반환한다', function (): void {
    $list = SeaArrivalReportList::fromArray([
        'etprRprtQryBrkdQryVo' => ['etprDttm' => '2026'],
    ]);

    expect($list->first()->arrivalAtCarbon())->toBeNull();
});
