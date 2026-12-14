# AGENTS.md

코딩 에이전트가 이 저장소에서 작업할 때 따라야 할 지침이다. 사람을 위한 설명은 [README.md](README.md)(사용법)와
[CONTRIBUTING.md](CONTRIBUTING.md)(개발 절차)에 있다. 여기에는 에이전트가 놓치기 쉬운 규칙과 함정만 적는다.

## 개요

관세청 UNI-PASS 공개 API를 감싸는 Laravel **패키지**(앱이 아님). PHP >= 8.4, `illuminate/*` ^13.0, 테스트는 Pest 5.
UNI-PASS의 52개 API(API001~API053, API041 결번) 중 7개를 지원한다: API001 화물통관진행정보(수입), API002 수출이행 내역(수출),
API012 관세환율, API018 HS부호, API020 컨테이너내역, API021 입항보고(해상), API030 관세율 기본 조회.

## 명령

```bash
composer install
composer test                                # 전체 테스트
vendor/bin/pest tests/Http/ClientTest.php    # 파일 하나
vendor/bin/pest --filter "이름"               # 테스트 하나
```

`artisan`이 없으므로 `unipass:track` 커맨드는 이 저장소에서 실행할 수 없다. 변경을 검증할 때는 테스트로 확인한다.

## 반드시 지킬 것

- **주석, docblock, 예외 메시지, 테스트 이름은 한국어로 쓴다.**
- `src/`, `tests/`의 PHP 파일에는 `declare(strict_types=1);`를 둔다.
- **테스트에서 실제 UNI-PASS를 호출하지 않는다.** Resource는 `tests/FakeClient.php`를 주입하고, 전송 계층은 `Http::fake()`를 쓴다.
  `Http` 파사드는 `Facade::setFacadeApplication(new Container)`로 최소 컨테이너를 붙여야 동작한다(`tests/Http/ClientTest.php`).
- 인증키나 실제 화물·화주 정보를 코드, 테스트, 문서에 넣지 않는다.
- 커밋 메시지는 Conventional Commits 형식에 한국어 설명을 쓴다(예: `feat: 관세율 조회(API030) 추가`). 기본 브랜치는 `5.x`.

## 구조

```
config('unipass.services')   서비스 레지스트리: API별 key + path + cache_ttl
        │
Unipass (src/Unipass.php, 진입점)
 ├─ cargoClearance() / exportFulfillment() / seaArrivalReport() / containers()
 │       └─> Resources\*   API별 경로·인증키·파라미터 이름·DTO 매핑
 │               │ call()  crkyCn 주입, null·'' 파라미터 제거, 키 미설정 시 UnipassException
 └─ client() ──> Contracts\Client   순수 전송 계약
                     └─ Http\Client: HTTP GET → XML 디코드 → tCnt=-1 오류 → 선택적 캐시
```

- **새 API 추가**는 레지스트리 항목 + Resource + DTO + `Unipass` 메서드 + 파사드 `@method` + 테스트로 끝난다.
  절차는 CONTRIBUTING.md의 "새 API 추가하기"를 따른다. **전송 계층(`Http\Client`, `Contracts\Client`)은 바꾸지 않는다.**
- Resource는 `Contracts\Client`에만 의존한다. `Http\Client`나 `Http` 파사드에 직접 의존하게 만들지 않는다.
- 인증키는 API마다 따로 발급되며 `UNIPASS_*_KEY` 환경변수로 받는다. `crkyCn`은 `Resource::call()`만 주입한다.
- `UnipassServiceProvider`가 `Contracts\Client`(`unipass.client`)와 `Unipass`(`unipass`)를 싱글턴으로 등록한다.
  파사드 `Facades\Unipass`와 헬퍼 `unipass()`(`src/helpers.php`, composer `files` 자동로드)로 접근한다.

## UNI-PASS 응답의 함정

