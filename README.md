# sejongtf/laravel-unipass

[![tests](https://github.com/sejongtf/laravel-unipass/actions/workflows/tests.yml/badge.svg)](https://github.com/sejongtf/laravel-unipass/actions/workflows/tests.yml)

관세청 **UNI-PASS 공개 API**를 Laravel에서 쓰기 위한 패키지. 응답 XML을 타입이 있는 객체로 변환하고,
UNI-PASS의 오류 응답을 예외로 바꿔 준다.

| 메서드 | API | 용도 |
| --- | --- | --- |
| `cargoClearance()` | API001 화물통관 진행정보 | **수입** 통관 진행상태·이력 |
| `exportFulfillment()` | API002 수출신고번호별 수출이행 내역 | **수출** 이행·선적 여부 |
| `seaArrivalReport()` | API021 입항보고내역(해상) | 해상 입항 정보 |
| `containers()` | API020 컨테이너내역 | 컨테이너번호·규격·봉인번호 |
| `exchangeRates()` | API012 관세환율 정보 | 주간 고시 관세환율 (수입·수출) |
| `hsCodes()` | API018 HS부호 | 품명·단위·세율구분별 세율 |
| `tariffRates()` | API030 관세율 기본 조회 | 세율구분별 관세율·적용기간·종량세 |

> 수입 화물은 API001, 수출 화물은 API002로 조회한다. 둘은 서로 다른 서비스이며 인증키도 따로 받는다.

## 요구사항

- PHP 8.4 이상 (`ext-json`, `ext-simplexml`)
- Laravel 13 (`illuminate/*` ^13.0)

## 설치

```bash
composer require sejongtf/laravel-unipass
```

서비스 프로바이더는 패키지 자동 발견(auto-discovery)으로 등록된다. 설정 파일을 앱에 복사하려면(선택):

```bash
php artisan vendor:publish --tag=unipass-config
```

설정 파일을 복사했다면 패키지를 업데이트할 때 새 API의 항목이 자동으로 추가되지 않는다. Laravel은 설정의 최상위 키만
병합하므로 복사한 파일의 `services` 배열이 패키지 기본값을 통째로 대신한다. 새 버전에서 API가 추가되면
[CHANGELOG](CHANGELOG.md)의 업그레이드 안내를 보고 `services`에 항목을 직접 추가한다. 항목이 없으면 환경변수를 넣어도
"인증키가 설정되지 않았습니다" 예외가 난다.

## 설정

UNI-PASS는 **API마다 별도의 인증키(`crkyCn`)를 발급**한다. 사용하는 API의 키만 `.env`에 넣으면 된다.
인증키는 UNI-PASS 포털 `My메뉴 > 서비스관리 > OpenAPI 사용관리`에서 API별로 신청한다.

```dotenv
UNIPASS_CARGO_CLEARANCE_KEY=      # API001 화물통관 진행정보 (수입)
UNIPASS_EXPORT_FULFILLMENT_KEY=   # API002 수출이행 내역 (수출)
UNIPASS_SEA_ARRIVAL_REPORT_KEY=   # API021 입항보고내역(해상)
UNIPASS_CONTAINER_KEY=            # API020 컨테이너내역
UNIPASS_EXCHANGE_RATE_KEY=        # API012 관세환율 정보
UNIPASS_HS_CODE_KEY=              # API018 HS부호
UNIPASS_TARIFF_RATE_KEY=          # API030 관세율 기본 조회
```

선택 항목:

| 환경변수 | 기본값 | 설명 |
| --- | --- | --- |
| `UNIPASS_BASE_URL` | `https://unipass.customs.go.kr:38010/ext/rest` | 테스트 환경은 `https://tunipass.customs.go.kr:38010/ext/rest` |
| `UNIPASS_TIMEOUT` | `15` | HTTP 타임아웃(초) |
| `UNIPASS_CACHE_STORE` | 앱 기본 캐시 | 응답 캐시에 쓸 캐시 스토어 |
| `UNIPASS_CACHE_PREFIX` | `unipass:` | 캐시 키 접두사 |

> **관세청 이용 조건**
> - IP 주소로는 호출할 수 없고 **도메인명으로만** 호출해야 한다.
> - **TLS 1.2 이상**이 필요하다.
> - 화물통관 진행정보(API001)는 데이터 보관주기 정책에 따라 **최근 3년 이내** 데이터만 조회된다(2023-06-17부터 적용).

## 사용법

파사드(`Unipass`), `unipass()` 헬퍼, 의존성 주입(`Sejongtf\LaravelUnipass\Unipass`) 중 편한 방법을 쓰면 된다.

### 수입 화물 통관 진행정보 (API001)

```php
use Sejongtf\LaravelUnipass\Facades\Unipass;

$cargo = Unipass::cargoClearance()->byCargoNo('00ANLU083N59007001');   // 화물관리번호
$cargo = Unipass::cargoClearance()->byHouseBl('605118340404', 2026);   // House B/L + 입항년도
$cargo = Unipass::cargoClearance()->byMasterBl('MAEU123456789', 2026); // Master B/L + 입항년도

$cargo->status();                     // 통관진행상태 (예: 수입신고수리)
$cargo->summary()?->containerNo;      // 컨테이너번호
$cargo->summary()?->entryDateAt();    // 입항일자 (Carbon)
$cargo->latestEvent()?->processType;  // 가장 최근 처리구분

foreach ($cargo->events as $event) {
    $event->processType;          // 처리구분 (예: 반출신고)
    $event->shedName;             // 장치장명
    $event->processedAtCarbon();  // 처리일시 (Carbon)
}
```

B/L 번호로 조회했을 때 여러 화물이 걸리면 **목록 응답**이 온다. 이때는 진행이력(`events`)이 비어 있으므로,
각 화물관리번호로 다시 조회해야 상세를 얻을 수 있다.

```php
if ($cargo->isList()) {
    foreach ($cargo->summaries as $summary) {
        $detail = Unipass::cargoClearance()->byCargoNo($summary->cargoManagementNo);
    }
}
```

### 수출이행 내역 (API002)

```php
$export = Unipass::exportFulfillment()->byDeclarationNo('15210100057248'); // 수출신고번호
$export = Unipass::exportFulfillment()->byBl('SJBL0389056');               // B/L 번호

$export->isCompleted();             // 선적완료 여부
$export->summary?->exporterName;    // 수출자상호

foreach ($export->shipments as $shipment) {  // 분할선적 / B/L별 이행 내역
    $shipment->blNo;
    $shipment->departureDate;       // 출항일자 (YYYYMMDD)
}
```

### 입항보고내역 — 해상 (API021)

```php
$arrival = Unipass::seaArrivalReport()->byCallSign('3FBO6');           // 선박호출부호
$arrival = Unipass::seaArrivalReport()->bySubmissionNo('16SRDJA0023'); // 입출항제출번호

$arrival->first()?->vesselName;
$arrival->first()?->arrivalAtCarbon();  // 입항일시 (Carbon)

foreach ($arrival->reports as $report) { /* ... */ }
```

### 컨테이너내역 (API020)

```php
$list = Unipass::containers()->byCargoNo('00ANLU083N59007001');

foreach ($list->containers as $container) {
    $container->number;        // 컨테이너번호
    $container->sizeTypeCode;  // 규격코드 (예: 45GP)
    $container->sealNumbers;   // 봉인번호 목록
}
```

### 관세환율 (API012)

관세환율은 주 단위(일요일 시작)로 고시된다. 조회일자가 속한 주의 환율이 오며, 날짜를 생략하면 오늘(한국 시간) 기준이다.

```php
$rates = Unipass::exchangeRates()->forImport();              // 수입, 오늘
$rates = Unipass::exchangeRates()->forExport('2026-12-11');  // 수출, 'Ymd'·'Y-m-d'·DateTimeInterface 모두 가능

$usd = $rates->currency('USD');
$usd?->rate;              // '1329.32' — 1통화단위당 원화 (엔화도 100엔이 아닌 1엔 기준)
$usd?->appliesFromAt();   // 적용개시일 (Carbon)

foreach ($rates->rates as $rate) { $rate->currencyCode; $rate->currencyName; }
```

아직 고시되지 않은 날짜(다음 주 이후)는 빈 결과가 온다.

### HS부호 (API018)

HS부호는 **10자리**로만 조회된다(`8471.30-0000`처럼 구분자가 있어도 된다). 품명은 일부만 넣어도 검색된다.
`english: true`로 조회하면 영문 품명으로 검색하고 영문 품명을 돌려준다.

```php
$hs = Unipass::hsCodes()->byCode('8471300000');
$hs = Unipass::hsCodes()->byName('휴대용');
$hs = Unipass::hsCodes()->byName('portable', english: true);

$item = $hs->first();
$item?->name();          // 품명
$item?->basicRate();     // 기본세율(A), %
$item?->rate('FUS1');    // 세율구분별 세율 (예: 한-미 FTA)
$item?->rates;           // ['A' => '8', 'C' => '0', 'FUS1' => '0', ...]

foreach ($hs->codes as $code) { $code->code; $code->quantityUnit; $code->weightUnit; }
```

UNI-PASS는 한 HS부호를 세율구분마다 한 행씩 돌려준다. 패키지는 이 행들을 HS부호 단위로 묶어 `codes`에 담는다.
`count`(`tCnt`)는 묶기 전의 행 수다.

### 관세율 기본 조회 (API030)

HS부호(10자리)별로 **현재 적용 중인** 세율구분별 관세율을 조회한다. 과거 날짜 기준으로는 조회할 수 없다.
HS부호(API018)보다 자세해서 세율구분명, 적용기간, 단위당세액(종량세·선택세), 기준가격까지 온다.

```php
$rates = Unipass::tariffRates()->byHsCode('0703.20-1000');
$rates = Unipass::tariffRates()->byHsCode('8471300000', 'FUS1');  // 세율구분 하나만

$rates->basic()?->rate;              // 기본세율(A), %
$w2 = $rates->type('W2');            // 세율구분코드로 찾기
$w2?->typeName;                      // '농림축산물양허관세(미추천)'
$w2?->rate;                          // '360' (%)
$w2?->amountPerUnit;                 // '1800' — 단위당세액(원). 종량세·선택세에만 있다
$w2?->appliesUntilAt();              // 적용종료일 (Carbon)

foreach ($rates->fta() as $fta) {    // FTA 협정세율(세율구분 F…)만
    $fta->typeCode;                  // 'FUS1'
    $fta->rate;
}
```

결과가 없으면 `ntceInfo`에 "조회된 관세율 정보가 없습니다." 안내가 오지만 오류가 아니므로 `isEmpty()`로 확인한다.

### 결과 객체 공통 사항

- `isEmpty()`로 조회 결과가 없는지 확인한다. 결과가 없는 것은 예외가 아니다.
- 날짜·시각 필드는 UNI-PASS 원본 문자열(`YYYYMMDD`, `YYYYMMDDHHMMSS`)이며, `...Carbon()`/`...At()`
  메서드가 있는 필드는 `Carbon`으로도 받을 수 있다.
- 패키지가 매핑하지 않은 필드는 원본 배열 `->raw`로 접근한다. 화물통관 요약은 `field('원본필드명')`도 지원한다.

```php
$cargo->summary()?->field('prgsStts');
$cargo->raw['tCnt'];
```

### 오류 처리

인증키 미설정, 잘못된 인증키·파라미터, HTTP 실패, XML 해석 실패는 모두
`Sejongtf\LaravelUnipass\Exceptions\UnipassException`으로 던져진다. 메시지는 UNI-PASS가 돌려준 한글 안내문을 그대로 쓴다.
형식이 틀린 입력(10자리가 아닌 HS부호, 잘못된 조회일자)은 API를 호출하기 전에 `InvalidArgumentException`으로 막는다.

```php
use Sejongtf\LaravelUnipass\Exceptions\UnipassException;

try {
    $cargo = Unipass::cargoClearance()->byCargoNo($no);
} catch (UnipassException $e) {
    report($e);
}
```

### 아직 지원하지 않는 API 호출

UNI-PASS는 52종의 API(API001~API053, API041은 결번)를 제공한다. 패키지가 감싸지 않은 API도 전송 클라이언트로 직접 호출할 수 있다.
이때는 인증키(`crkyCn`)를 직접 넣어야 하며, 디코드된 배열이 반환된다.

```php
$data = Unipass::client()->get('someQry/retrieveSome', [
    'crkyCn' => config('services.unipass.some_key'),
    'foo' => 'bar',
]);
```

## 점검 커맨드

설정이 맞는지, 특정 화물이 어떻게 조회되는지 터미널에서 바로 확인할 수 있다.

```bash
php artisan unipass:track cargo     <화물관리번호>
php artisan unipass:track cargo     <HBL> --by=hbl --year=2026     # --by=mbl 도 가능
php artisan unipass:track export    <B/L>                          # --by=declaration: 수출신고번호
php artisan unipass:track arrival   <선박호출부호>                 # --by=submission: 입출항제출번호
php artisan unipass:track container <화물관리번호>
php artisan unipass:track rate      <통화부호|all>                 # --by=export, --date=YYYYMMDD
php artisan unipass:track hs        <HS부호>                       # --by=name: 품명 검색, --english: 영문
php artisan unipass:track tariff    <HS부호>                       # --type=FUS1: 세율구분 하나만
```

결과는 표로 출력된다. 인증·파라미터 오류가 나면 0이 아닌 종료코드로 끝난다.

## 캐시

서비스별 `cache_ttl`(초)로 응답 캐시를 정한다. 기본값은 다음과 같다.

| 서비스 | 기본 `cache_ttl` | 이유 |
| --- | --- | --- |
| 화물통관·수출이행·입항보고·컨테이너 | `0` (캐시 안 함) | 진행상태가 수시로 바뀐다 |
| 관세환율·HS부호·관세율 | `86400` (1일) | 주 단위·연 단위로 바뀌는 기준 정보다 |

오류 응답과 빈 결과는 캐시하지 않는다. 기본값을 바꾸려면 설정 파일을 퍼블리시한 뒤 수정한다.

```php
// config/unipass.php
'services' => [
    'container' => [
        // ...
        'cache_ttl' => 600,
    ],
],
```

## 기여

개발 환경 구성, 테스트, 새 API 추가 방법은 [CONTRIBUTING.md](CONTRIBUTING.md)를 참고한다.

## 라이선스

[MIT](LICENSE)
