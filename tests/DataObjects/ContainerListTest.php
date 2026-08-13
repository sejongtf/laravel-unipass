<?php

declare(strict_types=1);

use Sejongtf\LaravelUnipass\DataObjects\ContainerList;
use Sejongtf\LaravelUnipass\Http\Client;

it('컨테이너와 봉인번호를 매핑한다', function (): void {
    $list = ContainerList::fromArray(Client::decode(<<<'XML'
        <cntrQryBrkdQryRtnVo>
            <tCnt>2</tCnt>
            <ntceInfo/>
            <cntrQryBrkdQryVo>
                <cntrNo>TCNU1234567</cntrNo>
                <cntrStszCd>45GP</cntrStszCd>
                <cntrSelgNo1>SEAL-1</cntrSelgNo1>
                <cntrSelgNo2>SEAL-2</cntrSelgNo2>
                <cntrSelgNo3/>
            </cntrQryBrkdQryVo>
            <cntrQryBrkdQryVo>
                <cntrNo>TCNU7654321</cntrNo>
                <cntrStszCd>22GP</cntrStszCd>
                <cntrSelgNo1/>
                <cntrSelgNo2/>
                <cntrSelgNo3/>
            </cntrQryBrkdQryVo>
        </cntrQryBrkdQryRtnVo>
        XML));

    expect($list->isEmpty())->toBeFalse()
        ->and($list->count)->toBe(2)
        ->and($list->containers)->toHaveCount(2);

    expect($list->containers[0]->number)->toBe('TCNU1234567')
        ->and($list->containers[0]->sizeTypeCode)->toBe('45GP')
        ->and($list->containers[0]->sealNumbers)->toBe(['SEAL-1', 'SEAL-2'])
        // 봉인번호가 모두 빈 엘리먼트면 빈 리스트
        ->and($list->containers[1]->sealNumbers)->toBe([]);
});

it('단건 컨테이너를 리스트로 정규화한다', function (): void {
    $list = ContainerList::fromArray(Client::decode(<<<'XML'
        <cntrQryBrkdQryRtnVo>
            <tCnt>1</tCnt>
            <cntrQryBrkdQryVo>
                <cntrNo>TCNU1234567</cntrNo>
            </cntrQryBrkdQryVo>
        </cntrQryBrkdQryRtnVo>
        XML));

    expect($list->containers)->toHaveCount(1)
        ->and($list->containers[0]->number)->toBe('TCNU1234567');
});

it('조회 결과가 없으면 비어 있다', function (): void {
    $list = ContainerList::fromArray(Client::decode(
        '<cntrQryBrkdQryRtnVo><tCnt>0</tCnt><ntceInfo/></cntrQryBrkdQryRtnVo>',
    ));

    expect($list->isEmpty())->toBeTrue();
});
