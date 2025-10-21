<?php
/**
 * 메인 페이지 - 사용자 대시보드
 */

require_once 'includes/config.sample.php';
require_once 'includes/database.php';
require_once 'includes/functions.php';

$db = Database::getInstance();

// 선택된 챌린지 ID (기본값: 가장 최근 활성 챌린지)
$challengeId = $_GET['challenge'] ?? null;

if (!$challengeId) {
    $sql = "SELECT id FROM challenges WHERE status = 'active' ORDER BY start_date DESC LIMIT 1";
    $db->prepare($sql);
    $db->execute();
    $challengeId = $db->fetchColumn();
}

// 챌린지 정보 조회
$sql = "SELECT * FROM challenges WHERE id = :id";
$db->prepare($sql);
$db->bind(':id', $challengeId);
$db->execute();
$challenge = $db->fetch();

if (!$challenge) {
    $challenge = null;
    $participants = [];
} else {
    // 참가자 목록 및 진행 현황 조회
    $sql = "SELECT
            p.*,
            COUNT(dc.id) as total_days,
            SUM(CASE WHEN dc.is_success = 1 THEN 1 ELSE 0 END) as success_days,
            SUM(dc.posts_count) as total_posts
            FROM participants p
            LEFT JOIN daily_checks dc ON p.id = dc.participant_id
            WHERE p.challenge_id = :challenge_id
            AND p.status = 'active'
            GROUP BY p.id
            ORDER BY success_days DESC, total_posts DESC";

    $db->prepare($sql);
    $db->bind(':challenge_id', $challengeId);
    $db->execute();
    $participants = $db->fetchAll();

    // 각 참가자의 일별 진행 상황 조회
    foreach ($participants as &$participant) {
        $sql = "SELECT
                DAY(check_date) as day,
                posts_count,
                is_success
                FROM daily_checks
                WHERE participant_id = :participant_id
                AND MONTH(check_date) = MONTH(CURRENT_DATE())
                ORDER BY check_date";

        $db->prepare($sql);
        $db->bind(':participant_id', $participant['id']);
        $db->execute();
        $participant['daily_checks'] = $db->fetchAll();
    }
}

