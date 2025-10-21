# CLAUDE.md - 워드프레스 포스팅 챌린지 프로젝트

> 이 프로젝트에 대한 모든 Claude 인스턴스를 위한 종합 가이드입니다.

---

## 🔴 최우선 규칙 - KOREAN COMMUNICATION FIRST

**이 규칙은 다른 모든 규칙보다 우선합니다:**

- **모든 대화는 한국어로 진행**합니다
- **사용자와의 모든 응답은 한국어**로 작성합니다
- **기술 용어는 한국어 설명 + 영어 원문** 형태로 제공합니다
  - 예: "데이터베이스(Database)", "크롤링(Crawling)"
- **코드 주석은 한국어**로 작성합니다 (비즈니스 로직)
- **기술적 주석은 영어**로 작성합니다 (표준 관행)
- **문서화는 한국어**를 기본으로 합니다

### 언어 사용 예시:
```php
// ✅ 올바른 예시
// 일일 포스팅 검증 로직 (Daily posting verification logic)
function validateDailyPosts($participantId, $targetDate) {
    // RSS 피드에서 포스트 가져오기
    $posts = fetchRSSPosts($participantId, $targetDate);

    // 글자수 검증 (character count validation)
    foreach ($posts as $post) {
        $charCount = countCharacters($post->content); // UTF-8mb4 support
        if ($charCount < $minRequired) {
            return false;
        }
    }
    return true;
}

// ❌ 잘못된 예시 (모두 영어로만)
// Daily posting verification logic
function validateDailyPosts($participantId, $targetDate) {
    // Fetch posts from RSS feed
    ...
}
```

---

## 📋 프로젝트 개요

### 프로젝트명
**워드프레스 블로그 포스팅 챌린지 관리 시스템**

### 프로젝트 목적
- 블로거들의 꾸준한 포스팅 습관 형성 지원
- 기수별 챌린지 진행 상황 실시간 모니터링
- 자동화된 일일 포스팅 검증 시스템 제공

### 현재 상태
- **단계**: 기획 단계 (Planning Phase)
- **구현 상태**: 미구현 (문서만 존재)
- **Git 상태**: Git 저장소 없음 (초기화 필요)
- **배포 상태**: 미배포

### 주요 기능
1. **관리자 시스템**: 기수 관리, 참가자 관리, 검증 모니터링
2. **사용자 대시보드**: 실시간 챌린지 현황 조회, 개인 통계
3. **자동화 시스템**: 매일 00:01 KST RSS 크롤링 및 포스팅 검증
4. **알림 시스템**: 검증 실패 시 관리자 알림

---

## 🏗️ 기술 스택 및 아키텍처

### 백엔드
- **언어**: PHP 8.1+ (cPanel 호스팅 환경)
- **데이터베이스**: MySQL 8.0+
- **웹서버**: Apache/Nginx (cPanel 기본 제공)
- **인증**: Session-based authentication
- **보안**: Prepared Statements, bcrypt password hashing

### 프론트엔드
- **기본**: HTML5, CSS3, JavaScript (ES6+)
- **프레임워크**: Bootstrap 5 (반응형 디자인)
- **라이브러리**:
  - jQuery 3.6+ (DOM 조작)
  - Chart.js (통계 시각화)
  - Moment.js (날짜/시간 처리)
  - SweetAlert2 (알림 UI)

### 배포 환경
- **호스팅**: cPanel 기반 공유 호스팅
- **배포 방식**: FTP 파일 업로드
- **데이터베이스 관리**: phpMyAdmin
- **크론잡**: cPanel Cron Jobs 설정

### 아키텍처 패턴
```
posting_challenge/
├── admin/              # 관리자 패널
│   ├── dashboard.php   # 대시보드
│   ├── challenges.php  # 기수 관리
│   ├── participants.php # 참가자 관리
│   └── settings.php    # 시스템 설정
├── user/               # 사용자 인터페이스
│   ├── index.php       # 메인 페이지
│   ├── challenge.php   # 챌린지 상세
│   └── profile.php     # 개인 통계
├── includes/           # 핵심 로직
│   ├── config.php      # 설정 파일
│   ├── database.php    # DB 연결
│   └── functions.php   # 공통 함수
├── cron/               # 자동화 작업
│   └── check_posts.php # 일일 검증 크론
├── assets/             # 정적 리소스
│   ├── css/
│   ├── js/
│   └── images/
└── docs/               # 문서 (한글)
    ├── 기획서_워드프레스_포스팅_챌린지.md
    └── 기능명세서.md
```

