<?php

declare(strict_types=1);

namespace Sejongtf\LaravelUnipass\DataObjects;

use Sejongtf\LaravelUnipass\Support\Xml;

/**
 * HS부호(API018) 응답(hsSgnSrchRtnVo) 파싱 결과.
 *
 * 원본은 HS부호 × 세율구분마다 한 행이라 tCnt 는 HS부호 수가 아니라 행 수다.
 * codes 는 HS부호별로 묶은 결과이며 응답 순서를 유지한다.
 */
final class HsCodeList
{
    /**
     * @param  array<int, HsCodeItem>  $codes
     */
    public function __construct(
        public readonly array $codes,
        public readonly int $count,
        public readonly ?string $notice,
        public readonly array $raw = [],
    ) {
    }

    public static function fromArray(array $data): self
    {
        $groups = [];

        foreach (Xml::listOf($data, 'hsSgnSrchRsltVo') as $row) {
            $groups[Xml::scalar($row, 'hsSgn') ?? ''][] = $row;
        }

        return new self(
            array_values(array_map(HsCodeItem::fromArray(...), $groups)),
            (int) (Xml::scalar($data, 'tCnt') ?? 0),
            Xml::scalar($data, 'ntceInfo'),
            $data,
        );
    }

    public function isEmpty(): bool
    {
        return $this->codes === [];
    }

    public function first(): ?HsCodeItem
    {
        return $this->codes[0] ?? null;
    }

    /**
     * HS부호(10자리)로 찾는다.
     */
    public function code(string $hsCode): ?HsCodeItem
    {
        foreach ($this->codes as $item) {
            if ($item->code === $hsCode) {
                return $item;
            }
        }

        return null;
    }
}
