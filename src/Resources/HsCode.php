<?php

declare(strict_types=1);

namespace Sejongtf\LaravelUnipass\Resources;

use InvalidArgumentException;
use Sejongtf\LaravelUnipass\DataObjects\HsCodeList;

/**
 * HS부호(API018). HS부호 또는 품명으로 품명·단위·세율구분별 세율 조회.
 *
 * $english 는 검색 언어와 응답 품명 언어를 함께 정한다(koenTp 1: 한글, 2: 영문).
 */
final class HsCode extends Resource
{
    /**
     * HS부호 10자리로 조회. '8471.30-0000' 처럼 구분자가 있어도 숫자만 쓴다.
     */
    public function byCode(string $hsCode, bool $english = false): HsCodeList
    {
        $digits = (string) preg_replace('/\D/', '', $hsCode);

        // UNI-PASS 는 10자리가 아니면 오류 없이 0건을 돌려주므로 미리 막는다
        if (strlen($digits) !== 10) {
            throw new InvalidArgumentException("HS부호는 10자리여야 합니다. (입력: {$hsCode})");
        }

        return $this->search(['hsSgn' => $digits], $english);
    }

    /**
     * 품명 일부로 검색. 영문은 대소문자를 구분하지 않는다.
     */
    public function byName(string $productName, bool $english = false): HsCodeList
    {
        return $this->search(['prnm' => $productName], $english);
    }

    /**
     * @param  array<string, string>  $params  hsSgn 또는 prnm (동시 입력 불가)
     */
    private function search(array $params, bool $english): HsCodeList
    {
        return HsCodeList::fromArray($this->call($params + ['koenTp' => $english ? '2' : '1']));
    }
}
