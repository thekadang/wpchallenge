<?php
/**
 * 참가자 관리 페이지
 */

require_once '../includes/config.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';

// 세션 시작 및 로그인 확인
initSession();
requireLogin();

$db = Database::getInstance();

// 필터링 파라미터
$challengeId = isset($_GET['challenge_id']) ? (int)$_GET['challenge_id'] : 0;
$status = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';

// 참가자 상태 변경 처리
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_status'])) {
    if (!validateCSRFToken($_POST['csrf_token'])) {
        $error = 'CSRF 토큰이 유효하지 않습니다.';
    } else {
        $participantId = (int)$_POST['participant_id'];
        $newStatus = $_POST['status'];

        $sql = "UPDATE participants SET status = :status WHERE id = :id";
        $db->prepare($sql);
        $db->bind(':status', $newStatus);
        $db->bind(':id', $participantId);

        if ($db->execute()) {
            $message = '참가자 상태가 변경되었습니다.';
            logActivity('참가자 상태 변경', 'participant', $_SESSION['admin_id']);
        } else {
            $error = '상태 변경에 실패했습니다.';
        }
    }
}

// 참가자 목록 조회
$sql = "SELECT p.*, c.name as challenge_name,
        (SELECT COUNT(*) FROM daily_checks WHERE participant_id = p.id AND is_success = 1) as success_days,
        (SELECT COUNT(*) FROM daily_checks WHERE participant_id = p.id AND is_success = 0) as fail_days,
        (SELECT MAX(check_date) FROM daily_checks WHERE participant_id = p.id) as last_check_date
        FROM participants p
        INNER JOIN challenges c ON p.challenge_id = c.id
        WHERE 1=1";

$params = [];

if ($challengeId > 0) {
    $sql .= " AND p.challenge_id = :challenge_id";
    $params[':challenge_id'] = $challengeId;
}

if ($status) {
    $sql .= " AND p.status = :status";
    $params[':status'] = $status;
}

if ($search) {
    $sql .= " AND (p.nickname LIKE :search OR p.email LIKE :search OR p.blog_url LIKE :search)";
    $params[':search'] = '%' . $search . '%';
}

// created_at 컬럼이 없을 수 있으므로 id로 정렬
$sql .= " ORDER BY p.id DESC";

// Prepare 실패 체크
if (!$db->prepare($sql)) {
    die('데이터베이스 에러: 쿼리 준비 실패. participants 또는 challenges 테이블이 존재하는지 확인하세요. <br>에러: ' . $db->getError());
}

foreach ($params as $key => $value) {
    $db->bind($key, $value);
}

if (!$db->execute()) {
    die('데이터베이스 에러: 쿼리 실행 실패. 로그를 확인하세요. <br>에러: ' . $db->getError());
}

$participants = $db->fetchAll();

// 챌린지 목록 조회 (필터용)
$sql = "SELECT id, name FROM challenges ORDER BY id DESC";

if (!$db->prepare($sql)) {
    die('데이터베이스 에러: challenges 테이블 조회 실패. 테이블이 존재하는지 확인하세요. <br>에러: ' . $db->getError());
}

if (!$db->execute()) {
    die('데이터베이스 에러: 쿼리 실행 실패. <br>에러: ' . $db->getError());
}

