<?php

declare(strict_types=1);

namespace Sejongtf\LaravelUnipass\DataObjects;

use Illuminate\Support\Carbon;
use Sejongtf\LaravelUnipass\Support\Xml;

/**
 * 관세율 기본 조회(API030) 한 건(trrtQryRsltVo). HS부호 한 개의 세율구분 하나.
 */
final class TariffRateItem
{
    public function __construct(
        public readonly ?string $hsCode,         // hsSgn HS부호 (10자리)
        public readonly ?string $typeCode,       // trrtTpcd 세율구분코드 (예: A, C, FUS1)
        public readonly ?string $typeName,       // trrtTpNm 세율구분명 (예: 기본세율, WTO협정세율)
        public readonly ?string $rate,           // trrt 세율 (%)
        public readonly ?string $amountPerUnit,  // prutXamt 단위당세액 (종량세·선택세, 원)
        public readonly ?string $basePrice,      // basePrc 기준가격 (가격기준 특별긴급관세 등)
        public readonly ?string $appliesFrom,    // aplyStrtDt 적용시작일자 (YYYYMMDD)
        public readonly ?string $appliesUntil,   // aplyEndDt 적용종료일자 (YYYYMMDD)
        public readonly array $raw = [],
    ) {
    }

    public static function fromArray(array $row): self
    {
        return new self(
            hsCode: Xml::scalar($row, 'hsSgn'),
            typeCode: Xml::scalar($row, 'trrtTpcd'),
            typeName: Xml::scalar($row, 'trrtTpNm'),
            rate: Xml::scalar($row, 'trrt'),
            amountPerUnit: Xml::scalar($row, 'prutXamt'),
            basePrice: Xml::scalar($row, 'basePrc'),
            appliesFrom: Xml::scalar($row, 'aplyStrtDt'),
            appliesUntil: Xml::scalar($row, 'aplyEndDt'),
            raw: $row,
        );
    }

    /**
     * 적용시작일자를 Carbon 으로 변환.
     */
    public function appliesFromAt(): ?Carbon
    {
        return self::date($this->appliesFrom);
    }

    /**
     * 적용종료일자를 Carbon 으로 변환.
     */
    public function appliesUntilAt(): ?Carbon
    {
        return self::date($this->appliesUntil);
    }

    /**
     * FTA 협정세율인지 여부(세율구분코드가 F 로 시작).
     */
    public function isFta(): bool
    {
        return $this->typeCode !== null && str_starts_with($this->typeCode, 'F');
    }

    private static function date(?string $value): ?Carbon
    {
        if ($value === null || strlen($value) !== 8) {
            return null;
        }

        return Carbon::createFromFormat('Ymd', $value)->startOfDay();
    }
}