// 모든 챌린지 목록
$sql = "SELECT * FROM challenges ORDER BY start_date DESC";
$db->prepare($sql);
$db->execute();
$allChallenges = $db->fetchAll();
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SITE_NAME; ?> - 챌린지 현황</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">

    <style>
        .hero-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 60px 0;
            margin-bottom: 40px;
        }

        .stats-card {
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            transition: transform 0.3s;
        }

        .stats-card:hover {
            transform: translateY(-5px);
        }

        .day-cell {
            width: 35px;
            height: 35px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin: 2px;
            border-radius: 5px;
            font-size: 12px;
            font-weight: bold;
        }

        .day-cell.success-0 { background-color: #e9ecef; color: #6c757d; }
        .day-cell.success-1 { background-color: #cfe2ff; color: #0d6efd; }
        .day-cell.success-2 { background-color: #d1e7dd; color: #198754; }
        .day-cell.success-3 { background-color: #fff3cd; color: #ffc107; }
        .day-cell.success-4 { background-color: #ffc107; color: white; }
        .day-cell.success-5 { background-color: #dc3545; color: white; }

        .participant-row {
            border-bottom: 1px solid #dee2e6;
            padding: 15px 0;
        }

        .participant-row:hover {
            background-color: #f8f9fa;
        }

        .success-badge {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 14px;
        }

        .progress-ring {
            width: 60px;
            height: 60px;
        }

        .progress-ring-circle {
            transition: stroke-dashoffset 0.35s;
            transform: rotate(-90deg);
            transform-origin: 50% 50%;
        }
    </style>
</head>
<body>
    <!-- 네비게이션 -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold" href="/">
                <i class="bi bi-trophy-fill text-primary"></i> <?php echo SITE_NAME; ?>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="/">홈</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#challenges">챌린지</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#participants">참가자</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/admin/login.php">
                            <i class="bi bi-lock"></i> 관리자
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- 히어로 섹션 -->
    <section class="hero-section">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <h1 class="display-4 fw-bold mb-4">
                        워드프레스 블로그<br>
                        포스팅 챌린지
                    </h1>
                    <p class="lead mb-4">
                        매일 꾸준히 포스팅하는 습관을 만들어보세요.<br>
                        100일 동안 함께하는 블로그 성장 프로젝트!
                    </p>
                    <?php if ($challenge): ?>
                        <div class="d-flex gap-3">
                            <div class="text-center">
                                <h3 class="mb-0"><?php echo count($participants); ?></h3>
                                <small>참가자</small>
                            </div>
                            <div class="text-center">
                                <h3 class="mb-0"><?php echo $challenge['total_days']; ?></h3>
                                <small>총 일수</small>
                            </div>
                            <div class="text-center">
                                <h3 class="mb-0">
                                    <?php
                                    $days = (strtotime('today') - strtotime($challenge['start_date'])) / 86400 + 1;
                                    echo max(0, min($days, $challenge['total_days']));
                                    ?>
                                </h3>
                                <small>진행일</small>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="col-lg-6">
                    <img src="assets/images/hero-illustration.svg" alt="Challenge" class="img-fluid">
                </div>
            </div>
        </div>
    </section>

    <!-- 메인 컨텐츠 -->
    <div class="container py-5">
        <!-- 챌린지 선택 -->
        <div class="row mb-4" id="challenges">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">
                            <i class="bi bi-trophy"></i> 챌린지 선택
                        </h5>
                        <div class="btn-group" role="group">
                            <?php foreach ($allChallenges as $ch): ?>
                                <a href="?challenge=<?php echo $ch['id']; ?>"
                                   class="btn <?php echo ($ch['id'] == $challengeId) ? 'btn-primary' : 'btn-outline-primary'; ?>">
                                    <?php echo e($ch['name']); ?>
                                    <?php if ($ch['status'] == 'active'): ?>
                                        <span class="badge bg-success ms-1">진행중</span>
                                    <?php endif; ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php if ($challenge): ?>
            <!-- 챌린지 정보 -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card stats-card">
                        <div class="card-body text-center">
                            <i class="bi bi-calendar-event text-primary" style="font-size: 2rem;"></i>
                            <h6 class="mt-3">시작일</h6>
                            <p class="mb-0 fw-bold"><?php echo formatDateKorean($challenge['start_date']); ?></p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card stats-card">
                        <div class="card-body text-center">
                            <i class="bi bi-calendar-check text-success" style="font-size: 2rem;"></i>
                            <h6 class="mt-3">종료일</h6>
                            <p class="mb-0 fw-bold"><?php echo formatDateKorean($challenge['end_date']); ?></p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card stats-card">
                        <div class="card-body text-center">
                            <i class="bi bi-people text-info" style="font-size: 2rem;"></i>
                            <h6 class="mt-3">참가자</h6>
                            <p class="mb-0 fw-bold"><?php echo count($participants); ?>명</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card stats-card">
                        <div class="card-body text-center">
                            <i class="bi bi-graph-up text-warning" style="font-size: 2rem;"></i>
                            <h6 class="mt-3">평균 성공률</h6>
                            <p class="mb-0 fw-bold">
                                <?php
                                $totalSuccess = 0;
                                $totalDays = 0;
                                foreach ($participants as $p) {
                                    $totalSuccess += $p['success_days'];
                                    $totalDays += $p['total_days'];
                                }
                                echo $totalDays > 0 ? round(($totalSuccess / $totalDays) * 100, 1) : 0;
                                ?>%
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 참가자 현황 -->
            <div class="row" id="participants">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0">
                                <i class="bi bi-people"></i> 참가자 현황
                            </h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($participants)): ?>
                                <p class="text-muted text-center py-4">아직 참가자가 없습니다.</p>
                            <?php else: ?>
                                <?php foreach ($participants as $participant): ?>
                                    <div class="participant-row">
                                        <div class="row align-items-center">
                                            <div class="col-md-3">
                                                <h6 class="mb-1"><?php echo e($participant['nickname']); ?></h6>
                                                <small class="text-muted">
                                                    가입일: <?php echo formatDate($participant['join_date'], 'Y.m.d'); ?>
                                                </small>
                                            </div>
                                            <div class="col-md-2">
                                                <div class="text-center">
                                                    <?php
                                                    $successRate = $participant['total_days'] > 0
                                                        ? round(($participant['success_days'] / $participant['total_days']) * 100, 1)
                                                        : 0;
                                                    ?>
                                                    <div class="success-badge">
                                                        성공률 <?php echo $successRate; ?>%
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-md-2">
                                                <small class="text-muted">성공일수</small><br>
                                                <strong><?php echo $participant['success_days']; ?></strong> /
                                                <?php echo $participant['total_days']; ?>일
                                            </div>
                                            <div class="col-md-2">
                                                <small class="text-muted">총 포스팅</small><br>
                                                <strong><?php echo number_format($participant['total_posts']); ?></strong>개
                                            </div>
                                            <div class="col-md-3">
                                                <div class="daily-progress">
                                                    <?php
                                                    $currentMonth = date('n');
                                                    $daysInMonth = date('t');

                                                    for ($day = 1; $day <= min($daysInMonth, 31); $day++):
                                                        $dayData = null;
                                                        foreach ($participant['daily_checks'] as $check) {
                                                            if ($check['day'] == $day) {
                                                                $dayData = $check;
                                                                break;
                                                            }
                                                        }

                                                        $class = 'success-0';
                                                        $count = '';

                                                        if ($dayData) {
                                                            $count = $dayData['posts_count'];
                                                            if ($count == 0) {
                                                                $class = 'success-0';
                                                            } elseif ($count == 1) {
                                                                $class = 'success-1';
                                                            } elseif ($count == 2) {
                                                                $class = 'success-2';
                                                            } elseif ($count >= 3 && $count <= 4) {
                                                                $class = 'success-3';
                                                            } else {
                                                                $class = 'success-5';
                                                            }
                                                        }
                                                    ?>
                                                        <span class="day-cell <?php echo $class; ?>"
                                                              title="<?php echo $currentMonth; ?>월 <?php echo $day; ?>일">
                                                            <?php echo $count ?: '-'; ?>
                                                        </span>
                                                    <?php endfor; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>

                                <!-- 범례 -->
                                <div class="mt-4 pt-3 border-top">
                                    <small class="text-muted">
                                        <span class="day-cell success-0" style="width: auto; padding: 2px 8px;">0개</span>
                                        <span class="day-cell success-1" style="width: auto; padding: 2px 8px;">1개</span>
                                        <span class="day-cell success-2" style="width: auto; padding: 2px 8px;">2개</span>
                                        <span class="day-cell success-3" style="width: auto; padding: 2px 8px;">3-4개</span>
                                        <span class="day-cell success-5" style="width: auto; padding: 2px 8px;">5개+</span>
                                        = 일일 포스팅 개수
                                    </small>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="alert alert-info">
                <i class="bi bi-info-circle"></i> 현재 진행중인 챌린지가 없습니다.
            </div>
        <?php endif; ?>
    </div>

    <!-- 푸터 -->
    <footer class="bg-dark text-white py-4 mt-5">
        <div class="container text-center">
            <p class="mb-0">
                &copy; <?php echo date('Y'); ?> <?php echo SITE_NAME; ?>. All rights reserved.
            </p>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // 자동 새로고침 (5분마다)
        setTimeout(() => {
            location.reload();
        }, 5 * 60 * 1000);
    </script>
</body>
</html>