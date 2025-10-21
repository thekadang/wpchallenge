<?php
/**
 * 챌린지 기수 수정 페이지
 * Challenge Edit Page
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

// 폼 제출 처리
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // CSRF 토큰 검증
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'CSRF 토큰이 유효하지 않습니다.';
    } else {
        // 입력값 검증 및 정제
        $name = cleanInput($_POST['name'] ?? '');
        $description = cleanInput($_POST['description'] ?? '');
        $startDate = $_POST['start_date'] ?? '';
        $endDate = $_POST['end_date'] ?? '';
        $totalDays = (int)($_POST['total_days'] ?? 0);
        $totalStages = (int)($_POST['total_stages'] ?? 0);
        $status = $_POST['status'] ?? 'pending';

        // 단계별 설정
        $newStages = [];
        for ($i = 1; $i <= $totalStages; $i++) {
            $newStages[] = [
                'stage_number' => $i,
                'start_day' => (int)($_POST["stage_{$i}_start_day"] ?? 0),
                'end_day' => (int)($_POST["stage_{$i}_end_day"] ?? 0),
                'min_posts_per_day' => (int)($_POST["stage_{$i}_min_posts"] ?? 0),
                'min_chars_per_post' => (int)($_POST["stage_{$i}_min_chars"] ?? 0)
            ];
        }

        // 유효성 검증
        $errors = [];

        if (empty($name)) {
            $errors[] = '챌린지명을 입력하세요.';
        }

        if (empty($startDate)) {
            $errors[] = '시작일을 선택하세요.';
        }

        if (empty($endDate)) {
            $errors[] = '종료일을 선택하세요.';
        }

        if ($startDate && $endDate && $startDate >= $endDate) {
            $errors[] = '종료일은 시작일보다 이후여야 합니다.';
        }

        if ($totalDays <= 0) {
            $errors[] = '총 일수는 1일 이상이어야 합니다.';
        }

        if ($totalStages <= 0 || $totalStages > 10) {
            $errors[] = '단계 수는 1~10 사이여야 합니다.';
        }

        // 단계별 검증
        foreach ($newStages as $stage) {
            if ($stage['start_day'] <= 0 || $stage['end_day'] <= 0) {
                $errors[] = "{$stage['stage_number']}단계: 시작일/종료일을 올바르게 입력하세요.";
            }

            if ($stage['start_day'] >= $stage['end_day']) {
                $errors[] = "{$stage['stage_number']}단계: 종료일은 시작일보다 이후여야 합니다.";
            }

            if ($stage['min_posts_per_day'] <= 0) {
                $errors[] = "{$stage['stage_number']}단계: 최소 포스팅 수는 1개 이상이어야 합니다.";
            }

            if ($stage['min_chars_per_post'] < 100) {
                $errors[] = "{$stage['stage_number']}단계: 최소 글자수는 100자 이상이어야 합니다.";
            }
        }

        if (!empty($errors)) {
            $error = implode('<br>', $errors);
        } else {
            // 트랜잭션 시작
            try {
                $db->beginTransaction();

                // 챌린지 수정
                $sql = "UPDATE challenges
                        SET name = :name, description = :description, start_date = :start_date,
                            end_date = :end_date, total_days = :total_days, total_stages = :total_stages,
                            status = :status, updated_at = NOW()
                        WHERE id = :id";

                $db->prepare($sql);
                $db->bind(':name', $name);
                $db->bind(':description', $description);
                $db->bind(':start_date', $startDate);
                $db->bind(':end_date', $endDate);
                $db->bind(':total_days', $totalDays);
                $db->bind(':total_stages', $totalStages);
                $db->bind(':status', $status);
                $db->bind(':id', $challengeId);
                $db->execute();

                // 기존 단계 삭제
                $sql = "DELETE FROM challenge_stages WHERE challenge_id = :challenge_id";
                $db->prepare($sql);
                $db->bind(':challenge_id', $challengeId);
                $db->execute();

                // 새 단계 추가
                foreach ($newStages as $stage) {
                    $sql = "INSERT INTO challenge_stages
                            (challenge_id, stage_number, start_day, end_day, min_posts_per_day, min_chars_per_post, created_at)
                            VALUES (:challenge_id, :stage_number, :start_day, :end_day, :min_posts_per_day, :min_chars_per_post, NOW())";

                    $db->prepare($sql);
                    $db->bind(':challenge_id', $challengeId);
                    $db->bind(':stage_number', $stage['stage_number']);
                    $db->bind(':start_day', $stage['start_day']);
                    $db->bind(':end_day', $stage['end_day']);
                    $db->bind(':min_posts_per_day', $stage['min_posts_per_day']);
                    $db->bind(':min_chars_per_post', $stage['min_chars_per_post']);
                    $db->execute();
                }

                $db->commit();

                // 활동 로그 기록
                logActivity("챌린지 수정: {$name}", 'challenge', $_SESSION['admin_id']);

                // 성공 메시지와 함께 상세 페이지로 리다이렉트
                $_SESSION['flash_message'] = '챌린지가 성공적으로 수정되었습니다.';
                header("Location: /admin/challenges-view.php?id={$challengeId}");
                exit;

            } catch (Exception $e) {
                $db->rollBack();
                $error = '챌린지 수정 중 오류가 발생했습니다: ' . $e->getMessage();
                logError("챌린지 수정 실패: " . $e->getMessage());
            }
        }
    }
}

// POST 데이터가 있으면 사용, 없으면 DB 데이터 사용
$formData = $_SERVER['REQUEST_METHOD'] == 'POST' ? $_POST : $challenge;
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>챌린지 수정 - <?php echo SITE_NAME; ?></title>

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
                    <i class="bi bi-pencil"></i> 챌린지 수정
                </h1>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="/admin/">관리자</a></li>
                        <li class="breadcrumb-item"><a href="/admin/challenges.php">기수 관리</a></li>
                        <li class="breadcrumb-item active">수정</li>
                    </ol>
                </nav>
            </div>
            <div class="col-auto">
                <a href="/admin/challenges-view.php?id=<?php echo $challengeId; ?>" class="btn btn-secondary">
                    <i class="bi bi-arrow-left"></i> 돌아가기
                </a>
            </div>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- 챌린지 수정 폼 -->
        <form method="POST" id="challengeForm">
            <?php echo csrfField(); ?>

            <!-- 기본 정보 -->
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">
                        <i class="bi bi-info-circle"></i> 기본 정보
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <label class="col-sm-2 col-form-label">챌린지명 <span class="text-danger">*</span></label>
                        <div class="col-sm-10">
                            <input type="text" class="form-control" name="name"
                                   value="<?php echo e($formData['name']); ?>"
                                   placeholder="예: 1기 블로그 포스팅 챌린지" required>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <label class="col-sm-2 col-form-label">설명</label>
                        <div class="col-sm-10">
                            <textarea class="form-control" name="description" rows="3"><?php echo e($formData['description']); ?></textarea>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <label class="col-sm-2 col-form-label">시작일 <span class="text-danger">*</span></label>
                        <div class="col-sm-4">
                            <input type="date" class="form-control" name="start_date"
                                   value="<?php echo e($formData['start_date']); ?>"
                                   id="startDate" required>
                        </div>

                        <label class="col-sm-2 col-form-label">종료일 <span class="text-danger">*</span></label>
                        <div class="col-sm-4">
                            <input type="date" class="form-control" name="end_date"
                                   value="<?php echo e($formData['end_date']); ?>"
                                   id="endDate" required>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <label class="col-sm-2 col-form-label">총 일수 <span class="text-danger">*</span></label>
                        <div class="col-sm-4">
                            <input type="number" class="form-control" name="total_days"
                                   value="<?php echo e($formData['total_days']); ?>"
                                   id="totalDays" min="1" max="365" required>
                        </div>

                        <label class="col-sm-2 col-form-label">단계 수 <span class="text-danger">*</span></label>
                        <div class="col-sm-4">
                            <input type="number" class="form-control" name="total_stages"
                                   value="<?php echo e($formData['total_stages']); ?>"
                                   id="totalStages" min="1" max="10" required>
                        </div>
                    </div>

                    <div class="row">
                        <label class="col-sm-2 col-form-label">상태</label>
                        <div class="col-sm-10">
                            <select class="form-select" name="status">
                                <option value="pending" <?php echo $formData['status'] == 'pending' ? 'selected' : ''; ?>>대기중</option>
                                <option value="active" <?php echo $formData['status'] == 'active' ? 'selected' : ''; ?>>진행중</option>
                                <option value="completed" <?php echo $formData['status'] == 'completed' ? 'selected' : ''; ?>>완료</option>
                                <option value="cancelled" <?php echo $formData['status'] == 'cancelled' ? 'selected' : ''; ?>>취소</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 단계별 설정 -->
            <div class="card mb-4">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0">
                        <i class="bi bi-bar-chart-steps"></i> 단계별 설정
                    </h5>
                </div>
                <div class="card-body">
                    <div id="stagesContainer">
                        <?php if (empty($stages)): ?>
                            <div class="alert alert-warning">
                                <i class="bi bi-exclamation-triangle"></i>
                                등록된 단계 설정이 없습니다. 챌린지 추가 시 자동으로 생성되었어야 합니다.
                            </div>
                        <?php else: ?>
                            <?php foreach ($stages as $stage): ?>
                                <div class="card mb-3 stage-card" data-stage="<?php echo e($stage['stage_number'] ?? 1); ?>">
                                    <div class="card-header bg-light">
                                        <strong>📌 <?php echo e($stage['stage_number'] ?? 1); ?>단계</strong>
                                    </div>
                                    <div class="card-body">
                                        <div class="row g-3">
                                            <div class="col-md-3">
                                                <label class="form-label">시작일 (Day)</label>
                                                <input type="number" class="form-control"
                                                       name="stage_<?php echo e($stage['stage_number'] ?? 1); ?>_start_day"
                                                       value="<?php echo e($stage['start_day'] ?? ''); ?>" required>
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label">종료일 (Day)</label>
                                                <input type="number" class="form-control"
                                                       name="stage_<?php echo e($stage['stage_number'] ?? 1); ?>_end_day"
                                                       value="<?php echo e($stage['end_day'] ?? ''); ?>" required>
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label">일일 최소 포스팅 수</label>
                                                <input type="number" class="form-control"
                                                       name="stage_<?php echo e($stage['stage_number'] ?? 1); ?>_min_posts"
                                                       value="<?php echo e($stage['min_posts_per_day'] ?? ''); ?>" required>
                                                <div class="form-text">개/일</div>
                                            </div>
                                        <div class="col-md-3">
                                            <label class="form-label">최소 글자수</label>
                                            <input type="number" class="form-control"
                                                   name="stage_<?php echo e($stage['stage_number'] ?? 1); ?>_min_chars"
                                                   value="<?php echo e($stage['min_chars_per_post'] ?? ''); ?>" required>
                                            <div class="form-text">자/포스트</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- 제출 버튼 -->
            <div class="text-end">
                <a href="/admin/challenges-view.php?id=<?php echo $challengeId; ?>" class="btn btn-secondary">
                    <i class="bi bi-x-circle"></i> 취소
                </a>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-circle"></i> 수정 저장
                </button>
            </div>
        </form>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <script>
        // 날짜 변경 시 총 일수 자동 계산
        $('#startDate, #endDate').on('change', function() {
            const startDate = new Date($('#startDate').val());
            const endDate = new Date($('#endDate').val());

            if (startDate && endDate && endDate > startDate) {
                const diffTime = Math.abs(endDate - startDate);
                const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24)) + 1;
                $('#totalDays').val(diffDays);
            }
        });

        // 폼 제출 전 검증
        $('#challengeForm').on('submit', function(e) {
            const startDate = new Date($('#startDate').val());
            const endDate = new Date($('#endDate').val());

            if (endDate <= startDate) {
                e.preventDefault();
                alert('종료일은 시작일보다 이후여야 합니다.');
                return false;
            }

            if (!confirm('챌린지 정보를 수정하시겠습니까?')) {
                e.preventDefault();
                return false;
            }

            return true;
        });
    </script>
</body>
</html>