---

## 🔄 핵심 워크플로우

### 1. 일일 자동 검증 워크플로우 (가장 중요)

**실행 시간**: 매일 00:01 KST (한국 표준시)

**프로세스**:
```
1. 크론잡 트리거
   ↓
2. 활성 참가자 목록 조회
   ↓
3. 각 참가자별 RSS 피드 크롤링
   - URL: {blog_url}/feed/
   - 파싱: SimpleXML
   ↓
4. 전날 포스팅 필터링
   - 기준: 전날 00:00 ~ 23:59
   - WordPress wp:post_date 사용
   ↓
5. 포스팅 조건 검증
   - 개수: 단계별 최소 개수 이상
   - 글자수: 각 포스트 최소 글자수 이상
   - HTML 태그 제거 후 계산
   - UTF-8mb4 지원 (이모지 포함)
   ↓
6. 결과 저장
   - daily_checks 테이블에 기록
   - 성공/실패 상태 업데이트
   ↓
7. 실패 시 재시도
   - 최대 3회 (30초, 2분, 5분 간격)
   - 모두 실패 시 로그 기록
```

**크론잡 설정 예시**:
```bash
# cPanel Cron Jobs
1 0 * * * /usr/bin/php /path/to/project/cron/check_posts.php
```

### 2. 관리자 워크플로우

**기수 생성 → 단계 설정 → 참가자 등록 → 모니터링**

- **기수 생성**: 기수명, 시작일, 종료일, 총 일수
- **단계 설정**:
  - 1-30일: 1개/일, 800자 이상
  - 31-70일: 2개/일, 1,000자 이상
  - 71-100일: 3개/일, 1,200자 이상
- **참가자 등록**: 닉네임, 블로그 URL (RSS 검증 필수)
- **모니터링**: 실시간 대시보드, 검증 결과 확인

### 3. 사용자 워크플로우

**챌린지 선택 → 현황 조회 → 통계 확인**

- **AJAX 자동 갱신**: 1시간마다
- **인증 불필요**: 공개 조회 가능
- **반응형 디자인**: 모바일/태블릿/데스크톱 지원

---

## 🔒 보안 요구사항 및 민감 정보 관리

### 중요: 문서 보안 이슈

**현재 docs/ 폴더의 문서에 다음 민감 정보가 노출되어 있습니다:**

1. **서버 경로 노출** (기획서 190번째 줄):
   - ❌ `/home/username/public_html/cron/check_posts.php`
   - ✅ `/path/to/project/cron/check_posts.php` (수정 필요)

2. **상세 데이터베이스 스키마** (기획서 38-84번째 줄, 기능명세서 다수):
   - 테이블 구조, 컬럼명, 관계 모두 노출
   - 내부 문서로 이동 권장

3. **구현 코드 예시** (기획서 133-148번째 줄, 기능명세서 274-330번째 줄):
   - PHP 코드 로직 완전 공개
   - 공격 표면(attack surface) 노출

**보안 권장사항**:
```markdown
> ⚠️ **보안 주의**: 이 문서는 내부 개발용입니다.
> 데이터베이스 스키마, 서버 경로, 구현 세부사항이 포함되어 있습니다.
> 공개 저장소에 업로드하지 마십시오.
```

### 필수 보안 구현사항

1. **SQL Injection 방지**:
   ```php
   // ✅ 올바른 방법 - Prepared Statements
   $stmt = $pdo->prepare("SELECT * FROM participants WHERE id = ?");
   $stmt->execute([$participantId]);

   // ❌ 잘못된 방법
   $query = "SELECT * FROM participants WHERE id = " . $_GET['id'];
   ```

2. **XSS 방지**:
   ```php
   // ✅ 출력 시 항상 이스케이프
   echo htmlspecialchars($userInput, ENT_QUOTES, 'UTF-8');
   ```

3. **CSRF 방지**:
   ```php
   // 토큰 생성 및 검증
   if ($_POST['csrf_token'] !== $_SESSION['csrf_token']) {
       die('CSRF 토큰 불일치');
   }
   ```

4. **비밀번호 해싱**:
   ```php
   // bcrypt with cost 12+
   $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
   $verified = password_verify($inputPassword, $hash);
   ```

