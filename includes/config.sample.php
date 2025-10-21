<?php
/**
 * 워드프레스 포스팅 챌린지 - 설정 파일 샘플
 *
 * 이 파일을 config.php로 복사하여 사용하세요.
 * 실제 값으로 수정 필요합니다.
 */

// 에러 리포팅 설정 (개발/프로덕션)
if ($_SERVER['SERVER_NAME'] === 'localhost') {
    // 개발 환경
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
    define('DEBUG_MODE', true);
} else {
    // 프로덕션 환경
    error_reporting(0);
    ini_set('display_errors', 0);
    define('DEBUG_MODE', false);
}

// 시간대 설정
date_default_timezone_set('Asia/Seoul');

// 사이트 기본 정보
define('SITE_NAME', '워드프레스 포스팅 챌린지');
define('SITE_URL', 'https://your-domain.com'); // 실제 도메인으로 변경
define('SITE_EMAIL', 'admin@your-domain.com'); // 관리자 이메일

// 데이터베이스 설정
define('DB_HOST', 'localhost');
define('DB_NAME', 'posting_challenge');
define('DB_USER', 'your_db_user'); // 실제 DB 사용자명으로 변경
define('DB_PASS', 'your_db_password'); // 실제 DB 비밀번호로 변경
define('DB_CHARSET', 'utf8mb4');

// 세션 설정
define('SESSION_NAME', 'PC_SESSION');
define('SESSION_LIFETIME', 1800); // 30분
define('SESSION_PATH', '/');
define('SESSION_SECURE', true); // HTTPS 사용 시 true
define('SESSION_HTTPONLY', true);
define('SESSION_SAMESITE', 'Strict');

// 보안 설정
define('BCRYPT_COST', 12); // bcrypt 비용 (10-12 권장)
define('LOGIN_MAX_ATTEMPTS', 5); // 최대 로그인 시도
define('LOGIN_LOCK_TIME', 1800); // 계정 잠금 시간 (초)
define('CSRF_TOKEN_NAME', 'csrf_token');

// 크롤링 설정
define('CRAWL_TIMEOUT', 30); // 크롤링 타임아웃 (초)
define('CRAWL_USER_AGENT', 'PostingChallenge/1.0 (Compatible)');
define('CRAWL_RETRY_COUNT', 3); // 재시도 횟수
define('CRAWL_RETRY_INTERVALS', [30, 120, 300]); // 재시도 간격 (초)

// 파일 업로드 설정
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'gif']);

// 로그 설정
define('LOG_DIR', __DIR__ . '/../logs/');
define('LOG_LEVEL', DEBUG_MODE ? 'DEBUG' : 'ERROR');
define('LOG_MAX_SIZE', 10 * 1024 * 1024); // 10MB

// 페이지네이션 설정
define('ITEMS_PER_PAGE', 20);
define('PAGE_RANGE', 5);

// 캐시 설정 (선택사항)
define('CACHE_ENABLED', false);
define('CACHE_DIR', __DIR__ . '/../cache/');
define('CACHE_TIME', 3600); // 1시간

// 이메일 설정 (선택사항)
define('MAIL_ENABLED', false);
define('MAIL_FROM', 'noreply@your-domain.com');
define('MAIL_FROM_NAME', SITE_NAME);
define('MAIL_SMTP_HOST', 'smtp.gmail.com');
define('MAIL_SMTP_PORT', 587);
define('MAIL_SMTP_AUTH', true);
define('MAIL_SMTP_USER', 'your-email@gmail.com');
define('MAIL_SMTP_PASS', 'your-app-password');
define('MAIL_SMTP_SECURE', 'tls');

// 경로 상수
define('ROOT_PATH', dirname(__DIR__) . '/');
define('INCLUDES_PATH', ROOT_PATH . 'includes/');
define('ADMIN_PATH', ROOT_PATH . 'admin/');
define('USER_PATH', ROOT_PATH . 'user/');
define('ASSETS_PATH', ROOT_PATH . 'assets/');
define('CRON_PATH', ROOT_PATH . 'cron/');

// URL 상수
define('ADMIN_URL', SITE_URL . '/admin/');
define('USER_URL', SITE_URL . '/user/');
define('ASSETS_URL', SITE_URL . '/assets/');

// 기본 값 설정
define('DEFAULT_CHALLENGE_DAYS', 100);
define('DEFAULT_MIN_POSTS', 1);
define('DEFAULT_MIN_CHARS', 800);

// API 키 (필요한 경우)
// define('GOOGLE_ANALYTICS_ID', 'UA-XXXXXXXXX');
// define('RECAPTCHA_SITE_KEY', 'your-site-key');
// define('RECAPTCHA_SECRET_KEY', 'your-secret-key');

// 버전 정보
define('APP_VERSION', '1.0.0');
define('DB_VERSION', '1.0');

// 유지보수 모드
define('MAINTENANCE_MODE', false);
define('MAINTENANCE_MESSAGE', '시스템 점검 중입니다. 잠시 후 다시 이용해 주세요.');

// 개발자 설정
define('SHOW_SQL_ERRORS', DEBUG_MODE);
define('LOG_SQL_QUERIES', false);
define('PROFILE_QUERIES', false);