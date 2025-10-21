<?php
/**
 * 챌린지 기수 추가 페이지
 * Challenge Creation Page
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
        $stages = [];
        for ($i = 1; $i <= $totalStages; $i++) {
            $stages[] = [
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
        foreach ($stages as $stage) {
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

                // 챌린지 추가
                $sql = "INSERT INTO challenges (name, description, start_date, end_date, total_days, total_stages, status, created_at)
                        VALUES (:name, :description, :start_date, :end_date, :total_days, :total_stages, :status, NOW())";

                $db->prepare($sql);
                $db->bind(':name', $name);
                $db->bind(':description', $description);
                $db->bind(':start_date', $startDate);
                $db->bind(':end_date', $endDate);
                $db->bind(':total_days', $totalDays);
                $db->bind(':total_stages', $totalStages);
                $db->bind(':status', $status);
                $db->execute();

                $challengeId = $db->lastInsertId();

                // 단계별 설정 추가
                foreach ($stages as $stage) {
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
                logActivity("새 챌린지 생성: {$name}", 'challenge', $_SESSION['admin_id']);

                // 성공 메시지와 함께 목록 페이지로 리다이렉트
                $_SESSION['flash_message'] = '챌린지가 성공적으로 추가되었습니다.';
                header('Location: /admin/challenges.php');
                exit;

            } catch (Exception $e) {
                $db->rollBack();
                $error = '챌린지 추가 중 오류가 발생했습니다: ' . $e->getMessage();
                logError("챌린지 추가 실패: " . $e->getMessage());
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>챌린지 추가 - <?php echo SITE_NAME; ?></title>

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
                    <i class="bi bi-plus-circle"></i> 새 챌린지 추가
                </h1>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="/admin/">관리자</a></li>
                        <li class="breadcrumb-item"><a href="/admin/challenges.php">기수 관리</a></li>
                        <li class="breadcrumb-item active">추가</li>
                    </ol>
                </nav>
            </div>
            <div class="col-auto">
                <a href="/admin/challenges.php" class="btn btn-secondary">
                    <i class="bi bi-arrow-left"></i> 목록으로
                </a>
            </div>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- 챌린지 추가 폼 -->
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
                                   value="<?php echo e($_POST['name'] ?? ''); ?>"
                                   placeholder="예: 1기 블로그 포스팅 챌린지" required>
                            <div class="form-text">참가자들에게 표시될 챌린지 이름입니다.</div>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <label class="col-sm-2 col-form-label">설명</label>
                        <div class="col-sm-10">
                            <textarea class="form-control" name="description" rows="3"
                                      placeholder="챌린지에 대한 간단한 설명을 입력하세요."><?php echo e($_POST['description'] ?? ''); ?></textarea>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <label class="col-sm-2 col-form-label">시작일 <span class="text-danger">*</span></label>
                        <div class="col-sm-4">
                            <input type="date" class="form-control" name="start_date"
                                   value="<?php echo e($_POST['start_date'] ?? ''); ?>"
                                   id="startDate" required>
                        </div>

                        <label class="col-sm-2 col-form-label">종료일 <span class="text-danger">*</span></label>
                        <div class="col-sm-4">
                            <input type="date" class="form-control" name="end_date"
                                   value="<?php echo e($_POST['end_date'] ?? ''); ?>"
                                   id="endDate" required>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <label class="col-sm-2 col-form-label">총 일수 <span class="text-danger">*</span></label>
                        <div class="col-sm-4">
                            <input type="number" class="form-control" name="total_days"
                                   value="<?php echo e($_POST['total_days'] ?? '100'); ?>"
                                   id="totalDays" min="1" max="365" required>
                            <div class="form-text">챌린지 기간 (일).</div>
                        </div>

                        <label class="col-sm-2 col-form-label">단계 수 <span class="text-danger">*</span></label>
                        <div class="col-sm-4">
                            <input type="number" class="form-control" name="total_stages"
                                   value="<?php echo e($_POST['total_stages'] ?? '3'); ?>"
                                   id="totalStages" min="1" max="10" required>
                            <div class="form-text">챌린지를 나눌 단계 수 (1~10).</div>
                        </div>
                    </div>

                    <div class="row">
                        <label class="col-sm-2 col-form-label">상태</label>
                        <div class="col-sm-10">
                            <select class="form-select" name="status">
                                <option value="pending" <?php echo ($_POST['status'] ?? 'pending') == 'pending' ? 'selected' : ''; ?>>대기중</option>
                                <option value="active" <?php echo ($_POST['status'] ?? '') == 'active' ? 'selected' : ''; ?>>진행중</option>
                            </select>
                            <div class="form-text">'대기중'으로 생성 후 준비 완료 시 '진행중'으로 변경하세요.</div>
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
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle"></i>
                        <strong>단계 설정 예시:</strong> 100일 챌린지의 경우
                        <ul class="mb-0 mt-2">
                            <li>1단계: 1~30일, 1개/일, 800자 이상</li>
                            <li>2단계: 31~70일, 2개/일, 1,000자 이상</li>
                            <li>3단계: 71~100일, 3개/일, 1,200자 이상</li>
                        </ul>
                    </div>

                    <div id="stagesContainer">
                        <!-- 단계별 설정이 동적으로 추가됩니다 -->
                    </div>

                    <div class="text-end mt-3">
                        <button type="button" class="btn btn-secondary" id="generateStages">
                            <i class="bi bi-lightning"></i> 기본 템플릿 적용
                        </button>
                    </div>
                </div>
            </div>

            <!-- 제출 버튼 -->
            <div class="text-end">
                <a href="/admin/challenges.php" class="btn btn-secondary">
                    <i class="bi bi-x-circle"></i> 취소
                </a>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-circle"></i> 챌린지 추가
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
                const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24)) + 1; // 시작일 포함
                $('#totalDays').val(diffDays);

                // 단계 재생성
                generateStageInputs($('#totalStages').val());
            }
        });

        // 단계 수 변경 시 입력 필드 재생성
        $('#totalStages').on('change', function() {
            const totalStages = parseInt($(this).val());
            if (totalStages > 0 && totalStages <= 10) {
                generateStageInputs(totalStages);
            }
        });

        // 단계별 입력 필드 생성
        function generateStageInputs(totalStages) {
            const container = $('#stagesContainer');
            container.empty();

            const totalDays = parseInt($('#totalDays').val()) || 100;
            const daysPerStage = Math.floor(totalDays / totalStages);

            for (let i = 1; i <= totalStages; i++) {
                const startDay = (i - 1) * daysPerStage + 1;
                const endDay = i === totalStages ? totalDays : i * daysPerStage;

                const stageHtml = `
                    <div class="card mb-3 stage-card" data-stage="${i}">
                        <div class="card-header bg-light">
                            <strong>📌 ${i}단계</strong>
                        </div>
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-md-3">
                                    <label class="form-label">시작일 (Day)</label>
                                    <input type="number" class="form-control" name="stage_${i}_start_day"
                                           value="${startDay}" min="1" max="${totalDays}" required>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">종료일 (Day)</label>
                                    <input type="number" class="form-control" name="stage_${i}_end_day"
                                           value="${endDay}" min="1" max="${totalDays}" required>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">일일 최소 포스팅 수</label>
                                    <input type="number" class="form-control" name="stage_${i}_min_posts"
                                           value="${i}" min="1" max="10" required>
                                    <div class="form-text">개/일</div>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">최소 글자수</label>
                                    <input type="number" class="form-control" name="stage_${i}_min_chars"
                                           value="${600 + (i * 200)}" min="100" step="100" required>
                                    <div class="form-text">자/포스트</div>
                                </div>
                            </div>
                        </div>
                    </div>
                `;

                container.append(stageHtml);
            }
        }

        // 기본 템플릿 적용 (100일 3단계 챌린지)
        $('#generateStages').on('click', function() {
            const totalStages = parseInt($('#totalStages').val());

            if (totalStages !== 3) {
                alert('기본 템플릿은 3단계 챌린지에 최적화되어 있습니다. 단계 수를 3으로 설정하시겠습니까?');
                return;
            }

            // 1단계: 1-30일, 1개/일, 800자
            $('input[name="stage_1_start_day"]').val(1);
            $('input[name="stage_1_end_day"]').val(30);
            $('input[name="stage_1_min_posts"]').val(1);
            $('input[name="stage_1_min_chars"]').val(800);

            // 2단계: 31-70일, 2개/일, 1000자
            $('input[name="stage_2_start_day"]').val(31);
            $('input[name="stage_2_end_day"]').val(70);
            $('input[name="stage_2_min_posts"]').val(2);
            $('input[name="stage_2_min_chars"]').val(1000);

            // 3단계: 71-100일, 3개/일, 1200자
            $('input[name="stage_3_start_day"]').val(71);
            $('input[name="stage_3_end_day"]').val(100);
            $('input[name="stage_3_min_posts"]').val(3);
            $('input[name="stage_3_min_chars"]').val(1200);

            alert('✅ 기본 템플릿이 적용되었습니다!');
        });

        // 페이지 로드 시 초기 단계 생성
        $(document).ready(function() {
            const totalStages = parseInt($('#totalStages').val()) || 3;
            generateStageInputs(totalStages);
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

            return true;
        });
    </script>
</body>
</html>
