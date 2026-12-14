# 변경 이력

이 프로젝트의 주요 변경사항을 기록한다. 형식은 [Keep a Changelog](https://keepachangelog.com/ko/1.1.0/)를 따르고,
버전은 [유의적 버전](https://semver.org/lang/ko/)을 따른다.

## [Unreleased]

### 추가

- 관세율 기본 조회(API030): `Unipass::tariffRates()->byHsCode()`. HS부호별로 현재 적용 중인 세율구분별 관세율을
  `TariffRateList`로 돌려준다. 세율구분명, 적용기간, 단위당세액(종량세·선택세), 기준가격을 담고, `basic()`·`type()`·`fta()`로
  원하는 세율을 찾는다. 두 번째 인자로 세율구분 하나만 조회할 수 있다.
- 환경변수 `UNIPASS_TARIFF_RATE_KEY`와 설정 키 `unipass.services.tariff_rate`(`cache_ttl` `86400`).
- `unipass:track tariff` 점검 커맨드.

### 업그레이드 안내

- `config/unipass.php`를 앱에 복사해 쓰고 있다면 `services` 배열에 다음 항목을 추가한다.

  ```php
  'tariff_rate' => [
      'key' => env('UNIPASS_TARIFF_RATE_KEY', ''),
      'path' => 'trrtQry/retrieveTrrt',
      'cache_ttl' => 86400,
  ],
  ```

## [5.1.0] - 2026-12-14

### 추가

- 관세환율 정보(API012): `Unipass::exchangeRates()->forImport()` / `forExport()`. 결과는 `ExchangeRateList`이며
  `currency('USD')`로 통화별 환율을 찾는다. 날짜를 생략하면 오늘(한국 시간)을 기준으로 조회한다.
- HS부호(API018): `Unipass::hsCodes()->byCode()` / `byName()`. 세율구분마다 한 행씩 오는 응답을 HS부호별로 묶어
  `HsCodeList`로 돌려준다. `english: true`로 영문 품명을 검색한다.
- 환경변수 `UNIPASS_EXCHANGE_RATE_KEY`, `UNIPASS_HS_CODE_KEY`와 설정 키 `unipass.services.exchange_rate`,
  `unipass.services.hs_code`. 두 API 모두 `cache_ttl`은 `86400`이다.
- `unipass:track rate`, `unipass:track hs` 점검 커맨드.
- 화물통관 진행정보 요약(`CargoClearanceSummary`)에 필드 4개 추가: `specialCargoCode`(특수화물코드),
  `managementTargetCargo`(관리대상화물여부), `releaseDutyPenalty`(반출의무과태료여부),
  `lateDeclarationSurcharge`(신고지연가산세여부).
- 형식이 틀린 입력(10자리가 아닌 HS부호, 잘못된 조회일자)은 API를 호출하기 전에 `InvalidArgumentException`으로 막는다.

### 변경

- **PHP 최소 버전을 8.4로 올렸다** (기존 8.2). PHP 8.4 미만 환경에서는 5.0.x에 머문다.
- 테스트 프레임워크를 PHPUnit 12에서 Pest 5로 바꿨다. CI는 PHP 8.4와 8.5에서 돈다.

### 수정

- 오류 응답(`tCnt = -1`)과 빈 결과(`tCnt = 0`)를 캐시하지 않는다. 일시 장애나 아직 고시되지 않은 데이터가
  TTL 동안 캐시에 남던 문제를 고쳤다.

### 업그레이드 안내

- `vendor:publish`로 `config/unipass.php`를 앱에 복사해 쓰고 있다면 `services` 배열에 다음 항목을 직접 추가해야 한다.
  Laravel의 설정 병합은 최상위 키만 합치므로, 추가하지 않으면 환경변수를 넣어도 "인증키가 설정되지 않았습니다"
  예외가 난다.

  ```php
  'exchange_rate' => [
      'key' => env('UNIPASS_EXCHANGE_RATE_KEY', ''),
      'path' => 'trifFxrtInfoQry/retrieveTrifFxrtInfo',
      'cache_ttl' => 86400,
  ],

  'hs_code' => [
      'key' => env('UNIPASS_HS_CODE_KEY', ''),
      'path' => 'hsSgnQry/searchHsSgn',
      'cache_ttl' => 86400,
  ],
  ```

- `CargoClearanceSummary` 생성자에서 새 인자가 `raw` 앞에 들어갔다. 생성자를 위치 인자로 직접 호출하던 코드는
  `raw:`를 이름 있는 인자로 넘기도록 고친다.

## [5.0.0] - 2026-07-27

첫 릴리즈. 화물통관진행정보(API001), 수출이행 내역(API002), 컨테이너내역(API020), 입항보고(해상, API021)를 지원한다.

[Unreleased]: https://github.com/sejongtf/laravel-unipass/compare/5.1.0...HEAD
[5.1.0]: https://github.com/sejongtf/laravel-unipass/compare/5.0.0...5.1.0
[5.0.0]: https://github.com/sejongtf/laravel-unipass/releases/tag/5.0.0
