<?php
/**
 * 공통 함수 라이브러리
 *
 * 프로젝트 전반에서 사용되는 유틸리티 함수들
 */

// 자동 로드 설정
spl_autoload_register(function ($class) {
    $file = INCLUDES_PATH . 'classes/' . $class . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

/**
 * 세션 시작 (보안 설정 포함)
 */
function initSession() {
    if (session_status() === PHP_SESSION_NONE) {
        // 세션 쿠키 파라미터 설정
        session_set_cookie_params([
            'lifetime' => SESSION_LIFETIME,
            'path' => SESSION_PATH,
            'domain' => $_SERVER['SERVER_NAME'],
            'secure' => SESSION_SECURE,
            'httponly' => SESSION_HTTPONLY,
            'samesite' => SESSION_SAMESITE
        ]);

        session_name(SESSION_NAME);
        session_start();

        // 세션 하이재킹 방지
        if (!isset($_SESSION['user_agent'])) {
            $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'];
        } elseif ($_SESSION['user_agent'] !== $_SERVER['HTTP_USER_AGENT']) {
            session_destroy();
            session_start();
        }

        // 세션 고정 공격 방지
        if (!isset($_SESSION['created'])) {
            $_SESSION['created'] = time();
        } elseif (time() - $_SESSION['created'] > SESSION_LIFETIME) {
            session_regenerate_id(true);
            $_SESSION['created'] = time();
        }
    }
}

/**
 * CSRF 토큰 생성
 */
function generateCSRFToken() {
    if (!isset($_SESSION[CSRF_TOKEN_NAME])) {
        $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
    }
    return $_SESSION[CSRF_TOKEN_NAME];
}

/**
 * CSRF 토큰 검증
 */
function verifyCSRFToken($token) {
    if (!isset($_SESSION[CSRF_TOKEN_NAME]) || !hash_equals($_SESSION[CSRF_TOKEN_NAME], $token)) {
        return false;
    }
    return true;
}

/**
 * CSRF 토큰 필드 생성
 */
function csrfField() {
    return '<input type="hidden" name="' . CSRF_TOKEN_NAME . '" value="' . generateCSRFToken() . '">';
}

/**
 * 비밀번호 해싱
 */
function hashPassword($password) {
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]);
}

/**
 * 비밀번호 검증
 */
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * 로그인 여부 확인
 */
function isLoggedIn() {
    return isset($_SESSION['admin_id']) && !empty($_SESSION['admin_id']);
}

/**
 * 관리자 권한 확인
 */
function hasPermission($requiredRole = 'moderator') {
    if (!isLoggedIn()) {
        return false;
    }

    $roleHierarchy = [
        'super_admin' => 3,
        'admin' => 2,
        'moderator' => 1
    ];

    $userRole = $_SESSION['admin_role'] ?? 'moderator';
    $userLevel = $roleHierarchy[$userRole] ?? 0;
    $requiredLevel = $roleHierarchy[$requiredRole] ?? 0;

    return $userLevel >= $requiredLevel;
}

/**
 * 로그인 필수 체크
 */
function requireLogin() {
    if (!isLoggedIn()) {
        redirect('/admin/login.php');
    }
}

/**
 * 권한 필수 체크
 */
function requirePermission($role = 'moderator') {
    requireLogin();
    if (!hasPermission($role)) {
        $_SESSION['error'] = '권한이 없습니다.';
        redirect('/admin/dashboard.php');
    }
}

/**
 * 리다이렉트
 */
function redirect($url, $statusCode = 302) {
    header('Location: ' . $url, true, $statusCode);
    exit;
}

/**
 * XSS 방지 - HTML 출력
 */
function e($string, $encoding = 'UTF-8') {
    return htmlspecialchars($string ?? '', ENT_QUOTES | ENT_HTML5, $encoding);
}

/**
 * 입력값 정리
 */
function cleanInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

/**
 * 이메일 유효성 검사
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * URL 유효성 검사
 */
function isValidUrl($url) {
    return filter_var($url, FILTER_VALIDATE_URL) !== false;
}

/**
 * 날짜 형식 변환
 */
function formatDate($date, $format = 'Y-m-d') {
    if ($date instanceof DateTime) {
        return $date->format($format);
    }
    return date($format, strtotime($date));
}

/**
 * 날짜 한글 형식
 */
function formatDateKorean($date) {
    $timestamp = strtotime($date);
    return date('Y년 m월 d일', $timestamp);
}

/**
 * 상대 시간 표시 (예: 3시간 전)
 */
