<?php

declare(strict_types=1);

namespace Sejongtf\LaravelUnipass\Support;

use InvalidArgumentException;

/**
 * 요청 파라미터 정규화 헬퍼. UNI-PASS 가 오류 없이 0건을 돌려주는 잘못된 입력을 호출 전에 막는다.
 */
final class Normalize
{
    /**
     * HS부호를 10자리 숫자로 맞춘다. '8471.30-0000' 처럼 구분자가 있어도 숫자만 쓴다.
     *
     * @throws \InvalidArgumentException 10자리가 아닐 때
     */
    public static function hsCode(string $hsCode): string
    {
        $digits = (string) preg_replace('/\D/', '', $hsCode);

        if (strlen($digits) !== 10) {
            throw new InvalidArgumentException("HS부호는 10자리여야 합니다. (입력: {$hsCode})");
        }

        return $digits;
    }
}
