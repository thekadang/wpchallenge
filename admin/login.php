<?php
/**
 * 관리자 로그인 페이지
 */

require_once '../includes/config.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';

// 세션 시작
initSession();

// 이미 로그인된 경우 대시보드로 리다이렉트
if (isLoggedIn()) {
    redirect('/admin/dashboard.php');
}

$error = '';
$username = '';

// POST 요청 처리
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF 토큰 검증
    if (!isset($_POST[CSRF_TOKEN_NAME]) || !verifyCSRFToken($_POST[CSRF_TOKEN_NAME])) {
        $error = '잘못된 요청입니다.';
    } else {
        $username = cleanInput($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($username) || empty($password)) {
            $error = '사용자명과 비밀번호를 입력해주세요.';
        } else {
            $db = Database::getInstance();

            // 로그인 시도 횟수 확인
            $sql = "SELECT * FROM admins WHERE username = :username";
            $db->prepare($sql);
            $db->bind(':username', $username);
            $db->execute();
            $admin = $db->fetch();

            if (!$admin) {
                $error = '사용자명 또는 비밀번호가 일치하지 않습니다.';
                writeLog("Failed login attempt for non-existent user: {$username}", 'WARNING', 'security');
            } else {
                // 계정 잠금 확인
                if ($admin['locked_until'] && strtotime($admin['locked_until']) > time()) {
                    $remainingTime = ceil((strtotime($admin['locked_until']) - time()) / 60);
                    $error = "계정이 잠겼습니다. {$remainingTime}분 후에 다시 시도해주세요.";
                } elseif (!verifyPassword($password, $admin['password'])) {
                    // 비밀번호 불일치
                    $attempts = $admin['login_attempts'] + 1;

                    if ($attempts >= LOGIN_MAX_ATTEMPTS) {
                        // 계정 잠금
                        $lockedUntil = date('Y-m-d H:i:s', time() + LOGIN_LOCK_TIME);
                        $sql = "UPDATE admins SET login_attempts = :attempts, locked_until = :locked WHERE id = :id";
                        $db->prepare($sql);
                        $db->bind(':attempts', $attempts);
                        $db->bind(':locked', $lockedUntil);
                        $db->bind(':id', $admin['id']);
                        $db->execute();

                        $error = '로그인 시도 횟수를 초과했습니다. 30분 후에 다시 시도해주세요.';
                        writeLog("Account locked due to max login attempts: {$username}", 'WARNING', 'security');
                    } else {
                        // 시도 횟수 증가
                        $sql = "UPDATE admins SET login_attempts = :attempts WHERE id = :id";
                        $db->prepare($sql);
                        $db->bind(':attempts', $attempts);
                        $db->bind(':id', $admin['id']);
                        $db->execute();

                        $remainingAttempts = LOGIN_MAX_ATTEMPTS - $attempts;
                        $error = "사용자명 또는 비밀번호가 일치하지 않습니다. (남은 시도: {$remainingAttempts}회)";
                    }
                } else {
                    // 로그인 성공
                    $_SESSION['admin_id'] = $admin['id'];
                    $_SESSION['admin_username'] = $admin['username'];
                    $_SESSION['admin_name'] = $admin['name'];
                    $_SESSION['admin_role'] = $admin['role'];
                    $_SESSION['admin_email'] = $admin['email'];

                    // 로그인 정보 업데이트
                    $sql = "UPDATE admins SET last_login = NOW(), login_attempts = 0, locked_until = NULL WHERE id = :id";
                    $db->prepare($sql);
                    $db->bind(':id', $admin['id']);
                    $db->execute();

                    // 활동 로그
                    logActivity('관리자 로그인', 'admin', $admin['id']);
                    writeLog("Successful login: {$username}", 'INFO', 'security');

                    // Remember me 처리 (선택사항)
                    if (isset($_POST['remember']) && $_POST['remember'] == '1') {
                        // 쿠키 설정 (7일)
                        setcookie('admin_remember', $admin['id'], time() + (7 * 24 * 60 * 60), '/', '', true, true);
                    }

                    // 리다이렉트
                    $redirect = $_GET['redirect'] ?? '/admin/dashboard.php';
                    redirect($redirect);
                }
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
    <title>관리자 로그인 - <?php echo SITE_NAME; ?></title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">

    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Noto Sans KR', sans-serif;
        }

        .login-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
            width: 100%;
            max-width: 400px;
        }

        .login-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }

        .login-header h1 {
            font-size: 24px;
            margin-bottom: 10px;
            font-weight: 600;
        }

        .login-header p {
            margin: 0;
            opacity: 0.9;
            font-size: 14px;
        }

        .login-body {
            padding: 40px 30px;
        }

        .form-floating label {
            color: #6c757d;
        }

        .btn-login {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            color: white;
            padding: 12px;
            font-weight: 500;
            letter-spacing: 0.5px;
            transition: all 0.3s;
        }

        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }

        .form-check-label {
            color: #6c757d;
            font-size: 14px;
        }

        .alert {
            border-radius: 10px;
            font-size: 14px;
        }

        .login-footer {
            text-align: center;
            padding: 20px;
            background: #f8f9fa;
            font-size: 13px;
            color: #6c757d;
        }

        .input-group-text {
            background: transparent;
            border-right: none;
        }

        .form-control {
            border-left: none;
            padding-left: 0;
        }

        .form-control:focus {
            box-shadow: none;
            border-color: #667eea;
        }

        .input-group:focus-within .input-group-text {
            border-color: #667eea;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <h1><i class="bi bi-shield-lock"></i> 관리자 로그인</h1>
            <p>워드프레스 포스팅 챌린지 관리 시스템</p>
        </div>

        <div class="login-body">
            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-triangle"></i> <?php echo e($error); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <?php echo csrfField(); ?>

                <div class="mb-3">
                    <label for="username" class="form-label">사용자명</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-person"></i></span>
                        <input type="text" class="form-control" id="username" name="username"
                               value="<?php echo e($username); ?>" required autofocus>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">비밀번호</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-key"></i></span>
                        <input type="password" class="form-control" id="password" name="password" required>
                    </div>
                </div>

                <div class="form-check mb-4">
                    <input class="form-check-input" type="checkbox" id="remember" name="remember" value="1">
                    <label class="form-check-label" for="remember">
                        로그인 상태 유지
                    </label>
                </div>

                <button type="submit" class="btn btn-login w-100">
                    <i class="bi bi-box-arrow-in-right"></i> 로그인
                </button>
            </form>
        </div>

        <div class="login-footer">
            <p class="mb-1">비밀번호를 잊으셨나요? 관리자에게 문의하세요.</p>
            <small>&copy; <?php echo date('Y'); ?> <?php echo SITE_NAME; ?>. All rights reserved.</small>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>