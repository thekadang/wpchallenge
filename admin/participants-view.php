<?php
/**
 * 참가자 상세보기 페이지
 * Participant View Page
 */

require_once '../includes/config.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';

// 세션 시작 및 로그인 확인
initSession();
requireLogin();

$db = Database::getInstance();

// 참가자 ID 확인
$participantId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($participantId <= 0) {
    $_SESSION['flash_error'] = '잘못된 참가자 ID입니다.';
    header('Location: /admin/participants.php');
    exit;
}

// 참가자 정보 조회
$sql = "SELECT p.*, c.name as challenge_name, c.start_date, c.end_date
        FROM participants p
        INNER JOIN challenges c ON p.challenge_id = c.id
        WHERE p.id = :id";
$db->prepare($sql);
$db->bind(':id', $participantId);
$db->execute();
$participant = $db->fetch();

if (!$participant) {
    $_SESSION['flash_error'] = '참가자를 찾을 수 없습니다.';
    header('Location: /admin/participants.php');
    exit;
}

// 일일 검증 결과 통계
$sql = "SELECT
        COUNT(*) as total_checks,
        COUNT(CASE WHEN is_success = 1 THEN 1 END) as success_count,
        COUNT(CASE WHEN is_success = 0 THEN 1 END) as fail_count
        FROM daily_checks
        WHERE participant_id = :participant_id";
$db->prepare($sql);
$db->bind(':participant_id', $participantId);
$db->execute();
$stats = $db->fetch();

$successRate = calculateSuccessRate($stats['success_count'], $stats['total_checks']);

// 최근 일일 검증 결과 (최근 30일)
$sql = "SELECT *
        FROM daily_checks
        WHERE participant_id = :participant_id
        ORDER BY check_date DESC
        LIMIT 30";
$db->prepare($sql);
$db->bind(':participant_id', $participantId);
$db->execute();
$dailyChecks = $db->fetchAll();