function timeAgo($datetime) {
    $timestamp = strtotime($datetime);
    $diff = time() - $timestamp;

    if ($diff < 60) {
        return '방금 전';
    } elseif ($diff < 3600) {
        $minutes = floor($diff / 60);
        return $minutes . '분 전';
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return $hours . '시간 전';
    } elseif ($diff < 604800) {
        $days = floor($diff / 86400);
        return $days . '일 전';
    } else {
        return formatDate($datetime, 'Y-m-d');
    }
}

/**
 * 파일 크기 포맷
 */
function formatFileSize($bytes) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    return round($bytes / pow(1024, $pow), 2) . ' ' . $units[$pow];
}

/**
 * 랜덤 문자열 생성
 */
function generateRandomString($length = 10) {
    return bin2hex(random_bytes($length / 2));
}

/**
 * 페이지네이션 생성
 */
function generatePagination($totalItems, $currentPage, $itemsPerPage = ITEMS_PER_PAGE, $pageRange = PAGE_RANGE) {
    $totalPages = ceil($totalItems / $itemsPerPage);
    $currentPage = max(1, min($currentPage, $totalPages));

    $pagination = [
        'current' => $currentPage,
        'total' => $totalPages,
        'items_per_page' => $itemsPerPage,
        'total_items' => $totalItems,
        'pages' => []
    ];

    // 이전 페이지
    if ($currentPage > 1) {
        $pagination['prev'] = $currentPage - 1;
    }

    // 다음 페이지
    if ($currentPage < $totalPages) {
        $pagination['next'] = $currentPage + 1;
    }

    // 페이지 번호 생성
    $start = max(1, $currentPage - $pageRange);
    $end = min($totalPages, $currentPage + $pageRange);

    for ($i = $start; $i <= $end; $i++) {
        $pagination['pages'][] = $i;
    }

    return $pagination;
}

/**
 * 로그 작성
 */
function writeLog($message, $level = 'INFO', $file = 'app') {
    if (!is_dir(LOG_DIR)) {
        mkdir(LOG_DIR, 0777, true);
    }

    $logFile = LOG_DIR . $file . '_' . date('Y-m-d') . '.log';
    $timestamp = date('Y-m-d H:i:s');
    $logMessage = "[{$timestamp}] [{$level}] {$message}" . PHP_EOL;

    file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);
}

/**
 * 활동 로그 기록
 */
function logActivity($action, $targetType = null, $targetId = null, $oldData = null, $newData = null) {
    if (!isLoggedIn()) {
        return;
    }

    $db = Database::getInstance();
    $data = [
        'admin_id' => $_SESSION['admin_id'],
        'action' => $action,
        'target_type' => $targetType,
        'target_id' => $targetId,
        'old_data' => $oldData ? json_encode($oldData) : null,
        'new_data' => $newData ? json_encode($newData) : null,
        'ip_address' => $_SERVER['REMOTE_ADDR'],
        'user_agent' => $_SERVER['HTTP_USER_AGENT']
    ];

    $db->insert('activity_logs', $data);
}

/**
 * 설정 값 가져오기
 */
function getSetting($key, $default = null) {
    static $settings = null;

    if ($settings === null) {
        $db = Database::getInstance();
        $db->prepare("SELECT setting_key, setting_value, setting_type FROM system_settings");
        $db->execute();
        $rows = $db->fetchAll();

        $settings = [];
        foreach ($rows as $row) {
            $value = $row['setting_value'];

            // 타입에 따른 변환
            switch ($row['setting_type']) {
                case 'integer':
                    $value = (int)$value;
                    break;
                case 'boolean':
                    $value = $value === 'true' || $value === '1';
                    break;
                case 'json':
                    $value = json_decode($value, true);
                    break;
            }

            $settings[$row['setting_key']] = $value;
        }
    }

    return $settings[$key] ?? $default;
}

/**
 * 설정 값 저장
 */
function setSetting($key, $value, $type = 'string') {
    $db = Database::getInstance();

    // JSON 타입인 경우 인코딩
    if ($type === 'json' && is_array($value)) {
        $value = json_encode($value);
    } elseif ($type === 'boolean') {
        $value = $value ? 'true' : 'false';
    }

    // UPSERT 쿼리
    $sql = "INSERT INTO system_settings (setting_key, setting_value, setting_type)
            VALUES (:key, :value, :type)
            ON DUPLICATE KEY UPDATE
            setting_value = VALUES(setting_value),
            setting_type = VALUES(setting_type)";

    $db->prepare($sql);
    $db->bind(':key', $key);
    $db->bind(':value', $value);
    $db->bind(':type', $type);

    return $db->execute();
}