5. **세션 보안**:
   ```php
   session_set_cookie_params([
       'lifetime' => 1800, // 30분
       'path' => '/',
       'domain' => 'yourdomain.com',
       'secure' => true,      // HTTPS only
       'httponly' => true,    // JavaScript 접근 차단
       'samesite' => 'Strict' // CSRF 추가 방어
   ]);
   ```

6. **환경 변수 관리**:
   ```php
   // config.php (Git에 포함하지 않음)
   define('DB_HOST', getenv('DB_HOST'));
   define('DB_NAME', getenv('DB_NAME'));
   define('DB_USER', getenv('DB_USER'));
   define('DB_PASS', getenv('DB_PASS'));
   ```

### .gitignore 필수 항목
```gitignore
# 환경 설정 파일
includes/config.php
.env
.env.local

# 백업 파일
*.sql
backup/

# 임시 파일
*.tmp
*.log
logs/

# 업로드 파일 (필요시)
uploads/

# IDE 설정
.vscode/
.idea/
*.swp

# OS 파일
.DS_Store
Thumbs.db
```

---

## 📊 데이터베이스 설계

### 핵심 테이블 (4개)

1. **challenges** - 기수 정보
   - 기수명, 시작/종료일, 상태(active/completed/upcoming)

2. **challenge_stages** - 단계별 조건
   - 시작/종료 일수, 일일 최소 포스팅 수, 최소 글자수

3. **participants** - 참가자 정보
   - 닉네임, 블로그 URL, 참가 기수, 상태

4. **daily_checks** - 일일 검증 결과
   - 참가자, 검증 날짜, 포스트 수, 글자수, 성공/실패

**중요**: 상세 스키마는 docs/ 폴더의 기획서 참조 (내부용)

---

## 🎨 UI/UX 시각적 시스템

### 포스팅 개수별 색상 구분

```javascript
// 일별 포스팅 개수에 따른 색상
0개: 회색 (text-muted)     - 실패
1개: 파란색 (text-primary)  - 기본 달성
2개: 초록색 (text-success)  - 우수
3-4개: 금색 (text-warning)  - 최우수
5개+: 빨간색 (text-danger)  - 특별 성취
```

### 누적 포스팅 효과

```javascript
// 총 누적 포스팅 수에 따른 시각 효과
10개 이상:  색상 변화 (color-change)
50개 이상:  반짝임 효과 (sparkle-effect)
100개 이상: 플래시 효과 (flash-effect)
```

### 반응형 브레이크포인트

```css
/* 데스크톱 */ 1200px 이상
/* 태블릿 */   768px ~ 1199px
/* 모바일 */   767px 이하
```

---

## 👨‍💻 개발 가이드라인

### 코드 스타일

1. **PHP 코딩 표준**: PSR-12 준수
   ```php
   // ✅ 올바른 형식
   class ChallengeManager
   {
       public function createChallenge(array $data): bool
       {
           // 구현
       }
   }
   ```

2. **JavaScript 스타일**: ES6+ 사용
   ```javascript
   // ✅ 화살표 함수, const/let 사용
   const fetchChallengeData = async (challengeId) => {
       const response = await fetch(`/api/challenge/${challengeId}`);
       return response.json();
   };
   ```

3. **SQL 쿼리**: 가독성과 보안 우선
   ```sql
   -- ✅ 인덴트와 명확한 구조
   SELECT
       p.nickname,
       COUNT(dc.id) as total_checks,
       SUM(CASE WHEN dc.is_success THEN 1 ELSE 0 END) as success_count
   FROM participants p
   LEFT JOIN daily_checks dc ON p.id = dc.participant_id
   WHERE p.challenge_id = ?
   GROUP BY p.id;
   ```

### 주석 작성 규칙

```php
/**
 * 일일 포스팅 검증 함수
 * Validates daily blog posts against challenge criteria
 *
 * @param int $participantId 참가자 ID
 * @param string $targetDate 검증 대상 날짜 (Y-m-d)
 * @return array ['success' => bool, 'posts_count' => int, 'total_chars' => int]
 */
function validateDailyPosts(int $participantId, string $targetDate): array
{
    // RSS 피드 URL 생성
    $blogUrl = getParticipantBlogUrl($participantId);
    $rssUrl = $blogUrl . '/feed/';

    // XML 파싱 및 검증
    // Parse XML and validate posts
    ...
}
```

