<?php
/**
 * 관리자 프로필 페이지
 *
 * 관리자 정보 조회 및 수정 (비밀번호 변경, 이메일 변경, 이름 변경)
 */

require_once '../includes/config.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';

// 세션 시작 및 로그인 확인
initSession();
requireLogin();

$db = Database::getInstance();
$success = '';
$error = '';
$infoMessage = '';

// 현재 관리자 정보 조회
$sql = "SELECT * FROM admins WHERE id = :id";
$db->prepare($sql);
$db->bind(':id', $_SESSION['admin_id']);
$db->execute();
$admin = $db->fetch();

if (!$admin) {
    setFlashMessage('error', '관리자 정보를 찾을 수 없습니다.');
    redirect('/admin/dashboard.php');
}

// POST 요청 처리
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF 토큰 검증
    if (!isset($_POST[CSRF_TOKEN_NAME]) || !verifyCSRFToken($_POST[CSRF_TOKEN_NAME])) {
        $error = '잘못된 요청입니다.';
    } else {
        $action = $_POST['action'] ?? '';

        switch ($action) {
            case 'update_profile':
                // 프로필 정보 업데이트
                $name = cleanInput($_POST['name'] ?? '');
                $email = cleanInput($_POST['email'] ?? '');

                if (empty($name)) {
                    $error = '이름을 입력해주세요.';
                } elseif (empty($email) || !isValidEmail($email)) {
                    $error = '유효한 이메일 주소를 입력해주세요.';
                } else {
                    // 이메일 중복 확인 (자신 제외)
                    $sql = "SELECT id FROM admins WHERE email = :email AND id != :id";
                    $db->prepare($sql);
                    $db->bind(':email', $email);
                    $db->bind(':id', $_SESSION['admin_id']);
                    $db->execute();

                    if ($db->fetch()) {
                        $error = '이미 사용 중인 이메일 주소입니다.';
                    } else {
                        // 프로필 업데이트
                        $sql = "UPDATE admins SET name = :name, email = :email, updated_at = NOW() WHERE id = :id";
                        $db->prepare($sql);
                        $db->bind(':name', $name);
                        $db->bind(':email', $email);
                        $db->bind(':id', $_SESSION['admin_id']);

                        if ($db->execute()) {
                            $_SESSION['admin_name'] = $name;
                            $_SESSION['admin_email'] = $email;

                            logActivity('프로필 정보 수정', 'admin', $_SESSION['admin_id']);
                            $success = '프로필 정보가 업데이트되었습니다.';

                            // 업데이트된 정보 다시 조회
                            $admin['name'] = $name;
                            $admin['email'] = $email;
                        } else {
                            $error = '프로필 업데이트에 실패했습니다.';
                        }
                    }
                }
                break;

            case 'change_password':
                // 비밀번호 변경
                $currentPassword = $_POST['current_password'] ?? '';
                $newPassword = $_POST['new_password'] ?? '';
                $confirmPassword = $_POST['confirm_password'] ?? '';

                if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
                    $error = '모든 비밀번호 필드를 입력해주세요.';
                } elseif (!verifyPassword($currentPassword, $admin['password'])) {
                    $error = '현재 비밀번호가 일치하지 않습니다.';
                } elseif (strlen($newPassword) < 8) {
                    $error = '새 비밀번호는 최소 8자 이상이어야 합니다.';
                } elseif ($newPassword !== $confirmPassword) {
                    $error = '새 비밀번호가 일치하지 않습니다.';
                } elseif ($currentPassword === $newPassword) {
                    $error = '새 비밀번호는 현재 비밀번호와 달라야 합니다.';
                } else {
                    // 비밀번호 강도 검증 (선택사항)
                    if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/', $newPassword)) {
                        $infoMessage = '권장: 비밀번호는 대문자, 소문자, 숫자, 특수문자를 포함하는 것이 좋습니다.';
                    }

                    // 비밀번호 업데이트
                    $hashedPassword = hashPassword($newPassword);
                    $sql = "UPDATE admins SET password = :password, updated_at = NOW() WHERE id = :id";
                    $db->prepare($sql);
                    $db->bind(':password', $hashedPassword);
                    $db->bind(':id', $_SESSION['admin_id']);

                    if ($db->execute()) {
                        logActivity('비밀번호 변경', 'admin', $_SESSION['admin_id']);
                        writeLog("Password changed for admin: {$admin['username']}", 'INFO', 'security');
                        $success = '비밀번호가 성공적으로 변경되었습니다.';
                    } else {
                        $error = '비밀번호 변경에 실패했습니다.';
                    }
                }
                break;

            default:
                $error = '잘못된 요청입니다.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>프로필 - <?php echo SITE_NAME; ?></title>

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
                                <a class="dropdown-item active" href="/admin/profile.php">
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
                    <i class="bi bi-person-circle"></i> 내 프로필
                </h1>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="/admin/">관리자</a></li>
                        <li class="breadcrumb-item active">프로필</li>
                    </ol>
                </nav>
            </div>
        </div>

        <!-- 알림 메시지 -->
        <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle"></i> <?php echo e($success); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle"></i> <?php echo e($error); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($infoMessage): ?>
            <div class="alert alert-info alert-dismissible fade show" role="alert">
                <i class="bi bi-info-circle"></i> <?php echo e($infoMessage); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row">
            <!-- 왼쪽: 프로필 정보 -->
            <div class="col-lg-6 mb-4">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">
                            <i class="bi bi-person-badge"></i> 프로필 정보
                        </h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="">
                            <?php echo csrfField(); ?>
                            <input type="hidden" name="action" value="update_profile">

                            <div class="mb-3">
                                <label for="username" class="form-label">사용자명 (변경 불가)</label>
                                <input type="text" class="form-control" id="username"
                                       value="<?php echo e($admin['username']); ?>" readonly disabled>
                                <div class="form-text">
                                    <i class="bi bi-info-circle"></i> 사용자명은 변경할 수 없습니다.
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="name" class="form-label">이름 <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="name" name="name"
                                       value="<?php echo e($admin['name']); ?>" required>
                            </div>

                            <div class="mb-3">
                                <label for="email" class="form-label">이메일 <span class="text-danger">*</span></label>
                                <input type="email" class="form-control" id="email" name="email"
                                       value="<?php echo e($admin['email']); ?>" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">권한</label>
                                <input type="text" class="form-control"
                                       value="<?php echo e($admin['role']); ?>" readonly disabled>
                                <div class="form-text">
                                    <i class="bi bi-shield-check"></i> 권한은 최고 관리자만 변경할 수 있습니다.
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">마지막 로그인</label>
                                <input type="text" class="form-control"
                                       value="<?php echo $admin['last_login'] ? timeAgo($admin['last_login']) : '없음'; ?>"
                                       readonly disabled>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">가입일</label>
                                <input type="text" class="form-control"
                                       value="<?php echo formatDate($admin['created_at'], 'Y-m-d H:i'); ?>"
                                       readonly disabled>
                            </div>

                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-save"></i> 프로필 저장
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- 오른쪽: 비밀번호 변경 -->
            <div class="col-lg-6 mb-4">
                <div class="card">
                    <div class="card-header bg-warning text-dark">
                        <h5 class="mb-0">
                            <i class="bi bi-key"></i> 비밀번호 변경
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-info" role="alert">
                            <i class="bi bi-shield-lock"></i> <strong>보안 안내:</strong>
                            <ul class="mb-0 mt-2">
                                <li>최소 8자 이상</li>
                                <li>대문자, 소문자, 숫자, 특수문자 포함 권장</li>
                                <li>정기적으로 비밀번호를 변경하세요</li>
                            </ul>
                        </div>

                        <form method="POST" action="" id="passwordForm">
                            <?php echo csrfField(); ?>
                            <input type="hidden" name="action" value="change_password">

                            <div class="mb-3">
                                <label for="current_password" class="form-label">
                                    현재 비밀번호 <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                    <input type="password" class="form-control" id="current_password"
                                           name="current_password" required>
                                    <button class="btn btn-outline-secondary" type="button"
                                            onclick="togglePassword('current_password')">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="new_password" class="form-label">
                                    새 비밀번호 <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-key"></i></span>
                                    <input type="password" class="form-control" id="new_password"
                                           name="new_password" required minlength="8">
                                    <button class="btn btn-outline-secondary" type="button"
                                            onclick="togglePassword('new_password')">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                                <div class="form-text">
                                    <div id="password-strength" class="mt-2"></div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="confirm_password" class="form-label">
                                    새 비밀번호 확인 <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-check-circle"></i></span>
                                    <input type="password" class="form-control" id="confirm_password"
                                           name="confirm_password" required minlength="8">
                                    <button class="btn btn-outline-secondary" type="button"
                                            onclick="togglePassword('confirm_password')">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                                <div class="form-text">
                                    <span id="password-match"></span>
                                </div>
                            </div>

                            <div class="d-grid">
                                <button type="submit" class="btn btn-warning" id="submitPassword">
                                    <i class="bi bi-shield-check"></i> 비밀번호 변경
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- 추가 정보 카드 -->
                <div class="card mt-4">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0">
                            <i class="bi bi-info-circle"></i> 계정 정보
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <tbody>
                                    <tr>
                                        <th style="width: 40%;">계정 ID</th>
                                        <td><?php echo e($admin['id']); ?></td>
                                    </tr>
                                    <tr>
                                        <th>로그인 시도 횟수</th>
                                        <td>
                                            <?php echo $admin['login_attempts']; ?>회
                                            <?php if ($admin['login_attempts'] > 0): ?>
                                                <span class="badge bg-warning">주의</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th>계정 잠금 상태</th>
                                        <td>
                                            <?php if ($admin['locked_until'] && strtotime($admin['locked_until']) > time()): ?>
                                                <span class="badge bg-danger">잠김</span>
                                                (<?php echo formatDate($admin['locked_until'], 'Y-m-d H:i'); ?>까지)
                                            <?php else: ?>
                                                <span class="badge bg-success">정상</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th>수정일</th>
                                        <td><?php echo $admin['updated_at'] ? formatDate($admin['updated_at'], 'Y-m-d H:i') : '없음'; ?></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // 비밀번호 표시/숨김 토글
        function togglePassword(fieldId) {
            const field = document.getElementById(fieldId);
            const btn = field.nextElementSibling;

            if (field.type === 'password') {
                field.type = 'text';
                btn.innerHTML = '<i class="bi bi-eye-slash"></i>';
            } else {
                field.type = 'password';
                btn.innerHTML = '<i class="bi bi-eye"></i>';
            }
        }

        // 비밀번호 강도 체크
        document.getElementById('new_password').addEventListener('input', function() {
            const password = this.value;
            const strengthDiv = document.getElementById('password-strength');

            let strength = 0;
            let strengthText = '';
            let strengthColor = '';

            if (password.length >= 8) strength++;
            if (password.match(/[a-z]/)) strength++;
            if (password.match(/[A-Z]/)) strength++;
            if (password.match(/[0-9]/)) strength++;
            if (password.match(/[^a-zA-Z0-9]/)) strength++;

            switch(strength) {
                case 0:
                case 1:
                    strengthText = '매우 약함';
                    strengthColor = 'danger';
                    break;
                case 2:
                    strengthText = '약함';
                    strengthColor = 'warning';
                    break;
                case 3:
                    strengthText = '보통';
                    strengthColor = 'info';
                    break;
                case 4:
                    strengthText = '강함';
                    strengthColor = 'primary';
                    break;
                case 5:
                    strengthText = '매우 강함';
                    strengthColor = 'success';
                    break;
            }

            strengthDiv.innerHTML = '<span class="badge bg-' + strengthColor + '">강도: ' + strengthText + '</span>';
        });

        // 비밀번호 일치 확인
        document.getElementById('confirm_password').addEventListener('input', function() {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = this.value;
            const matchSpan = document.getElementById('password-match');

            if (confirmPassword === '') {
                matchSpan.innerHTML = '';
            } else if (newPassword === confirmPassword) {
                matchSpan.innerHTML = '<span class="text-success"><i class="bi bi-check-circle"></i> 비밀번호가 일치합니다</span>';
            } else {
                matchSpan.innerHTML = '<span class="text-danger"><i class="bi bi-x-circle"></i> 비밀번호가 일치하지 않습니다</span>';
            }
        });

        // 폼 제출 전 검증
        document.getElementById('passwordForm').addEventListener('submit', function(e) {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = document.getElementById('confirm_password').value;

            if (newPassword !== confirmPassword) {
                e.preventDefault();
                alert('새 비밀번호가 일치하지 않습니다.');
                return false;
            }

            if (newPassword.length < 8) {
                e.preventDefault();
                alert('비밀번호는 최소 8자 이상이어야 합니다.');
                return false;
            }
        });
    </script>
</body>
</html>
