<?php

declare(strict_types=1);

namespace Sejongtf\LaravelUnipass\DataObjects;

use Sejongtf\LaravelUnipass\Support\Xml;

/**
 * 관세환율 정보(API012) 응답(trifFxrtInfoQryRtnVo) 파싱 결과.
 * 조회일자가 속한 주에 적용되는 통화별 환율 목록이다.
 */
final class ExchangeRateList
{
    /**
     * @param  array<int, ExchangeRateItem>  $rates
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
            ExchangeRateItem::fromArray(...),
            Xml::listOf($data, 'trifFxrtInfoQryRsltVo'),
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
     * 통화부호(예: USD)로 환율을 찾는다. 대소문자는 구분하지 않는다.
     */
    public function currency(string $currencyCode): ?ExchangeRateItem
    {
        $currencyCode = strtoupper(trim($currencyCode));

        foreach ($this->rates as $rate) {
            if ($rate->currencyCode === $currencyCode) {
                return $rate;
            }
        }

        return null;
    }
}
