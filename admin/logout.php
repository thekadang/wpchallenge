<?php
/**
 * 관리자 로그아웃 처리
 */

require_once '../includes/config.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';

// 세션 시작
initSession();

if (isLoggedIn()) {
    // 활동 로그 기록
    logActivity('관리자 로그아웃', 'admin', $_SESSION['admin_id']);

    // Remember me 쿠키 삭제
    if (isset($_COOKIE['admin_remember'])) {
        setcookie('admin_remember', '', time() - 3600, '/', '', true, true);
    }

    // 세션 파괴
    $_SESSION = [];

    // 세션 쿠키 삭제
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }

    // 세션 완전 파괴
    session_destroy();

    // 플래시 메시지 설정을 위해 새 세션 시작
    session_start();
    $_SESSION['flash']['success'] = '안전하게 로그아웃되었습니다.';
}

// 로그인 페이지로 리다이렉트
redirect('/admin/login.php');