/**
 * 플래시 메시지 설정
 */
function setFlashMessage($type, $message) {
    $_SESSION['flash'][$type] = $message;
}

/**
 * 플래시 메시지 가져오기
 */
function getFlashMessage($type = null) {
    if ($type === null) {
        $messages = $_SESSION['flash'] ?? [];
        unset($_SESSION['flash']);
        return $messages;
    }

    $message = $_SESSION['flash'][$type] ?? null;
    unset($_SESSION['flash'][$type]);
    return $message;
}

/**
 * 플래시 메시지 표시
 */
function displayFlashMessages() {
    $messages = getFlashMessage();
    $html = '';

    foreach ($messages as $type => $message) {
        $alertClass = match($type) {
            'success' => 'alert-success',
            'error' => 'alert-danger',
            'warning' => 'alert-warning',
            'info' => 'alert-info',
            default => 'alert-secondary'
        };

        $html .= '<div class="alert ' . $alertClass . ' alert-dismissible fade show" role="alert">';
        $html .= e($message);
        $html .= '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
        $html .= '</div>';
    }

    return $html;
}

/**
 * 글자수 계산 (HTML 태그 제거, UTF-8mb4)
 */
function countCharacters($text) {
    // HTML 태그 제거
    $text = strip_tags($text);

    // 공백 정규화
    $text = preg_replace('/\s+/', '', $text);

    // UTF-8mb4로 정확한 글자수 계산 (이모지 포함)
    return mb_strlen($text, 'UTF-8');
}

/**
 * 텍스트 자르기
 */
function truncateText($text, $length = 100, $suffix = '...') {
    if (mb_strlen($text, 'UTF-8') <= $length) {
        return $text;
    }

    return mb_substr($text, 0, $length, 'UTF-8') . $suffix;
}

/**
 * RSS 피드 URL 생성
 */
function getRssFeedUrl($blogUrl) {
    // 마지막 슬래시 제거
    $blogUrl = rtrim($blogUrl, '/');

    // WordPress 표준 RSS URL
    return $blogUrl . '/feed/';
}

/**
 * 현재 챌린지 단계 정보 가져오기
 */
function getCurrentStage($challengeId, $dayNumber) {
    $db = Database::getInstance();
    $sql = "SELECT * FROM challenge_stages
            WHERE challenge_id = :challenge_id
            AND :day BETWEEN start_day AND end_day
            ORDER BY stage_order
            LIMIT 1";

    $db->prepare($sql);
    $db->bind(':challenge_id', $challengeId);
    $db->bind(':day', $dayNumber);
    $db->execute();

    return $db->fetch();
}

/**
 * 성공률 계산
 */
function calculateSuccessRate($successCount, $totalCount) {
    if ($totalCount == 0) {
        return 0;
    }

    return round(($successCount / $totalCount) * 100, 2);
}

/**
 * 메인터넌스 모드 체크
 */
function checkMaintenanceMode() {
    if (defined('MAINTENANCE_MODE') && MAINTENANCE_MODE === true) {
        if (!isLoggedIn() || !hasPermission('super_admin')) {
            header('HTTP/1.1 503 Service Temporarily Unavailable');
            header('Status: 503 Service Temporarily Unavailable');
            header('Retry-After: 3600');

            echo '<!DOCTYPE html>';
            echo '<html lang="ko">';
            echo '<head>';
            echo '<meta charset="UTF-8">';
            echo '<title>시스템 점검 중</title>';
            echo '<style>body{font-family: "Noto Sans KR", sans-serif; text-align: center; padding: 50px;}</style>';
            echo '</head>';
            echo '<body>';
            echo '<h1>시스템 점검 중입니다</h1>';
            echo '<p>' . MAINTENANCE_MESSAGE . '</p>';
            echo '</body>';
            echo '</html>';
            exit;
        }
    }
}

/**
 * 자동 로드 헬퍼 함수들
 */
function loadHeader($title = '', $additionalCss = []) {
    global $pageTitle, $additionalStyles;
    $pageTitle = $title ?: SITE_NAME;
    $additionalStyles = $additionalCss;
    require_once INCLUDES_PATH . 'header.php';
}

function loadFooter($additionalJs = []) {
    global $additionalScripts;
    $additionalScripts = $additionalJs;
    require_once INCLUDES_PATH . 'footer.php';
}

function loadAdminHeader($title = '') {
    requireLogin();
    loadHeader($title . ' - 관리자');
}

function loadAdminFooter() {
    loadFooter();
}