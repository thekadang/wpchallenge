<?php
/**
 * 챌린지 상세보기 페이지
 * Challenge View Page
 */

require_once '../includes/config.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';

// 세션 시작 및 로그인 확인
initSession();
requireLogin();

$db = Database::getInstance();

// 챌린지 ID 확인
$challengeId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($challengeId <= 0) {
    $_SESSION['flash_error'] = '잘못된 챌린지 ID입니다.';
    header('Location: /admin/challenges.php');
    exit;
}

// 챌린지 정보 조회
$sql = "SELECT * FROM challenges WHERE id = :id";
$db->prepare($sql);
$db->bind(':id', $challengeId);
$db->execute();
$challenge = $db->fetch();

if (!$challenge) {
    $_SESSION['flash_error'] = '챌린지를 찾을 수 없습니다.';
    header('Location: /admin/challenges.php');
    exit;
}

// 단계별 정보 조회
$sql = "SELECT * FROM challenge_stages WHERE challenge_id = :challenge_id ORDER BY stage_number ASC";

if (!$db->prepare($sql)) {
    die('데이터베이스 에러: 단계별 정보 조회 실패. challenge_stages 테이블이 존재하는지 확인하세요. <br>에러: ' . $db->getError());
}

$db->bind(':challenge_id', $challengeId);

if (!$db->execute()) {
    die('데이터베이스 에러: 단계별 정보 조회 실패. <br>에러: ' . $db->getError());
}

$stages = $db->fetchAll();

// 참가자 통계 조회
$sql = "SELECT
        COUNT(*) as total_participants,
        COUNT(CASE WHEN status = 'active' THEN 1 END) as active_participants,
        COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_participants,
        COUNT(CASE WHEN status = 'failed' THEN 1 END) as failed_participants
        FROM participants
        WHERE challenge_id = :challenge_id";
$db->prepare($sql);
$db->bind(':challenge_id', $challengeId);
$db->execute();
$participantStats = $db->fetch();

// 참가자 목록 조회
$sql = "SELECT p.*,
        (SELECT COUNT(*) FROM daily_checks WHERE participant_id = p.id AND is_success = 1) as success_days,
        (SELECT COUNT(*) FROM daily_checks WHERE participant_id = p.id AND is_success = 0) as fail_days
        FROM participants p
        WHERE p.challenge_id = :challenge_id
        ORDER BY p.id DESC
        LIMIT 10";
$db->prepare($sql);
$db->bind(':challenge_id', $challengeId);
$db->execute();
$participants = $db->fetchAll();

