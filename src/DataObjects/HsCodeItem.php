<?php

declare(strict_types=1);

namespace Sejongtf\LaravelUnipass\DataObjects;

use Sejongtf\LaravelUnipass\Support\Xml;

/**
 * HS부호(API018) 한 건.
 *
 * 응답은 같은 HS부호를 세율구분(txtpSgn)마다 한 행(hsSgnSrchRsltVo)씩 돌려주므로,
 * 한 HS부호의 행들을 묶어 세율구분 => 세율 맵으로 만든다.
 */
final class HsCodeItem
{
    /**
     * @param  array<string, string|null>  $rates  세율구분(txtpSgn) => 세율(txrt, %). A 는 기본세율, F 로 시작하면 FTA 협정세율
     * @param  array<int, array<string, mixed>>  $raw  이 HS부호에 해당하는 원본 행들
     */
    public function __construct(
        public readonly ?string $code,          // hsSgn HS부호 (10자리)
        public readonly ?string $koreanName,    // korePrnm 한글품명 (한글로 조회했을 때만 채워짐)
        public readonly ?string $englishName,   // englPrnm 영문품명 (영문으로 조회했을 때만 채워짐)
        public readonly ?string $quantityUnit,  // qtyUt 수량단위
        public readonly ?string $weightUnit,    // wghtUt 중량단위
        public readonly array $rates,
        public readonly array $raw = [],
    ) {
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows  같은 HS부호의 원본 행 목록(1건 이상)
     */
    public static function fromArray(array $rows): self
    {
        $first = $rows[0] ?? [];
        $rates = [];

        foreach ($rows as $row) {
            $type = Xml::scalar($row, 'txtpSgn');

            if ($type !== null) {
                $rates[$type] = Xml::scalar($row, 'txrt');
            }
        }

        return new self(
            code: Xml::scalar($first, 'hsSgn'),
            koreanName: Xml::scalar($first, 'korePrnm'),
            englishName: Xml::scalar($first, 'englPrnm'),
            quantityUnit: Xml::scalar($first, 'qtyUt'),
            weightUnit: Xml::scalar($first, 'wghtUt'),
            rates: $rates,
            raw: $rows,
        );
    }

    /**
     * 조회한 언어의 품명.
     */
    public function name(): ?string
    {
        return $this->koreanName ?? $this->englishName;
    }

    /**
     * 세율구분(txtpSgn)별 세율(%). 해당 구분이 없으면 null.
     */
    public function rate(string $type): ?string
    {
        return $this->rates[$type] ?? null;
    }

    /**
     * 기본세율(세율구분 A).
     */
    public function basicRate(): ?string
    {
        return $this->rate('A');
    }
}