### 에러 처리

```php
// ✅ 명확한 에러 메시지 (한글)
try {
    $result = crawlBlogRSS($blogUrl, $targetDate);
} catch (RSSNotFoundException $e) {
    logError("RSS 피드를 찾을 수 없습니다: {$blogUrl}");
    return ['success' => false, 'error' => 'rss_not_found'];
} catch (XMLParseException $e) {
    logError("XML 파싱 실패: {$e->getMessage()}");
    return ['success' => false, 'error' => 'invalid_xml'];
}
```

---

## 📁 파일 및 문서 조직 규칙

### 파일명 규칙

1. **문서 파일**: 한글 사용
   - ✅ `기획서_워드프레스_포스팅_챌린지.md`
   - ✅ `기능명세서.md`
   - ✅ `개발가이드.md`

2. **코드 파일**: 영어 사용 (업계 표준)
   - ✅ `dashboard.php`
   - ✅ `challenge_manager.php`
   - ✅ `rss_crawler.php`

3. **설정 파일**: 영어 사용
   - ✅ `config.php`
   - ✅ `.env`
   - ✅ `.gitignore`

### 문서 분류

**공개 문서** (Public Documentation):
- README.md (프로젝트 소개)
- 설치 가이드
- 사용자 매뉴얼

**내부 문서** (Internal Documentation):
- 기획서 (상세 DB 스키마 포함)
- 기능명세서 (구현 세부사항 포함)
- API 문서 (엔드포인트 상세)
- 보안 정책

---

## 🚀 개발 일정 및 마일스톤

### Phase 1: 기본 구조 (1주)
- [x] 프로젝트 기획 완료
- [ ] Git 저장소 초기화
- [ ] 데이터베이스 스키마 생성
- [ ] 기본 CRUD 기능 구현

### Phase 2: 관리자 기능 (2주)
- [ ] 로그인/인증 시스템
- [ ] 기수 관리 (CRUD)
- [ ] 참가자 관리 (CRUD)
- [ ] 권한 관리 시스템

### Phase 3: 자동화 시스템 (2주)
- [ ] RSS 크롤러 구현
- [ ] 포스팅 검증 로직
- [ ] 크론잡 설정
- [ ] 재시도 및 에러 처리

### Phase 4: 사용자 인터페이스 (1주)
- [ ] 챌린지 목록 페이지
- [ ] 참가자 현황 테이블
- [ ] 실시간 대시보드
- [ ] 반응형 디자인 적용

### Phase 5: 테스트 및 배포 (1주)
- [ ] 통합 테스트
- [ ] 보안 테스트
- [ ] 성능 최적화
- [ ] cPanel 배포

---

## 🔍 테스트 가이드라인

### 단위 테스트 (Unit Tests)

```php
// tests/RSSCrawlerTest.php
class RSSCrawlerTest extends PHPUnit\Framework\TestCase
{
    public function test일일_포스팅_검증_성공()
    {
        $crawler = new RSSCrawler();
        $result = $crawler->crawlBlog('https://example.com/blog', '2024-12-20');

        $this->assertTrue($result['success']);
        $this->assertGreaterThanOrEqual(1, $result['posts_count']);
    }

    public function testRSS_피드_없음_에러()
    {
        $crawler = new RSSCrawler();
        $result = $crawler->crawlBlog('https://invalid.com', '2024-12-20');

        $this->assertFalse($result['success']);
        $this->assertEquals('rss_not_found', $result['error']);
    }
}
```

### 통합 테스트 체크리스트

- [ ] 기수 생성 → 단계 설정 → 참가자 등록 전체 플로우
- [ ] 크롤링 → 검증 → 결과 저장 자동화 플로우
- [ ] 관리자 로그인 → 권한 검증 → 작업 수행
- [ ] AJAX 데이터 갱신 및 UI 업데이트

### 보안 테스트 체크리스트

- [ ] SQL Injection 시도 (모든 입력 필드)
- [ ] XSS 공격 시도 (텍스트 입력, URL 파라미터)
- [ ] CSRF 토큰 없이 POST 요청
- [ ] 권한 없이 관리자 페이지 접근
- [ ] 비정상적인 파일 업로드 시도

---

## 🐛 디버깅 및 로깅

### 로그 레벨

