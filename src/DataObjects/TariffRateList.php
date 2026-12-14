<?php

declare(strict_types=1);

namespace Sejongtf\LaravelUnipass\DataObjects;

use Sejongtf\LaravelUnipass\Support\Xml;

/**
 * 관세율 기본 조회(API030) 응답(trrtQryRtnVo) 파싱 결과.
 * 결과가 없으면 tCnt = 0 과 함께 ntceInfo 에 안내문이 온다(오류 아님).
 */
final class TariffRateList
{
    /**
     * @param  array<int, TariffRateItem>  $rates
     */
    public function __construct(
        public readonly array $rates,
        public readonly int $count,
        public readonly ?string $notice,
        public readonly array $raw = [],
    ) {
    }

    public static function fromArray(array $data): self
    {
        $rates = array_map(
            TariffRateItem::fromArray(...),
            Xml::listOf($data, 'trrtQryRsltVo'),
        );

        return new self(
            $rates,
            (int) (Xml::scalar($data, 'tCnt') ?? 0),
            Xml::scalar($data, 'ntceInfo'),
            $data,
        );
    }

    public function isEmpty(): bool
    {
        return $this->rates === [];
    }

    /**
     * 세율구분코드(예: A, C, FUS1)로 찾는다. 대소문자는 구분하지 않는다.
     */
    public function type(string $typeCode): ?TariffRateItem
    {
        $typeCode = strtoupper(trim($typeCode));

        foreach ($this->rates as $rate) {
            if ($rate->typeCode === $typeCode) {
                return $rate;
            }
        }

        return null;
    }

    /**
     * 기본세율(세율구분 A).
     */
    public function basic(): ?TariffRateItem
    {
        return $this->type('A');
    }

    /**
     * FTA 협정세율만.
     *
     * @return array<int, TariffRateItem>
     */
    public function fta(): array
    {
        return array_values(array_filter($this->rates, static fn (TariffRateItem $rate) => $rate->isFta()));
    }
}
