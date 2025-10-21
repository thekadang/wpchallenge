<?php
/**
 * 참가자 수정 페이지
 * Participant Edit Page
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

// 참가자 ID 확인
$participantId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($participantId <= 0) {
    $_SESSION['flash_error'] = '잘못된 참가자 ID입니다.';
    header('Location: /admin/participants.php');
    exit;
}

// 참가자 정보 조회
$sql = "SELECT * FROM participants WHERE id = :id";
$db->prepare($sql);
$db->bind(':id', $participantId);
$db->execute();
$participant = $db->fetch();

if (!$participant) {
    $_SESSION['flash_error'] = '참가자를 찾을 수 없습니다.';
    header('Location: /admin/participants.php');
    exit;
}

// 폼 제출 처리
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // CSRF 토큰 검증
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'CSRF 토큰이 유효하지 않습니다.';
    } else {
        // 입력값 검증 및 정제
        $nickname = cleanInput($_POST['nickname'] ?? '');
        $email = cleanInput($_POST['email'] ?? '');
        $blogUrl = cleanInput($_POST['blog_url'] ?? '');
        $challengeId = (int)($_POST['challenge_id'] ?? 0);
        $status = $_POST['status'] ?? 'active';

        // 유효성 검증
        $errors = [];

        if (empty($nickname)) {
            $errors[] = '닉네임을 입력하세요.';
        }

        if (empty($email) || !isValidEmail($email)) {
            $errors[] = '올바른 이메일 주소를 입력하세요.';
        }

        if (empty($blogUrl) || !filter_var($blogUrl, FILTER_VALIDATE_URL)) {
            $errors[] = '올바른 블로그 URL을 입력하세요.';
        }

        if ($challengeId <= 0) {
            $errors[] = '챌린지를 선택하세요.';
        }

        // 이메일 중복 체크 (자신 제외)
        if (!empty($email)) {
            $sql = "SELECT id FROM participants WHERE email = :email AND id != :id";
            $db->prepare($sql);
            $db->bind(':email', $email);
            $db->bind(':id', $participantId);
            $db->execute();
            if ($db->fetch()) {
                $errors[] = '이미 사용 중인 이메일입니다.';
            }
        }

        if (!empty($errors)) {
            $error = implode('<br>', $errors);
        } else {
            // 참가자 수정
            $sql = "UPDATE participants
                    SET challenge_id = :challenge_id, nickname = :nickname, email = :email,
                        blog_url = :blog_url, status = :status, updated_at = NOW()
                    WHERE id = :id";

            $db->prepare($sql);
            $db->bind(':challenge_id', $challengeId);
            $db->bind(':nickname', $nickname);
            $db->bind(':email', $email);
            $db->bind(':blog_url', $blogUrl);
            $db->bind(':status', $status);
            $db->bind(':id', $participantId);

            if ($db->execute()) {
                // 활동 로그 기록
                logActivity("참가자 정보 수정: {$nickname}", 'participant', $_SESSION['admin_id']);

                // 성공 메시지와 함께 상세 페이지로 리다이렉트
                $_SESSION['flash_message'] = '참가자 정보가 수정되었습니다.';
                header("Location: /admin/participants-view.php?id={$participantId}");
                exit;
            } else {
                $error = '참가자 수정 중 오류가 발생했습니다.';
            }
        }
    }
}

// POST 데이터가 있으면 사용, 없으면 DB 데이터 사용
$formData = $_SERVER['REQUEST_METHOD'] == 'POST' ? $_POST : $participant;

// 챌린지 목록 조회
$sql = "SELECT id, name, status FROM challenges ORDER BY id DESC";
$db->prepare($sql);
$db->execute();
$challenges = $db->fetchAll();
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>참가자 수정 - <?php echo SITE_NAME; ?></title>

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
                    <i class="bi bi-pencil"></i> 참가자 정보 수정
                </h1>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="/admin/">관리자</a></li>
                        <li class="breadcrumb-item"><a href="/admin/participants.php">참가자 관리</a></li>
                        <li class="breadcrumb-item active">수정</li>
                    </ol>
                </nav>
            </div>
            <div class="col-auto">
                <a href="/admin/participants-view.php?id=<?php echo $participantId; ?>" class="btn btn-secondary">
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

        <!-- 참가자 수정 폼 -->
        <form method="POST" id="participantForm">
            <?php echo csrfField(); ?>

            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="bi bi-person-fill"></i> 참가자 정보</h5>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <label class="col-sm-2 col-form-label">챌린지 <span class="text-danger">*</span></label>
                        <div class="col-sm-10">
                            <select class="form-select" name="challenge_id" required>
                                <?php foreach ($challenges as $ch): ?>
                                    <option value="<?php echo $ch['id']; ?>"
                                            <?php echo $formData['challenge_id'] == $ch['id'] ? 'selected' : ''; ?>>
                                        <?php echo e($ch['name']); ?>
                                        (<?php echo $ch['status'] == 'active' ? '진행중' : ($ch['status'] == 'pending' ? '대기중' : '완료'); ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <label class="col-sm-2 col-form-label">닉네임 <span class="text-danger">*</span></label>
                        <div class="col-sm-10">
                            <input type="text" class="form-control" name="nickname"
                                   value="<?php echo e($formData['nickname']); ?>" required>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <label class="col-sm-2 col-form-label">이메일 <span class="text-danger">*</span></label>
                        <div class="col-sm-10">
                            <input type="email" class="form-control" name="email"
                                   value="<?php echo e($formData['email']); ?>" required>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <label class="col-sm-2 col-form-label">블로그 URL <span class="text-danger">*</span></label>
                        <div class="col-sm-10">
                            <input type="url" class="form-control" name="blog_url"
                                   value="<?php echo e($formData['blog_url']); ?>" required>
                        </div>
                    </div>

                    <div class="row">
                        <label class="col-sm-2 col-form-label">상태</label>
                        <div class="col-sm-10">
                            <select class="form-select" name="status">
                                <option value="active" <?php echo $formData['status'] == 'active' ? 'selected' : ''; ?>>진행중</option>
                                <option value="paused" <?php echo $formData['status'] == 'paused' ? 'selected' : ''; ?>>일시중지</option>
                                <option value="completed" <?php echo $formData['status'] == 'completed' ? 'selected' : ''; ?>>완료</option>
                                <option value="failed" <?php echo $formData['status'] == 'failed' ? 'selected' : ''; ?>>실패</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 제출 버튼 -->
            <div class="text-end mt-4">
                <a href="/admin/participants-view.php?id=<?php echo $participantId; ?>" class="btn btn-secondary">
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
        // 블로그 URL 자동 정규화
        $('input[name="blog_url"]').on('blur', function() {
            let url = $(this).val().trim();
            url = url.replace(/\/+$/, '');
            $(this).val(url);
        });

        // 폼 제출 전 확인
        $('#participantForm').on('submit', function(e) {
            if (!confirm('참가자 정보를 수정하시겠습니까?')) {
                e.preventDefault();
                return false;
            }
            return true;
        });
    </script>
</body>
</html>
