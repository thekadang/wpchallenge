<?php
/**
 * 챌린지 기수 관리 페이지
 */

require_once '../includes/config.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';

// 세션 시작 및 로그인 확인
initSession();
requireLogin();

$db = Database::getInstance();

// 액션 처리
$action = $_GET['action'] ?? 'list';
$message = '';
$error = '';

// 챌린지 상태 변경 처리
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_status'])) {
    if (!validateCSRFToken($_POST['csrf_token'])) {
        $error = 'CSRF 토큰이 유효하지 않습니다.';
    } else {
        $challengeId = (int)$_POST['challenge_id'];
        $newStatus = $_POST['status'];

        $sql = "UPDATE challenges SET status = :status WHERE id = :id";
        $db->prepare($sql);
        $db->bind(':status', $newStatus);
        $db->bind(':id', $challengeId);

        if ($db->execute()) {
            $message = '챌린지 상태가 변경되었습니다.';
            logActivity('챌린지 상태 변경', 'challenge', $_SESSION['admin_id']);
        } else {
            $error = '상태 변경에 실패했습니다.';
        }
    }
}

// 챌린지 목록 조회
$sql = "SELECT c.*,
        COUNT(DISTINCT p.id) as participant_count,
        COUNT(DISTINCT CASE WHEN p.status = 'active' THEN p.id END) as active_participants,
        COUNT(DISTINCT CASE WHEN p.status = 'completed' THEN p.id END) as completed_participants,
        COUNT(DISTINCT CASE WHEN p.status = 'failed' THEN p.id END) as failed_participants
        FROM challenges c
        LEFT JOIN participants p ON c.id = p.challenge_id
        GROUP BY c.id
        ORDER BY c.id DESC";

$db->prepare($sql);
$db->execute();
$challenges = $db->fetchAll();
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>기수 관리 - <?php echo SITE_NAME; ?></title>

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
                    <i class="bi bi-trophy"></i> 챌린지 기수 관리
                </h1>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="/admin/">관리자</a></li>
                        <li class="breadcrumb-item active">기수 관리</li>
                    </ol>
                </nav>
            </div>
            <div class="col-auto">
                <a href="/admin/challenges-add.php" class="btn btn-primary">
                    <i class="bi bi-plus-circle"></i> 새 기수 추가
                </a>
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

        <!-- 챌린지 목록 -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">챌린지 목록</h5>
            </div>
            <div class="card-body">
                <?php if (empty($challenges)): ?>
                    <p class="text-muted">등록된 챌린지가 없습니다.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>챌린지명</th>
                                    <th>기간</th>
                                    <th>상태</th>
                                    <th>참가자</th>
                                    <th>단계 수</th>
                                    <th>생성일</th>
                                    <th>관리</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($challenges as $challenge): ?>
                                    <tr>
                                        <td><?php echo $challenge['id']; ?></td>
                                        <td>
                                            <strong><?php echo e($challenge['name']); ?></strong>
                                            <?php if ($challenge['description']): ?>
                                                <br><small class="text-muted">
                                                    <?php echo e(truncateText($challenge['description'], 50)); ?>
                                                </small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php echo formatDate($challenge['start_date'], 'Y.m.d'); ?><br>
                                            ~ <?php echo formatDate($challenge['end_date'], 'Y.m.d'); ?>
                                        </td>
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
                                        <td>
                                            <div>
                                                전체: <?php echo $challenge['participant_count']; ?>명<br>
                                                <small>
                                                    활성: <?php echo $challenge['active_participants']; ?> |
                                                    완료: <?php echo $challenge['completed_participants']; ?> |
                                                    실패: <?php echo $challenge['failed_participants']; ?>
                                                </small>
                                            </div>
                                        </td>
                                        <td><?php echo $challenge['total_stages']; ?>단계</td>
                                        <td><?php echo formatDate($challenge['created_at'], 'Y.m.d'); ?></td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <a href="/admin/challenges-view.php?id=<?php echo $challenge['id']; ?>"
                                                   class="btn btn-sm btn-outline-primary" title="상세보기">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                                <a href="/admin/challenges-edit.php?id=<?php echo $challenge['id']; ?>"
                                                   class="btn btn-sm btn-outline-warning" title="수정">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                <?php if ($challenge['status'] == 'pending'): ?>
                                                    <button type="button" class="btn btn-sm btn-outline-success"
                                                            onclick="changeStatus(<?php echo $challenge['id']; ?>, 'active')"
                                                            title="시작">
                                                        <i class="bi bi-play"></i>
                                                    </button>
                                                <?php elseif ($challenge['status'] == 'active'): ?>
                                                    <button type="button" class="btn btn-sm btn-outline-danger"
                                                            onclick="changeStatus(<?php echo $challenge['id']; ?>, 'completed')"
                                                            title="종료">
                                                        <i class="bi bi-stop"></i>
                                                    </button>
                                                <?php endif; ?>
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

    <!-- 상태 변경 모달 -->
    <div class="modal fade" id="statusModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title">챌린지 상태 변경</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <p>챌린지 상태를 변경하시겠습니까?</p>
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        <input type="hidden" name="challenge_id" id="statusChallengeId">
                        <input type="hidden" name="status" id="statusValue">
                        <input type="hidden" name="change_status" value="1">
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">취소</button>
                        <button type="submit" class="btn btn-primary">변경</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        function changeStatus(challengeId, status) {
            document.getElementById('statusChallengeId').value = challengeId;
            document.getElementById('statusValue').value = status;
            new bootstrap.Modal(document.getElementById('statusModal')).show();
        }
    </script>
</body>
</html>