```php
// includes/logger.php
class Logger
{
    const DEBUG = 1;   // 개발 환경에서만
    const INFO = 2;    // 일반 정보
    const WARNING = 3; // 경고 (주의 필요)
    const ERROR = 4;   // 에러 (즉시 조치)
    const CRITICAL = 5; // 치명적 오류 (시스템 중단)

    public static function log(string $message, int $level = self::INFO)
    {
        $timestamp = date('Y-m-d H:i:s');
        $levelName = self::getLevelName($level);
        $logMessage = "[{$timestamp}] [{$levelName}] {$message}\n";

        // 파일에 기록
        file_put_contents(
            "/path/to/logs/app.log",
            $logMessage,
            FILE_APPEND
        );
    }
}
```

### 크롤링 디버그 로깅

```php
// 상세 로깅 예시
Logger::log("크롤링 시작: {$blogUrl}", Logger::INFO);
Logger::log("RSS URL: {$rssUrl}", Logger::DEBUG);
Logger::log("검증 날짜: {$targetDate}", Logger::DEBUG);

if (!$rssContent) {
    Logger::log("RSS 피드 가져오기 실패: {$blogUrl}", Logger::WARNING);
}

Logger::log("포스트 발견: {$postsCount}개", Logger::INFO);
Logger::log("검증 결과: " . ($success ? '성공' : '실패'), Logger::INFO);
```

---

## 📞 트러블슈팅 가이드

### 일반적인 문제 및 해결방법

**문제 1: RSS 피드 크롤링 실패**
```
증상: "rss_not_found" 에러
원인:
  - 블로그 URL이 잘못됨
  - RSS 피드가 비활성화됨
  - 서버 방화벽 차단
해결:
  1. 브라우저에서 {blog_url}/feed/ 직접 접속 확인
  2. WordPress 설정 → 읽기 → RSS 피드 활성화 확인
  3. allow_url_fopen 설정 확인 (php.ini)
```

**문제 2: 크론잡이 실행되지 않음**
```
증상: 일일 검증이 00:01에 실행 안됨
원인:
  - cPanel 크론잡 설정 오류
  - PHP 경로 잘못됨
  - 파일 권한 문제
해결:
  1. cPanel → Cron Jobs에서 설정 확인
  2. 올바른 PHP 경로: /usr/bin/php (확인 필요)
  3. check_posts.php 실행 권한: chmod 755
  4. 수동 실행으로 테스트: php check_posts.php
```

**문제 3: 세션 타임아웃 자주 발생**
```
증상: 관리자 페이지에서 자주 로그아웃됨
원인:
  - session.gc_maxlifetime 값이 너무 작음
  - 서버 세션 저장 경로 권한 문제
해결:
  1. php.ini에서 session.gc_maxlifetime = 1800 확인
  2. 세션 저장 경로 권한 확인
  3. 데이터베이스 세션 저장 방식으로 변경 고려
```

**문제 4: 글자수 계산이 부정확함**
```
증상: 이모지나 특수문자가 포함된 포스트의 글자수가 틀림
원인:
  - MySQL charset이 utf8 (utf8mb4가 아님)
  - mb_strlen() 미사용
해결:
  1. 테이블 charset을 utf8mb4로 변경
  2. 항상 mb_strlen($text, 'UTF-8') 사용
  3. strip_tags()로 HTML 제거 후 계산
```

---

## 🔄 데이터 마이그레이션 및 백업

### 데이터베이스 백업

```bash
# 일일 자동 백업 (cPanel Cron)
# 매일 새벽 3시 실행
0 3 * * * mysqldump -u username -p'password' database_name > /path/to/backups/backup_$(date +\%Y\%m\%d).sql

# 압축 백업
0 3 * * * mysqldump -u username -p'password' database_name | gzip > /path/to/backups/backup_$(date +\%Y\%m\%d).sql.gz
```

### 백업 보관 정책

- **일일 백업**: 최근 7일 보관
- **주간 백업**: 최근 4주 보관
- **월간 백업**: 최근 12개월 보관
- **연간 백업**: 영구 보관

### 복원 절차

```bash
# SQL 파일 복원
mysql -u username -p'password' database_name < backup_20241220.sql

# 압축 파일 복원
gunzip < backup_20241220.sql.gz | mysql -u username -p'password' database_name
```

---

## 📚 참고 자료

