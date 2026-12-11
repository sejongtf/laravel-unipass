<?php

declare(strict_types=1);

namespace Sejongtf\LaravelUnipass\DataObjects;

use Illuminate\Support\Carbon;
use Sejongtf\LaravelUnipass\Support\Xml;

/**
 * 관세환율 정보(API012) 한 건(trifFxrtInfoQryRsltVo).
 */
final class ExchangeRateItem
{
    public function __construct(
        public readonly ?string $currencyCode,  // currSgn 통화부호 (예: USD)
        public readonly ?string $currencyName,  // mtryUtNm 화폐단위명 (예: US Dollar)
        public readonly ?string $countryCode,   // cntySgn 국가부호 (유로는 EU)
        public readonly ?string $rate,          // fxrt 환율. 1통화단위당 원화 (엔화도 1엔 기준)
        public readonly ?string $appliesFrom,   // aplyBgnDt 적용개시일자 (YYYYMMDD, 주 단위 고시)
        public readonly ?string $tradeType,     // imexTp 수출입구분 (1: 수출, 2: 수입)
        public readonly array $raw = [],
    ) {
    }

    public static function fromArray(array $row): self
    {
        return new self(
            currencyCode: Xml::scalar($row, 'currSgn'),
            currencyName: Xml::scalar($row, 'mtryUtNm'),
            countryCode: Xml::scalar($row, 'cntySgn'),
            rate: Xml::scalar($row, 'fxrt'),
            appliesFrom: Xml::scalar($row, 'aplyBgnDt'),
            tradeType: Xml::scalar($row, 'imexTp'),
            raw: $row,
        );
    }

    /**
     * 적용개시일자(aplyBgnDt, YYYYMMDD)를 Carbon 으로 변환.
     */
    public function appliesFromAt(): ?Carbon
    {
        if ($this->appliesFrom === null || strlen($this->appliesFrom) !== 8) {
            return null;
        }

        return Carbon::createFromFormat('Ymd', $this->appliesFrom)->startOfDay();
    }

    /**
     * 수입 환율인지 여부.
     */
    public function isImport(): bool
    {
        return $this->tradeType === '2';
    }
}