// Flash 메시지 확인
$flashMessage = $_SESSION['flash_message'] ?? '';
unset($_SESSION['flash_message']);
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($participant['nickname']); ?> - <?php echo SITE_NAME; ?></title>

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
                        <a class="nav-link active" href="/admin/participants.php">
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
                    <i class="bi bi-person"></i> <?php echo e($participant['nickname']); ?>
                </h1>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="/admin/">관리자</a></li>
                        <li class="breadcrumb-item"><a href="/admin/participants.php">참가자 관리</a></li>
                        <li class="breadcrumb-item active">상세보기</li>
                    </ol>
                </nav>
            </div>
            <div class="col-auto">
                <a href="/admin/participants-edit.php?id=<?php echo $participantId; ?>" class="btn btn-warning">
                    <i class="bi bi-pencil"></i> 수정
                </a>
                <a href="/admin/participants.php" class="btn btn-secondary">
                    <i class="bi bi-arrow-left"></i> 목록
                </a>
            </div>
        </div>

        <?php if ($flashMessage): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo e($flashMessage); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row">
            <!-- 기본 정보 -->
            <div class="col-lg-6 mb-4">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="bi bi-info-circle"></i> 기본 정보</h5>
                    </div>
                    <div class="card-body">
                        <table class="table table-borderless mb-0">
                            <tr>
                                <th width="30%">닉네임:</th>
                                <td><?php echo e($participant['nickname']); ?></td>
                            </tr>
                            <tr>
                                <th>이메일:</th>
                                <td><?php echo e($participant['email']); ?></td>
                            </tr>
                            <tr>
                                <th>블로그 URL:</th>
                                <td>
                                    <a href="<?php echo e($participant['blog_url']); ?>" target="_blank">
                                        <?php echo e($participant['blog_url']); ?>
                                        <i class="bi bi-box-arrow-up-right"></i>
                                    </a>
                                </td>
                            </tr>
                            <tr>
                                <th>챌린지:</th>
                                <td>
                                    <a href="/admin/challenges-view.php?id=<?php echo $participant['challenge_id']; ?>">
                                        <?php echo e($participant['challenge_name']); ?>
                                    </a>
                                </td>
                            </tr>
                            <tr>
                                <th>상태:</th>
                                <td>
                                    <?php
                                    $statusBadge = [
                                        'active' => 'bg-success',
                                        'completed' => 'bg-primary',
                                        'failed' => 'bg-danger',
                                        'paused' => 'bg-warning'
                                    ];
                                    $statusText = [
                                        'active' => '진행중',
                                        'completed' => '완료',
                                        'failed' => '실패',
                                        'paused' => '일시중지'
                                    ];
                                    ?>
                                    <span class="badge <?php echo $statusBadge[$participant['status']] ?? 'bg-secondary'; ?>">
                                        <?php echo $statusText[$participant['status']] ?? '알 수 없음'; ?>
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <th>등록일:</th>
                                <td><?php echo formatDate($participant['created_at'], 'Y.m.d H:i'); ?></td>
                            </tr>
                            <?php if ($participant['updated_at']): ?>
                                <tr>
                                    <th>수정일:</th>
                                    <td><?php echo formatDate($participant['updated_at'], 'Y.m.d H:i'); ?></td>
                                </tr>
                            <?php endif; ?>
                        </table>
                    </div>
                </div>
            </div>

            <!-- 통계 -->
            <div class="col-lg-6 mb-4">
                <div class="card">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="bi bi-bar-chart"></i> 검증 통계</h5>
                    </div>
                    <div class="card-body">
                        <div class="row text-center mb-3">
                            <div class="col-4">
                                <h2 class="mb-0"><?php echo $stats['total_checks']; ?></h2>
                                <small class="text-muted">전체 검증</small>
                            </div>
                            <div class="col-4">
                                <h2 class="mb-0 text-success"><?php echo $stats['success_count']; ?></h2>
                                <small class="text-muted">성공</small>
                            </div>
                            <div class="col-4">
                                <h2 class="mb-0 text-danger"><?php echo $stats['fail_count']; ?></h2>
                                <small class="text-muted">실패</small>
                            </div>
                        </div>
                        <div class="progress" style="height: 25px;">
                            <div class="progress-bar bg-success" role="progressbar"
                                 style="width: <?php echo $successRate; ?>%"
                                 aria-valuenow="<?php echo $successRate; ?>" aria-valuemin="0" aria-valuemax="100">
                                <?php echo $successRate; ?>%
                            </div>
                        </div>
                        <p class="text-center mt-2 mb-0">성공률: <strong><?php echo $successRate; ?>%</strong></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- 최근 일일 검증 결과 -->
        <div class="card">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0"><i class="bi bi-calendar-check"></i> 최근 일일 검증 결과 (최근 30일)</h5>
            </div>
            <div class="card-body">
                <?php if (empty($dailyChecks)): ?>
                    <p class="text-muted">검증 결과가 없습니다.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>검증 날짜</th>
                                    <th>포스트 수</th>
                                    <th>총 글자수</th>
                                    <th>평균 글자수</th>
                                    <th>결과</th>
                                    <th>비고</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($dailyChecks as $check): ?>
                                    <tr class="<?php echo $check['is_success'] ? 'table-success' : 'table-danger'; ?>">
                                        <td><?php echo formatDate($check['check_date'], 'Y.m.d'); ?></td>
                                        <td><?php echo $check['posts_count']; ?>개</td>
                                        <td><?php echo number_format($check['total_chars']); ?>자</td>
                                        <td>
                                            <?php
                                            $avgChars = $check['posts_count'] > 0 ? floor($check['total_chars'] / $check['posts_count']) : 0;
                                            echo number_format($avgChars);
                                            ?>자
                                        </td>
                                        <td>
                                            <?php if ($check['is_success']): ?>
                                                <span class="badge bg-success">성공</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger">실패</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($check['notes']): ?>
                                                <small><?php echo e($check['notes']); ?></small>
                                            <?php else: ?>
                                                -
                                            <?php endif; ?>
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