### 공식 문서
- [PHP 공식 문서](https://www.php.net/docs.php)
- [MySQL 공식 문서](https://dev.mysql.com/doc/)
- [Bootstrap 5 문서](https://getbootstrap.com/docs/5.0/)
- [WordPress RSS Feed](https://wordpress.org/support/article/wordpress-feeds/)

### 보안 가이드
- [OWASP PHP Security](https://owasp.org/www-project-php-security-cheat-sheet/)
- [PHP Security Best Practices](https://www.php.net/manual/en/security.php)

### cPanel 호스팅 가이드
- cPanel 크론잡 설정
- phpMyAdmin 사용법
- FTP 파일 업로드

---

## ✅ 구현 전 체크리스트

### 시작하기 전에

- [ ] **Git 저장소 초기화**
  ```bash
  cd /path/to/posting_challange
  git init
  git add .gitignore CLAUDE.md README.md
  git commit -m "Initial commit: Project documentation"
  ```

- [ ] **.gitignore 파일 생성** (위 섹션 참조)

- [ ] **문서 보안 점검**
  - [ ] 기획서에서 실제 서버 경로 제거
  - [ ] 상세 DB 스키마를 내부 문서로 분리
  - [ ] PHP 코드 예시 최소화

- [ ] **개발 환경 설정**
  - [ ] PHP 8.1+ 설치 확인
  - [ ] MySQL 8.0+ 설치 확인
  - [ ] Composer 설치 (의존성 관리)

- [ ] **데이터베이스 생성**
  ```sql
  CREATE DATABASE posting_challenge
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
  ```

### 개발 중

- [ ] **모든 사용자 입력에 대해 검증 및 sanitization**
- [ ] **SQL은 항상 Prepared Statements 사용**
- [ ] **비밀번호는 bcrypt로 해싱**
- [ ] **세션 설정 보안 강화**
- [ ] **에러 로깅 시스템 구현**
- [ ] **단위 테스트 작성**

### 배포 전

- [ ] **모든 보안 테스트 통과**
- [ ] **성능 테스트 완료**
- [ ] **데이터베이스 백업 시스템 구축**
- [ ] **에러 로깅 및 모니터링 설정**
- [ ] **HTTPS 설정 (Let's Encrypt)**
- [ ] **크론잡 정상 작동 확인**

---

## 💬 커뮤니케이션 템플릿

### Claude와 대화 시 권장 형식

```
사용자: "챌린지 생성 기능을 구현해줘"

Claude 응답:
"네, 챌린지 생성 기능을 구현하겠습니다.

**구현 계획:**
1. challenges 테이블에 데이터 삽입 기능
2. 단계별 조건 설정 (challenge_stages)
3. 입력값 검증 및 보안 처리
4. 관리자 권한 확인

**보안 고려사항:**
- Prepared Statements로 SQL Injection 방지
- CSRF 토큰 검증
- 관리자 권한 확인

구현을 시작할까요?"
```

### 에러 보고 시 필요한 정보

```
**에러 상황:**
- 발생 시각: 2024-12-20 14:30
- 에러 메시지: "RSS 피드를 가져올 수 없습니다"
- 관련 파일: cron/check_posts.php
- 영향받는 기능: 일일 포스팅 검증

**재현 방법:**
1. 크론잡 수동 실행
2. 특정 블로그 URL 크롤링 시도
3. 에러 발생

**기대하는 동작:**
RSS 피드를 성공적으로 가져와서 파싱
```

---

## 🎯 다음 단계

**즉시 해야 할 일:**
1. Git 저장소 초기화 및 .gitignore 생성
2. 문서 보안 점검 및 수정
3. 데이터베이스 스키마 생성
4. includes/config.php 템플릿 생성

**개발 시작 순서:**
1. 데이터베이스 연결 및 기본 구조
2. 관리자 로그인 시스템
3. 기수 관리 CRUD
4. 참가자 관리 CRUD
5. RSS 크롤러 및 검증 시스템
6. 사용자 대시보드
7. 테스트 및 배포

---

**문서 버전**: 1.0
**최종 수정일**: 2024-12-20
**작성자**: Claude Code Analysis
**언어**: 한국어 (Korean)

> 이 문서는 프로젝트의 모든 측면을 포괄하는 종합 가이드입니다.
> 새로운 Claude 인스턴스는 이 문서를 먼저 읽고 프로젝트 컨텍스트를 이해해야 합니다.
