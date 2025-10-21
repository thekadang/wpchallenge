<?php
/**
 * 설정 페이지
 * Settings Page
 */

require_once '../includes/config.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';

// 세션 시작 및 로그인 확인
initSession();
requireLogin();

$db = Database::getInstance();

$message = '';
$error = '';

// 설정 저장 처리
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_settings'])) {
    // CSRF 토큰 검증
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'CSRF 토큰이 유효하지 않습니다.';
    } else {
        // 설정값 저장 (settings 테이블이 있다고 가정)
        $settings = [
            'crawl_schedule' => cleanInput($_POST['crawl_schedule'] ?? '0 1 * * *'),
            'notification_email' => cleanInput($_POST['notification_email'] ?? ''),
            'enable_notifications' => isset($_POST['enable_notifications']) ? 1 : 0,
            'retry_failed_crawls' => isset($_POST['retry_failed_crawls']) ? 1 : 0,
            'max_retry_attempts' => (int)($_POST['max_retry_attempts'] ?? 3)
        ];

        // 설정 저장 (실제 구현 시 settings 테이블 사용)
        // 여기서는 간단히 메시지만 표시
        $message = '설정이 저장되었습니다. (실제 저장 기능은 settings 테이블 구현 후 활성화됩니다)';

        // 활동 로그 기록
        logActivity('시스템 설정 변경', 'settings', $_SESSION['admin_id']);
    }
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>설정 - <?php echo SITE_NAME; ?></title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
    <!-- 네비게이션 -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container-fluid">
            <a class="navbar-brand" href="/admin/dashboard.php">
                <i class="bi bi-speedometer2"></i> 관리자 패널
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="/admin/dashboard.php">
                            <i class="bi bi-house"></i> 대시보드
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/admin/challenges.php">
                            <i class="bi bi-trophy"></i> 기수 관리
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/admin/participants.php">
                            <i class="bi bi-people"></i> 참가자 관리
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/admin/crawl-logs.php">
                            <i class="bi bi-arrow-repeat"></i> 크롤링 로그
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="/admin/settings.php">
                            <i class="bi bi-gear"></i> 설정
                        </a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button"
                           data-bs-toggle="dropdown">
                            <i class="bi bi-person-circle"></i> <?php echo e($_SESSION['admin_name']); ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="/admin/profile.php"><i class="bi bi-person"></i> 프로필</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="/admin/logout.php"><i class="bi bi-box-arrow-right"></i> 로그아웃</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- 메인 컨텐츠 -->
    <div class="container-fluid py-4">
        <!-- 페이지 헤더 -->
        <div class="row mb-4">
            <div class="col">
                <h1 class="h3 mb-0">
                    <i class="bi bi-gear"></i> 시스템 설정
                </h1>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="/admin/">관리자</a></li>
                        <li class="breadcrumb-item active">설정</li>
                    </ol>
                </nav>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo e($message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo e($error); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- 설정 폼 -->
        <form method="POST">
            <?php echo csrfField(); ?>
            <input type="hidden" name="save_settings" value="1">

            <!-- 크롤링 설정 -->
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="bi bi-arrow-repeat"></i> 크롤링 설정</h5>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <label class="col-sm-3 col-form-label">크롤링 스케줄</label>
                        <div class="col-sm-9">
                            <input type="text" class="form-control" name="crawl_schedule"
                                   value="0 1 * * *" placeholder="Cron 표현식">
                            <div class="form-text">
                                Cron 표현식 형식. 예: <code>0 1 * * *</code> (매일 새벽 1시)
                            </div>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-sm-9 offset-sm-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="retry_failed_crawls"
                                       id="retryFailed" checked>
                                <label class="form-check-label" for="retryFailed">
                                    실패한 크롤링 자동 재시도
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <label class="col-sm-3 col-form-label">최대 재시도 횟수</label>
                        <div class="col-sm-9">
                            <input type="number" class="form-control" name="max_retry_attempts"
                                   value="3" min="1" max="10">
                            <div class="form-text">크롤링 실패 시 최대 재시도 횟수 (1~10회)</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 알림 설정 -->
            <div class="card mb-4">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0"><i class="bi bi-bell"></i> 알림 설정</h5>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-sm-9 offset-sm-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="enable_notifications"
                                       id="enableNotifications" checked>
                                <label class="form-check-label" for="enableNotifications">
                                    이메일 알림 활성화
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <label class="col-sm-3 col-form-label">알림 수신 이메일</label>
                        <div class="col-sm-9">
                            <input type="email" class="form-control" name="notification_email"
                                   value="" placeholder="admin@example.com">
                            <div class="form-text">크롤링 실패 등의 알림을 받을 이메일 주소</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 시스템 정보 -->
            <div class="card mb-4">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0"><i class="bi bi-info-circle"></i> 시스템 정보</h5>
                </div>
                <div class="card-body">
                    <table class="table table-borderless mb-0">
                        <tr>
                            <th width="30%">PHP 버전:</th>
                            <td><?php echo phpversion(); ?></td>
                        </tr>
                        <tr>
                            <th>서버 시간:</th>
                            <td><?php echo date('Y-m-d H:i:s'); ?></td>
                        </tr>
                        <tr>
                            <th>타임존:</th>
                            <td><?php echo defined('TIMEZONE') ? TIMEZONE : date_default_timezone_get(); ?></td>
                        </tr>
                        <tr>
                            <th>사이트 이름:</th>
                            <td><?php echo SITE_NAME; ?></td>
                        </tr>
                    </table>
                </div>
            </div>

            <!-- 저장 버튼 -->
            <div class="text-end">
                <button type="submit" class="btn btn-primary btn-lg">
                    <i class="bi bi-check-circle"></i> 설정 저장
                </button>
            </div>
        </form>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
