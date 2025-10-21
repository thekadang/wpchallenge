<?php
/**
 * 관리자 대시보드
 */

require_once '../includes/config.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';

// 세션 시작 및 로그인 확인
initSession();
requireLogin();

$db = Database::getInstance();

// 통계 데이터 조회
// 활성 챌린지 수
$sql = "SELECT COUNT(*) as count FROM challenges WHERE status = 'active'";
$db->prepare($sql);
$db->execute();
$activeChallenges = $db->fetchColumn();

// 전체 참가자 수
$sql = "SELECT COUNT(*) as count FROM participants WHERE status = 'active'";
$db->prepare($sql);
$db->execute();
$totalParticipants = $db->fetchColumn();

// 오늘 검증 건수 (어제 날짜 기준)
$yesterday = date('Y-m-d', strtotime('-1 day'));
$sql = "SELECT COUNT(*) as count FROM daily_checks WHERE check_date = :date";
$db->prepare($sql);
$db->bind(':date', $yesterday);
$db->execute();
$todayChecks = $db->fetchColumn();

// 전체 성공률
$sql = "SELECT
        COUNT(CASE WHEN is_success = 1 THEN 1 END) as success_count,
        COUNT(*) as total_count
        FROM daily_checks
        WHERE check_date = :date";
$db->prepare($sql);
$db->bind(':date', $yesterday);
$db->execute();
$successData = $db->fetch();
$successRate = calculateSuccessRate($successData['success_count'], $successData['total_count']);

// 최근 활동 로그
$sql = "SELECT a.*, ad.name as admin_name
        FROM activity_logs a
        LEFT JOIN admins ad ON a.admin_id = ad.id
        ORDER BY a.id DESC
        LIMIT 10";
$db->prepare($sql);
$db->execute();
$recentActivities = $db->fetchAll();

// 현재 진행중인 챌린지 목록
$sql = "SELECT c.*, COUNT(p.id) as participant_count
        FROM challenges c
        LEFT JOIN participants p ON c.id = p.challenge_id AND p.status = 'active'
        WHERE c.status = 'active'
        GROUP BY c.id
        ORDER BY c.start_date DESC";
$db->prepare($sql);
$db->execute();
$currentChallenges = $db->fetchAll();

// 최근 크롤링 실패 목록
$sql = "SELECT cl.*, p.nickname, p.blog_url
        FROM crawl_logs cl
        LEFT JOIN participants p ON cl.participant_id = p.id
        WHERE cl.status = 'failed'
        AND cl.crawl_date >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        ORDER BY cl.id DESC
        LIMIT 5";
$db->prepare($sql);
$db->execute();
$failedCrawls = $db->fetchAll();
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>대시보드 - <?php echo SITE_NAME; ?></title>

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
                        <a class="nav-link active" href="/admin/dashboard.php">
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
                            <li>
                                <a class="dropdown-item" href="/admin/profile.php">
                                    <i class="bi bi-person"></i> 프로필
                                </a>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item" href="/admin/logout.php">
                                    <i class="bi bi-box-arrow-right"></i> 로그아웃
                                </a>
                            </li>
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
                    <i class="bi bi-speedometer2"></i> 대시보드
                </h1>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="/admin/">관리자</a></li>
                        <li class="breadcrumb-item active">대시보드</li>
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
            <div class="col-md-3">
                <div class="card border-primary">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-2">활성 챌린지</h6>
                                <h2 class="mb-0"><?php echo number_format($activeChallenges); ?></h2>
                            </div>
                            <div class="text-primary">
                                <i class="bi bi-trophy" style="font-size: 2rem;"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card border-success">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-2">전체 참가자</h6>
                                <h2 class="mb-0"><?php echo number_format($totalParticipants); ?></h2>
                            </div>
                            <div class="text-success">
                                <i class="bi bi-people" style="font-size: 2rem;"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card border-info">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-2">오늘 검증</h6>
                                <h2 class="mb-0"><?php echo number_format($todayChecks); ?></h2>
                            </div>
                            <div class="text-info">
                                <i class="bi bi-check-circle" style="font-size: 2rem;"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card border-warning">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-2">성공률</h6>
                                <h2 class="mb-0"><?php echo $successRate; ?>%</h2>
                            </div>
                            <div class="text-warning">
                                <i class="bi bi-graph-up" style="font-size: 2rem;"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- 진행중인 챌린지 -->
            <div class="col-lg-6 mb-4">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">
                            <i class="bi bi-trophy"></i> 진행중인 챌린지
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($currentChallenges)): ?>
                            <p class="text-muted">진행중인 챌린지가 없습니다.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>챌린지명</th>
                                            <th>참가자</th>
                                            <th>기간</th>
                                            <th>관리</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($currentChallenges as $challenge): ?>
                                            <tr>
                                                <td><?php echo e($challenge['name']); ?></td>
                                                <td>
                                                    <span class="badge bg-success">
                                                        <?php echo $challenge['participant_count']; ?>명
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php echo formatDate($challenge['start_date'], 'Y.m.d'); ?> ~
                                                    <?php echo formatDate($challenge['end_date'], 'Y.m.d'); ?>
                                                </td>
                                                <td>
                                                    <a href="/admin/challenges-view.php?id=<?php echo $challenge['id']; ?>"
                                                       class="btn btn-sm btn-outline-primary">
                                                        <i class="bi bi-eye"></i>
                                                    </a>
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

            <!-- 최근 활동 -->
            <div class="col-lg-6 mb-4">
                <div class="card">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0">
                            <i class="bi bi-clock-history"></i> 최근 활동
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($recentActivities)): ?>
                            <p class="text-muted">최근 활동이 없습니다.</p>
                        <?php else: ?>
                            <div class="activity-list">
                                <?php foreach ($recentActivities as $activity): ?>
                                    <div class="d-flex align-items-start mb-3">
                                        <div class="activity-icon me-3">
                                            <i class="bi bi-circle-fill text-primary"></i>
                                        </div>
                                        <div class="flex-grow-1">
                                            <div class="d-flex justify-content-between">
                                                <strong><?php echo e($activity['admin_name'] ?: '시스템'); ?></strong>
                                                <small class="text-muted">
                                                    <?php echo timeAgo($activity['created_at']); ?>
                                                </small>
                                            </div>
                                            <p class="mb-0 text-muted">
                                                <?php echo e($activity['action']); ?>
                                            </p>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- 크롤링 실패 목록 -->
        <?php if (!empty($failedCrawls)): ?>
            <div class="row">
                <div class="col-12">
                    <div class="card border-danger">
                        <div class="card-header bg-danger text-white">
                            <h5 class="mb-0">
                                <i class="bi bi-exclamation-triangle"></i> 최근 크롤링 실패
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>참가자</th>
                                            <th>블로그</th>
                                            <th>실패 시간</th>
                                            <th>에러 메시지</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($failedCrawls as $crawl): ?>
                                            <tr>
                                                <td><?php echo e($crawl['nickname']); ?></td>
                                                <td>
                                                    <a href="<?php echo e($crawl['blog_url']); ?>" target="_blank">
                                                        <?php echo e($crawl['blog_url']); ?>
                                                    </a>
                                                </td>
                                                <td><?php echo timeAgo($crawl['created_at']); ?></td>
                                                <td>
                                                    <span class="text-danger">
                                                        <?php echo e($crawl['error_message']); ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Custom JS -->
    <script src="../assets/js/admin.js"></script>

    <script>
        // 자동 새로고침 (5분마다)
        setTimeout(() => {
            location.reload();
        }, 5 * 60 * 1000);
    </script>
</body>
</html>