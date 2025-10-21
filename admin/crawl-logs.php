<?php
/**
 * 크롤링 로그 페이지
 * Crawl Logs Page
 */

require_once '../includes/config.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';

// 세션 시작 및 로그인 확인
initSession();
requireLogin();

$db = Database::getInstance();

// 필터링 파라미터
$status = $_GET['status'] ?? '';
$days = isset($_GET['days']) ? (int)$_GET['days'] : 7;

// 크롤링 로그 조회
$sql = "SELECT cl.*, p.nickname, p.blog_url
        FROM crawl_logs cl
        LEFT JOIN participants p ON cl.participant_id = p.id
        WHERE cl.crawl_date >= DATE_SUB(NOW(), INTERVAL :days DAY)";

$params = [':days' => $days];

if ($status) {
    $sql .= " AND cl.status = :status";
    $params[':status'] = $status;
}

$sql .= " ORDER BY cl.id DESC LIMIT 100";

$db->prepare($sql);
foreach ($params as $key => $value) {
    $db->bind($key, $value);
}
$db->execute();
$logs = $db->fetchAll();

// 통계
$sql = "SELECT
        COUNT(*) as total,
        COUNT(CASE WHEN status = 'success' THEN 1 END) as success,
        COUNT(CASE WHEN status = 'failed' THEN 1 END) as failed
        FROM crawl_logs
        WHERE crawl_date >= DATE_SUB(NOW(), INTERVAL :days DAY)";
$db->prepare($sql);
$db->bind(':days', $days);
$db->execute();
$stats = $db->fetch();
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>크롤링 로그 - <?php echo SITE_NAME; ?></title>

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
                        <a class="nav-link active" href="/admin/crawl-logs.php">
                            <i class="bi bi-arrow-repeat"></i> 크롤링 로그
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/admin/settings.php">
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
                    <i class="bi bi-arrow-repeat"></i> 크롤링 로그
                </h1>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="/admin/">관리자</a></li>
                        <li class="breadcrumb-item active">크롤링 로그</li>
                    </ol>
                </nav>
            </div>
            <div class="col-auto">
                <button class="btn btn-primary" onclick="location.reload()">
                    <i class="bi bi-arrow-clockwise"></i> 새로고침
                </button>
            </div>
        </div>

        <!-- 통계 카드 -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card border-primary">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-2">전체 크롤링</h6>
                                <h2 class="mb-0"><?php echo number_format($stats['total']); ?></h2>
                            </div>
                            <div class="text-primary">
                                <i class="bi bi-graph-up" style="font-size: 2rem;"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card border-success">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-2">성공</h6>
                                <h2 class="mb-0"><?php echo number_format($stats['success']); ?></h2>
                            </div>
                            <div class="text-success">
                                <i class="bi bi-check-circle" style="font-size: 2rem;"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card border-danger">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-2">실패</h6>
                                <h2 class="mb-0"><?php echo number_format($stats['failed']); ?></h2>
                            </div>
                            <div class="text-danger">
                                <i class="bi bi-x-circle" style="font-size: 2rem;"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 필터 -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">상태</label>
                        <select name="status" class="form-select">
                            <option value="">전체</option>
                            <option value="success" <?php echo $status == 'success' ? 'selected' : ''; ?>>성공</option>
                            <option value="failed" <?php echo $status == 'failed' ? 'selected' : ''; ?>>실패</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">기간</label>
                        <select name="days" class="form-select">
                            <option value="1" <?php echo $days == 1 ? 'selected' : ''; ?>>최근 1일</option>
                            <option value="7" <?php echo $days == 7 ? 'selected' : ''; ?>>최근 7일</option>
                            <option value="30" <?php echo $days == 30 ? 'selected' : ''; ?>>최근 30일</option>
                        </select>
                    </div>
                    <div class="col-md-3 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-funnel"></i> 필터 적용
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- 로그 목록 -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">크롤링 로그 (최근 100개)</h5>
            </div>
            <div class="card-body">
                <?php if (empty($logs)): ?>
                    <p class="text-muted">크롤링 로그가 없습니다.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>참가자</th>
                                    <th>블로그 URL</th>
                                    <th>크롤링 날짜</th>
                                    <th>상태</th>
                                    <th>소요시간</th>
                                    <th>에러 메시지</th>
                                    <th>실행시간</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($logs as $log): ?>
                                    <tr>
                                        <td><?php echo e($log['nickname'] ?: 'N/A'); ?></td>
                                        <td>
                                            <?php if ($log['blog_url']): ?>
                                                <a href="<?php echo e($log['blog_url']); ?>" target="_blank">
                                                    <?php echo e(truncateText($log['blog_url'], 40)); ?>
                                                </a>
                                            <?php else: ?>
                                                -
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo formatDate($log['crawl_date'], 'Y.m.d'); ?></td>
                                        <td>
                                            <?php if ($log['status'] == 'success'): ?>
                                                <span class="badge bg-success">성공</span>
                                            <?php elseif ($log['status'] == 'failed'): ?>
                                                <span class="badge bg-danger">실패</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary"><?php echo e($log['status']); ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php echo $log['execution_time'] ? number_format($log['execution_time'], 2) . 's' : '-'; ?>
                                        </td>
                                        <td>
                                            <?php if ($log['error_message']): ?>
                                                <small class="text-danger"><?php echo e(truncateText($log['error_message'], 50)); ?></small>
                                            <?php else: ?>
                                                -
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <small><?php echo timeAgo($log['created_at']); ?></small>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
