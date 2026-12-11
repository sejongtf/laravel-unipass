# 기여 안내

이 문서는 패키지 자체를 고치거나 새 UNI-PASS API를 추가하려는 개발자를 위한 것이다.
패키지 사용법은 [README.md](README.md)를 본다.

## 개발 환경

- PHP 8.4 이상 (`ext-json`, `ext-simplexml`)
- Composer

```bash
git clone git@github.com:sejongtf/laravel-unipass.git
cd laravel-unipass
composer install
```

이 저장소는 Laravel 앱이 아닌 라이브러리라 `artisan`이 없다. `unipass:track` 커맨드를 직접 돌려 보려면
이 패키지를 path 저장소로 연결한 Laravel 앱에서 실행한다.

```jsonc
// 앱의 composer.json
"repositories": [
    { "type": "path", "url": "../laravel-unipass" }
]
```

## 테스트

테스트는 [Pest](https://pestphp.com) 5로 작성한다.

```bash
composer test                                  # 전체
vendor/bin/pest tests/Http/ClientTest.php      # 파일 하나
vendor/bin/pest --filter "컨테이너"             # 이름으로 거르기
```

테스트는 **실제 UNI-PASS를 호출하지 않는다.**

- **Resource 테스트**: `tests/FakeClient.php`를 주입하고, 리소스가 만든 경로·파라미터·`cache_ttl`을 검증한다.
  서비스 설정은 `tests/Pest.php`의 `unipassService()`·`unipassConfig()` 헬퍼로 만든다.
- **DTO 테스트**: 실제 응답 모양의 XML을 heredoc으로 적고 `Http\Client::decode()`로 디코드한 뒤 `fromArray()`에 넘긴다.
  단건·다건·빈 결과·빈 엘리먼트를 모두 다룬다(아래 "응답 XML의 특성" 참고).
- **전송 계층 테스트**: `Http::fake()`를 쓴다. Laravel 앱이 없으므로 `Facade::setFacadeApplication(new Container)`로
  최소 컨테이너를 붙이고, 캐시는 `tests/FakeCache.php`를 `cache`로 바인딩해 검증한다(`tests/Http/ClientTest.php` 참고).

GitHub Actions(`.github/workflows/tests.yml`)가 `5.x` 브랜치 push와 모든 PR에서 `composer test`를 실행한다.

## 구조

```
config('unipass.services')   서비스 레지스트리: API별 key + path + cache_ttl
        │
Unipass (진입점)
 ├─ cargoClearance() / exportFulfillment() / seaArrivalReport() / containers()
 │       └─> Resources\*     API별 경로·인증키·파라미터 이름·DTO 매핑을 담당
 │               │ call()    인증키(crkyCn) 주입, null·빈 문자열 파라미터 제거
 └─ client() ──> Contracts\Client      순수 전송 계약
                     └─ Http\Client    HTTP GET → XML 디코드 → tCnt=-1 오류 처리 → 선택적 캐시
```

모든 UNI-PASS API는 인증 방식·XML 봉투·오류 표현을 공유한다. 그래서 공통 동작은 `Http\Client` 한 곳에 두고,
API마다 다른 부분(경로, 인증키, 파라미터, 응답 구조)은 Resource와 DTO에 둔다.
Resource는 `Contracts\Client`에만 의존하므로 테스트에서 가짜 클라이언트로 바꿔 끼울 수 있다.

| 디렉터리 | 역할 |
| --- | --- |
| `config/unipass.php` | 기본 URL, 타임아웃, 캐시, 서비스 레지스트리 |
| `src/Unipass.php` | 진입점. 레지스트리에서 서비스를 찾아 Resource를 만든다 |
| `src/Resources/` | API별 조회 메서드 (`Resource` 상속) |
| `src/DataObjects/` | 응답 DTO |
| `src/Http/Client.php` | 전송 구현 |
| `src/Support/Xml.php` | 디코드 결과 정규화 헬퍼 |
| `src/Console/TrackCommand.php` | `unipass:track` 점검 커맨드 |

## 새 API 추가하기

전송 계층(`Http\Client`, `Contracts\Client`)은 건드리지 않는다. 컨테이너내역(API020)이 가장 단순한 예시이니 참고한다.

1. **레지스트리 등록** — `config/unipass.php`의 `services`에 항목을 추가한다.
   ```php
   // API0xx 서비스명
   'some_service' => [
       'key' => env('UNIPASS_SOME_SERVICE_KEY', ''),
       'path' => 'someQry/retrieveSome',
       'cache_ttl' => 0,
   ],
   ```
   통관 진행처럼 자주 바뀌는 데이터는 `cache_ttl`을 `0`으로 둔다. 관세환율·HS부호·선박회사·관세율 같은 기준 정보만 긴 TTL을 준다.
   오류와 빈 결과는 전송 계층이 알아서 캐시하지 않는다.
2. **DTO 작성** — `src/DataObjects/`에 응답 전체를 담는 클래스와(필요하면) 한 건을 담는 클래스를 만든다.
   - 새 DTO는 `final` 클래스, `public readonly` 프로퍼티, 정적 `fromArray()` 생성자.
   - 프로퍼티 이름은 영어로 짓고, 옆에 원본 필드명과 한글 뜻을 주석으로 단다(`// cntrNo 컨테이너번호`).
   - 원본 배열을 `raw`에 보관한다.
   - 결과 객체에는 `isEmpty()`를 둔다.
3. **Resource 작성** — `src/Resources/`에 `Resource`를 상속한 `final` 클래스를 만들고, 조회 방식마다
   `byXxx()` 메서드를 둔다. 메서드는 `$this->call([...])` 결과를 DTO의 `fromArray()`에 넘긴다.
4. **진입점 연결** — `src/Unipass.php`에 Resource를 반환하는 메서드를 추가하고,
   `src/Facades/Unipass.php`의 `@method` 주석도 추가한다.
5. **테스트** — `tests/Resources/ResourceCallTest.php`에 파라미터 매핑을, `tests/DataObjects/`에 DTO 파싱을,
   `tests/UnipassTest.php`에 레지스트리 연결을 검증하는 테스트를 추가한다.
6. **문서** — README의 지원 API 표, 환경변수, 사용 예를 갱신한다. 필요하면 `unipass:track`에도 서비스를 추가한다.

## 응답 XML의 특성

DTO를 만들 때 반드시 알아야 하는 UNI-PASS 응답의 특성이다.

- **오류는 HTTP 상태가 아니라 본문으로 온다.** 모든 오류가 `tCnt = -1`과 `ntceInfo`의 한글 메시지로 표현되며,
  `Http\Client`가 이를 `UnipassException`으로 바꾼다. 단, API001에서 `ntceInfo`가 `[N00]`으로 시작하는 것은
  오류가 아니라 다건(목록) 응답 안내다.
- **빈 엘리먼트(`<vydf/>`)는 빈 배열로 디코드된다.** 스칼라 값은 항상 `Xml::scalar()`로 꺼내 `null`로 정규화한다.
- **반복 엘리먼트는 한 건이면 연관배열, 여러 건이면 리스트로 디코드된다.** 항상 `Xml::listOf()`로 꺼낸다.
- 같은 API라도 조회 방식에 따라 응답 엘리먼트 이름이 다를 수 있다(예: API002의 수출신고번호 조회와 B/L 조회).

## 코드 규칙

- `src/`, `tests/`의 PHP 파일에는 `declare(strict_types=1);`를 둔다.
- 주석, docblock, 예외 메시지, 테스트 이름은 **한국어**로 쓴다.
- 인증키, 실제 화주·화물 정보는 커밋하지 않는다. 테스트 픽스처에는 가짜 번호를 쓴다.

## 커밋과 PR

- 커밋 메시지는 [Conventional Commits](https://www.conventionalcommits.org/ko/) 형식을 따르고 설명은 한국어로 쓴다.
  예: `feat: 관세율 조회(API030) 추가`, `fix: 단건 컨테이너 응답 정규화`
- 기본 브랜치는 `5.x`다. PR은 `5.x`를 대상으로 연다.
- PR을 열기 전에 `composer test`가 통과하는지 확인한다.