$challenges = $db->fetchAll();
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>참가자 관리 - <?php echo SITE_NAME; ?></title>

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
                    <i class="bi bi-people"></i> 참가자 관리
                </h1>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="/admin/">관리자</a></li>
                        <li class="breadcrumb-item active">참가자 관리</li>
                    </ol>
                </nav>
            </div>
            <div class="col-auto">
                <a href="/admin/participants-add.php" class="btn btn-primary">
                    <i class="bi bi-plus-circle"></i> 참가자 추가
                </a>
            </div>
        </div>

        <!-- 필터 -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">챌린지</label>
                        <select name="challenge_id" class="form-select">
                            <option value="">전체</option>
                            <?php foreach ($challenges as $challenge): ?>
                                <option value="<?php echo $challenge['id']; ?>"
                                        <?php echo $challengeId == $challenge['id'] ? 'selected' : ''; ?>>
                                    <?php echo e($challenge['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">상태</label>
                        <select name="status" class="form-select">
                            <option value="">전체</option>
                            <option value="active" <?php echo $status == 'active' ? 'selected' : ''; ?>>활성</option>
                            <option value="completed" <?php echo $status == 'completed' ? 'selected' : ''; ?>>완료</option>
                            <option value="failed" <?php echo $status == 'failed' ? 'selected' : ''; ?>>실패</option>
                            <option value="withdrawn" <?php echo $status == 'withdrawn' ? 'selected' : ''; ?>>탈퇴</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">검색</label>
                        <input type="text" name="search" class="form-control"
                               placeholder="닉네임, 이메일, 블로그 URL" value="<?php echo e($search); ?>">
                    </div>
                    <div class="col-md-3 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary me-2">
                            <i class="bi bi-search"></i> 검색
                        </button>
                        <a href="/admin/participants.php" class="btn btn-secondary">
                            <i class="bi bi-arrow-clockwise"></i> 초기화
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <?php if (isset($message)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo e($message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo e($error); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- 참가자 목록 -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    참가자 목록
                    <span class="badge bg-primary"><?php echo count($participants); ?>명</span>
                </h5>
            </div>
            <div class="card-body">
                <?php if (empty($participants)): ?>
                    <p class="text-muted">등록된 참가자가 없습니다.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>참가자 정보</th>
                                    <th>챌린지</th>
                                    <th>블로그</th>
                                    <th>진행 상황</th>
                                    <th>상태</th>
                                    <th>가입일</th>
                                    <th>관리</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($participants as $participant): ?>
                                    <tr>
                                        <td><?php echo $participant['id']; ?></td>
                                        <td>
                                            <strong><?php echo e($participant['nickname']); ?></strong><br>
                                            <small class="text-muted"><?php echo e($participant['email']); ?></small>
                                        </td>
                                        <td><?php echo e($participant['challenge_name']); ?></td>
                                        <td>
                                            <a href="<?php echo e($participant['blog_url']); ?>" target="_blank">
                                                <?php echo e(parse_url($participant['blog_url'], PHP_URL_HOST)); ?>
                                                <i class="bi bi-box-arrow-up-right small"></i>
                                            </a>
                                        </td>
                                        <td>
                                            <div class="progress mb-1" style="height: 20px;">
                                                <?php
                                                $total = $participant['success_days'] + $participant['fail_days'];
                                                $successRate = $total > 0 ? round(($participant['success_days'] / $total) * 100) : 0;
                                                ?>
                                                <div class="progress-bar bg-success" role="progressbar"
                                                     style="width: <?php echo $successRate; ?>%">
                                                    <?php echo $successRate; ?>%
                                                </div>
                                            </div>
                                            <small>
                                                성공: <?php echo $participant['success_days']; ?>일 |
                                                실패: <?php echo $participant['fail_days']; ?>일
                                                <?php if ($participant['last_check_date']): ?>
                                                    <br>최종: <?php echo formatDate($participant['last_check_date'], 'Y.m.d'); ?>
                                                <?php endif; ?>
                                            </small>
                                        </td>
                                        <td>
                                            <?php
                                            $statusBadge = [
                                                'active' => 'bg-success',
                                                'completed' => 'bg-primary',
                                                'failed' => 'bg-danger',
                                                'withdrawn' => 'bg-secondary'
                                            ];
                                            $statusText = [
                                                'active' => '활성',
                                                'completed' => '완료',
                                                'failed' => '실패',
                                                'withdrawn' => '탈퇴'
                                            ];
                                            ?>
                                            <span class="badge <?php echo $statusBadge[$participant['status']]; ?>">
                                                <?php echo $statusText[$participant['status']]; ?>
                                            </span>
                                        </td>
                                        <td><?php echo formatDate($participant['created_at'], 'Y.m.d'); ?></td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <a href="/admin/participants-view.php?id=<?php echo $participant['id']; ?>"
                                                   class="btn btn-sm btn-outline-primary" title="상세보기">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                                <a href="/admin/participants-edit.php?id=<?php echo $participant['id']; ?>"
                                                   class="btn btn-sm btn-outline-warning" title="수정">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                <button type="button" class="btn btn-sm btn-outline-info"
                                                        onclick="checkPosts(<?php echo $participant['id']; ?>)"
                                                        title="즉시 크롤링">
                                                    <i class="bi bi-arrow-repeat"></i>
                                                </button>
                                            </div>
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

    <script>
        function checkPosts(participantId) {
            if (confirm('즉시 크롤링을 실행하시겠습니까?')) {
                // AJAX로 크롤링 요청
                fetch('/admin/api/crawl.php?participant_id=' + participantId)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            alert('크롤링이 완료되었습니다.');
                            location.reload();
                        } else {
                            alert('크롤링 실패: ' + data.error);
                        }
                    })
                    .catch(error => {
                        alert('크롤링 요청 중 오류가 발생했습니다.');
                    });
            }
        }
    </script>
</body>
</html>