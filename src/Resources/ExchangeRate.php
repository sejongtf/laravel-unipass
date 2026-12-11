<?php

declare(strict_types=1);

namespace Sejongtf\LaravelUnipass\Resources;

use DateTimeInterface;
use Illuminate\Support\Carbon;
use InvalidArgumentException;
use Sejongtf\LaravelUnipass\DataObjects\ExchangeRateList;

/**
 * 관세환율 정보(API012). 조회일자가 속한 주에 적용되는 통화별 관세환율 조회.
 */
final class ExchangeRate extends Resource
{
    /**
     * 수입 관세환율. 날짜를 생략하면 오늘(한국 시간) 기준.
     */
    public function forImport(DateTimeInterface|string|null $date = null): ExchangeRateList
    {
        return $this->query('2', $date);
    }

    /**
     * 수출 관세환율. 날짜를 생략하면 오늘(한국 시간) 기준.
     */
    public function forExport(DateTimeInterface|string|null $date = null): ExchangeRateList
    {
        return $this->query('1', $date);
    }

    /**
     * @param  string  $tradeType  imexTp 수출입구분 (1: 수출, 2: 수입)
     */
    private function query(string $tradeType, DateTimeInterface|string|null $date): ExchangeRateList
    {
        return ExchangeRateList::fromArray($this->call([
            'qryYymmDd' => self::date($date),
            'imexTp' => $tradeType,
        ]));
    }

    /**
     * 조회일자를 YYYYMMDD 로 맞춘다. 문자열은 '2026-12-11' 처럼 구분자가 있어도 된다.
     */
    private static function date(DateTimeInterface|string|null $date): string
    {
        if ($date === null) {
            return Carbon::now('Asia/Seoul')->format('Ymd');
        }

        if ($date instanceof DateTimeInterface) {
            return $date->format('Ymd');
        }

        $digits = (string) preg_replace('/\D/', '', $date);

        if (strlen($digits) !== 8) {
            throw new InvalidArgumentException("조회일자는 YYYYMMDD 형식이어야 합니다. (입력: {$date})");
        }

        return $digits;
    }
}