// Flash 메시지 확인
$flashMessage = $_SESSION['flash_message'] ?? '';
$flashError = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_message'], $_SESSION['flash_error']);
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($challenge['name']); ?> - <?php echo SITE_NAME; ?></title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
    <!-- 네비게이션 (이전 파일들과 동일) -->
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
                        <a class="nav-link active" href="/admin/challenges.php">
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
                    <i class="bi bi-trophy"></i> <?php echo e($challenge['name']); ?>
                </h1>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="/admin/">관리자</a></li>
                        <li class="breadcrumb-item"><a href="/admin/challenges.php">기수 관리</a></li>
                        <li class="breadcrumb-item active">상세보기</li>
                    </ol>
                </nav>
            </div>
            <div class="col-auto">
                <a href="/admin/challenges-edit.php?id=<?php echo $challengeId; ?>" class="btn btn-warning">
                    <i class="bi bi-pencil"></i> 수정
                </a>
                <a href="/admin/challenges.php" class="btn btn-secondary">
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

        <?php if ($flashError): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo e($flashError); ?>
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
                                <th width="30%">챌린지명:</th>
                                <td><?php echo e($challenge['name']); ?></td>
                            </tr>
                            <tr>
                                <th>설명:</th>
                                <td><?php echo e($challenge['description'] ?: '-'); ?></td>
                            </tr>
                            <tr>
                                <th>기간:</th>
                                <td>
                                    <?php echo formatDate($challenge['start_date'], 'Y.m.d'); ?> ~
                                    <?php echo formatDate($challenge['end_date'], 'Y.m.d'); ?>
                                </td>
                            </tr>
                            <tr>
                                <th>총 일수:</th>
                                <td><?php echo $challenge['total_days']; ?>일</td>
                            </tr>
                            <tr>
                                <th>단계 수:</th>
                                <td><?php echo $challenge['total_stages']; ?>단계</td>
                            </tr>
                            <tr>
                                <th>상태:</th>
                                <td>
                                    <?php
                                    $statusBadge = [
                                        'pending' => 'bg-secondary',
                                        'active' => 'bg-success',
                                        'completed' => 'bg-primary',
                                        'cancelled' => 'bg-danger'
                                    ];
                                    $statusText = [
                                        'pending' => '대기중',
                                        'active' => '진행중',
                                        'completed' => '완료',
                                        'cancelled' => '취소'
                                    ];
                                    ?>
                                    <span class="badge <?php echo $statusBadge[$challenge['status']]; ?>">
                                        <?php echo $statusText[$challenge['status']]; ?>
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <th>생성일:</th>
                                <td><?php echo formatDate($challenge['created_at'], 'Y.m.d H:i'); ?></td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>

            <!-- 참가자 통계 -->
            <div class="col-lg-6 mb-4">
                <div class="card">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="bi bi-bar-chart"></i> 참가자 통계</h5>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-6 mb-3">
                                <h2 class="mb-0"><?php echo $participantStats['total_participants']; ?></h2>
                                <small class="text-muted">전체 참가자</small>
                            </div>
                            <div class="col-6 mb-3">
                                <h2 class="mb-0 text-success"><?php echo $participantStats['active_participants']; ?></h2>
                                <small class="text-muted">진행중</small>
                            </div>
                            <div class="col-6">
                                <h2 class="mb-0 text-primary"><?php echo $participantStats['completed_participants']; ?></h2>
                                <small class="text-muted">완료</small>
                            </div>
                            <div class="col-6">
                                <h2 class="mb-0 text-danger"><?php echo $participantStats['failed_participants']; ?></h2>
                                <small class="text-muted">실패</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 단계별 설정 -->
        <div class="card mb-4">
            <div class="card-header bg-warning text-dark">
                <h5 class="mb-0"><i class="bi bi-bar-chart-steps"></i> 단계별 설정</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>단계</th>
                                <th>기간 (Day)</th>
                                <th>일일 최소 포스팅 수</th>
                                <th>최소 글자수</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($stages)): ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted">
                                        등록된 단계 설정이 없습니다.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($stages as $stage): ?>
                                    <tr>
                                        <td><strong><?php echo e($stage['stage_number'] ?? '-'); ?>단계</strong></td>
                                        <td><?php echo e($stage['start_day'] ?? '-'); ?> ~ <?php echo e($stage['end_day'] ?? '-'); ?>일</td>
                                        <td><?php echo e($stage['min_posts_per_day'] ?? '-'); ?>개/일</td>
                                        <td><?php echo number_format($stage['min_chars_per_post'] ?? 0); ?>자/포스트</td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- 최근 참가자 목록 -->
        <div class="card">
            <div class="card-header bg-info text-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-people"></i> 최근 참가자 (최대 10명)</h5>
                <a href="/admin/participants.php?challenge_id=<?php echo $challengeId; ?>" class="btn btn-sm btn-light">
                    <i class="bi bi-plus-circle"></i> 참가자 추가
                </a>
            </div>
            <div class="card-body">
                <?php if (empty($participants)): ?>
                    <p class="text-muted">등록된 참가자가 없습니다.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>닉네임</th>
                                    <th>블로그 URL</th>
                                    <th>상태</th>
                                    <th>성공/실패</th>
                                    <th>등록일</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($participants as $participant): ?>
                                    <tr>
                                        <td><?php echo e($participant['nickname']); ?></td>
                                        <td>
                                            <a href="<?php echo e($participant['blog_url']); ?>" target="_blank">
                                                <?php echo e(truncateText($participant['blog_url'], 40)); ?>
                                            </a>
                                        </td>
                                        <td>
                                            <?php
                                            $pStatusBadge = [
                                                'active' => 'bg-success',
                                                'completed' => 'bg-primary',
                                                'failed' => 'bg-danger',
                                                'paused' => 'bg-warning'
                                            ];
                                            $pStatusText = [
                                                'active' => '진행중',
                                                'completed' => '완료',
                                                'failed' => '실패',
                                                'paused' => '일시중지'
                                            ];
                                            ?>
                                            <span class="badge <?php echo $pStatusBadge[$participant['status']] ?? 'bg-secondary'; ?>">
                                                <?php echo $pStatusText[$participant['status']] ?? '알 수 없음'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="text-success"><?php echo $participant['success_days']; ?></span> /
                                            <span class="text-danger"><?php echo $participant['fail_days']; ?></span>
                                        </td>
                                        <td><?php echo formatDate($participant['created_at'], 'Y.m.d'); ?></td>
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