`Support\Xml`과 `Http\Client`에 반영되어 있다. DTO를 만들거나 고칠 때 반드시 고려한다.

- 응답은 XML이며 SimpleXML → JSON 왕복으로 배열이 된다(`Http\Client::decode()`).
- **오류는 HTTP 200에 `tCnt = -1`, `ntceInfo`의 한글 메시지로 온다.** `Http\Client::errorMessage()`가 `UnipassException`으로 바꾼다.
  예외: API001에서 `ntceInfo`가 `[N00]`으로 시작하면 오류가 아니라 다건(목록) 응답이다(`CargoClearanceProgress::isList()`).
- **빈 엘리먼트는 빈 배열로 디코드된다.** 스칼라는 배열 인덱스로 직접 읽지 말고 항상 `Xml::scalar()`로 읽는다.
- **반복 엘리먼트는 단건이면 연관배열, 다건이면 리스트다.** 항상 `Xml::listOf()`로 읽는다.
  DTO 테스트에는 단건·다건·빈 결과 케이스를 모두 넣는다.
- 같은 API라도 조회 방식에 따라 응답 엘리먼트 이름이 다를 수 있다(API002: 수출신고번호 조회 vs B/L 조회).

## DTO 규칙

- 새 DTO는 `final` 클래스, `public readonly` 프로퍼티, 정적 `fromArray()`로 생성한다.
- 프로퍼티 이름은 영어, 옆에 원본 필드명과 한글 뜻을 주석으로 단다(`// cntrNo 컨테이너번호`).
- 원본 배열을 `raw`에 보관해 매핑하지 않은 필드도 꺼낼 수 있게 한다.
- 날짜는 원본 문자열(`YYYYMMDD`, `YYYYMMDDHHMMSS`)로 두고, 필요하면 Carbon 변환 메서드를 따로 둔다.
- 결과 객체에는 `isEmpty()`를 둔다. 빈 결과는 예외가 아니다.
- UNI-PASS가 오류 없이 0건으로 돌려주는 잘못된 입력(예: 10자리가 아닌 HS부호)은 Resource에서 호출 전에
  `InvalidArgumentException`으로 막는다. `UnipassException`은 UNI-PASS 응답·전송 오류에만 쓴다.
  여러 API가 같이 쓰는 정규화는 `Support\Normalize`에 둔다(예: `Normalize::hsCode()`).
- 행 구조가 사용자에게 불편하면 DTO에서 묶는다. 예: API018은 HS부호 × 세율구분마다 한 행이라 `HsCodeList`가 HS부호별로 묶는다.

## 캐시

`cache_ttl`은 서비스별 설정이며 `0`이면 캐시하지 않는다. 통관 진행상태처럼 자주 바뀌는 API는 `0`으로 둔다.
긴 TTL은 기준 정보 API에만 준다(현재 관세환율·HS부호·관세율이 `86400`). 선박회사 등을 추가할 때도 같은 기준을 따른다.
`Http\Client`는 오류(`tCnt=-1`)와 빈 결과(`tCnt=0`)를 캐시하지 않는다. 테스트에서는 `tests/FakeCache.php`를 `cache`로 바인딩한다.

## API 환경

- 운영 `https://unipass.customs.go.kr:38010/ext/rest`, 테스트 `https://tunipass.customs.go.kr:38010/ext/rest` (`UNIPASS_BASE_URL`).
- 관세청 정책상 도메인명으로만 호출할 수 있고(IP 불가) TLS 1.2 이상이 필요하다.
- API001은 데이터 보관주기 정책상 최근 3년 이내 데이터만 조회된다(2023-06-17부터 적용). 오래된 번호는 오류 없이 0건(`tCnt=0`)으로 온다.

## 문서 갱신

공개 API(메서드, DTO 프로퍼티, 환경변수, 설정 키)를 바꾸면 README.md를, 구조나 개발 절차를 바꾸면 CONTRIBUTING.md와
이 파일을 함께 고친다.
