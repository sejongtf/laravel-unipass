<?php

declare(strict_types=1);

namespace Sejongtf\LaravelUnipass\Resources;

use Sejongtf\LaravelUnipass\DataObjects\TariffRateList;
use Sejongtf\LaravelUnipass\Support\Normalize;

/**
 * 관세율 기본 조회(API030). HS부호별로 현재 적용되는 세율구분별 관세율 조회.
 * 날짜를 지정할 수 없고 항상 현재 적용 중인 세율이 온다.
 */
final class TariffRate extends Resource
{
    /**
     * HS부호 10자리로 조회. 세율구분(예: A, C, FUS1)을 주면 그 구분만 조회한다.
     */
    public function byHsCode(string $hsCode, ?string $type = null): TariffRateList
    {
        return TariffRateList::fromArray($this->call([
            'hsSgn' => Normalize::hsCode($hsCode),
            // 소문자로 보내면 오류 없이 0건이 오므로 대문자로 맞춘다
            'trrtTpcd' => $type === null ? null : strtoupper(trim($type)),
        ]));
    }
}
