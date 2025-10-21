<?php
/**
 * 일일 포스팅 검증 크론 스크립트
 *
 * 실행: 매일 00:01 KST
 * cPanel 크론잡 설정: 1 0 * * * /usr/bin/php /path/to/project/cron/check_posts.php
 */

// CLI 실행 확인
if (php_sapi_name() !== 'cli') {
    die('이 스크립트는 CLI 모드에서만 실행 가능합니다.');
}

require_once __DIR__ . '/../includes/config.sample.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/functions.php';

// 실행 시작 로그
writeLog('일일 포스팅 검증 시작', 'INFO', 'crawler');

$db = Database::getInstance();

// 어제 날짜 (검증 대상일)
$targetDate = date('Y-m-d', strtotime('-1 day'));
writeLog("검증 대상일: {$targetDate}", 'INFO', 'crawler');

try {
    // 활성 챌린지의 모든 활성 참가자 조회
    $sql = "SELECT p.*, c.id as challenge_id, c.name as challenge_name
            FROM participants p
            INNER JOIN challenges c ON p.challenge_id = c.id
            WHERE c.status = 'active'
            AND p.status = 'active'";

    $db->prepare($sql);
    $db->execute();
    $participants = $db->fetchAll();

    writeLog("검증 대상 참가자: " . count($participants) . "명", 'INFO', 'crawler');

    foreach ($participants as $participant) {
        echo "처리중: {$participant['nickname']} ({$participant['blog_url']})\n";

        // 이미 검증된 경우 스킵
        $sql = "SELECT id FROM daily_checks
                WHERE participant_id = :participant_id
                AND check_date = :check_date";
        $db->prepare($sql);
        $db->bind(':participant_id', $participant['id']);
        $db->bind(':check_date', $targetDate);
        $db->execute();

        if ($db->rowCount() > 0) {
            echo "  → 이미 검증됨. 스킵.\n";
            continue;
        }

        // 챌린지 진행일 계산
        $sql = "SELECT DATEDIFF(:target_date, start_date) + 1 as day_number
                FROM challenges WHERE id = :challenge_id";
        $db->prepare($sql);
        $db->bind(':target_date', $targetDate);
        $db->bind(':challenge_id', $participant['challenge_id']);
        $db->execute();
        $dayNumber = $db->fetchColumn();

        // 현재 단계 조회
        $stage = getCurrentStage($participant['challenge_id'], $dayNumber);

        if (!$stage) {
            echo "  → 단계 정보 없음. 스킵.\n";
            continue;
        }

        // RSS 크롤링 시도
        $maxRetries = CRAWL_RETRY_COUNT;
        $retryIntervals = CRAWL_RETRY_INTERVALS;
        $success = false;
        $crawlResult = null;

        for ($attempt = 0; $attempt <= $maxRetries; $attempt++) {
            if ($attempt > 0) {
                $sleepTime = $retryIntervals[$attempt - 1] ?? 30;
                echo "  → 재시도 {$attempt}/{$maxRetries} ({$sleepTime}초 대기)\n";
                sleep($sleepTime);
            }

            $crawlResult = crawlBlogRSS($participant['blog_url'], $targetDate);

            if ($crawlResult['success']) {
                $success = true;
                break;
            }
        }

        // 크롤링 로그 저장
        $crawlLog = [
            'participant_id' => $participant['id'],
            'blog_url' => $participant['blog_url'],
            'crawl_date' => $targetDate,
            'status' => $success ? 'success' : 'failed',
            'error_message' => $crawlResult['error'] ?? null,
            'response_time' => $crawlResult['response_time'] ?? null
        ];
        $db->insert('crawl_logs', $crawlLog);

        if (!$success) {
            echo "  → 크롤링 실패: {$crawlResult['error']}\n";

            // 실패 기록 저장
            $checkData = [
                'participant_id' => $participant['id'],
                'check_date' => $targetDate,
                'posts_count' => 0,
                'total_characters' => 0,
                'is_success' => false,
                'failure_reason' => '크롤링 실패: ' . $crawlResult['error'],
                'retry_count' => $maxRetries
            ];
            $db->insert('daily_checks', $checkData);
            continue;
        }

        // 포스팅 검증
        $posts = $crawlResult['posts'];
        $postCount = count($posts);
        $totalChars = 0;
        $minChars = PHP_INT_MAX;
        $maxChars = 0;

        $postDetails = [];
        foreach ($posts as $post) {
            $charCount = countCharacters($post['content']);
            $totalChars += $charCount;
            $minChars = min($minChars, $charCount);
            $maxChars = max($maxChars, $charCount);

            $postDetails[] = [
                'title' => $post['title'],
                'url' => $post['url'],
                'date' => $post['date'],
                'character_count' => $charCount
            ];
        }

        if ($postCount == 0) {
            $minChars = 0;
        }

        // 성공 여부 판단
        $isSuccess = ($postCount >= $stage['min_posts_per_day']);

        if ($isSuccess) {
            // 각 포스트의 최소 글자수 확인
            foreach ($postDetails as $detail) {
                if ($detail['character_count'] < $stage['min_characters_per_post']) {
                    $isSuccess = false;
                    break;
                }
            }
        }

        // 검증 결과 저장
        $checkData = [
            'participant_id' => $participant['id'],
            'check_date' => $targetDate,
            'posts_count' => $postCount,
            'total_characters' => $totalChars,
            'min_characters' => $minChars,
            'max_characters' => $maxChars,
            'is_success' => $isSuccess,
            'failure_reason' => $isSuccess ? null : "조건 미달 (필요: {$stage['min_posts_per_day']}개/{$stage['min_characters_per_post']}자)",
            'retry_count' => $attempt,
            'raw_data' => json_encode($postDetails)
        ];

        $checkId = $db->insert('daily_checks', $checkData);

        // 포스트 상세 정보 저장
        foreach ($postDetails as $detail) {
            $postData = [
                'daily_check_id' => $checkId,
                'post_title' => $detail['title'],
                'post_url' => $detail['url'],
                'post_date' => $detail['date'],
                'character_count' => $detail['character_count'],
                'excerpt' => truncateText(strip_tags($posts[0]['content'] ?? ''), 200)
            ];
            $db->insert('post_details', $postData);
        }

        $statusText = $isSuccess ? '✅ 성공' : '❌ 실패';
        echo "  → {$statusText}: {$postCount}개 포스트, 총 {$totalChars}자\n";
    }

    // 챌린지 상태 업데이트 프로시저 실행
    $db->prepare("CALL update_challenge_statuses()");
    $db->execute();

    writeLog('일일 포스팅 검증 완료', 'INFO', 'crawler');

} catch (Exception $e) {
    writeLog('크롤링 중 오류 발생: ' . $e->getMessage(), 'ERROR', 'crawler');
    echo "오류 발생: " . $e->getMessage() . "\n";
}

/**
 * 블로그 RSS 크롤링 함수
 */
function crawlBlogRSS($blogUrl, $targetDate) {
    $startTime = microtime(true);

    // RSS 피드 URL 생성
    $rssUrl = getRssFeedUrl($blogUrl);

    // 크롤링 옵션 설정
    $options = [
        'http' => [
            'timeout' => CRAWL_TIMEOUT,
            'user_agent' => CRAWL_USER_AGENT,
            'follow_location' => true,
            'max_redirects' => 3
        ]
    ];

    $context = stream_context_create($options);

    // RSS 피드 가져오기
    $rssContent = @file_get_contents($rssUrl, false, $context);

    if ($rssContent === false) {
        return [
            'success' => false,
            'error' => 'RSS 피드를 가져올 수 없습니다',
            'response_time' => microtime(true) - $startTime
        ];
    }

    // XML 파싱
    libxml_use_internal_errors(true);
    $xml = simplexml_load_string($rssContent);

    if ($xml === false) {
        $errors = libxml_get_errors();
        $errorMessage = !empty($errors) ? $errors[0]->message : 'XML 파싱 실패';
        return [
            'success' => false,
            'error' => 'XML 파싱 오류: ' . $errorMessage,
            'response_time' => microtime(true) - $startTime
        ];
    }

    // 대상 날짜의 포스트 필터링
    $posts = [];

    // RSS 2.0 형식
    if (isset($xml->channel->item)) {
        foreach ($xml->channel->item as $item) {
            $postDate = '';

            // WordPress 특화: wp:post_date 확인
            $wpNs = $item->children('wp', true);
            if (isset($wpNs->post_date)) {
                $postDate = (string)$wpNs->post_date;
            } elseif (isset($item->pubDate)) {
                $postDate = (string)$item->pubDate;
            }

            if (empty($postDate)) {
                continue;
            }

            // 날짜 비교
            $postDateFormatted = date('Y-m-d', strtotime($postDate));

            if ($postDateFormatted === $targetDate) {
                $content = '';

                // 컨텐츠 추출 (우선순위)
                if (isset($item->children('content', true)->encoded)) {
                    $content = (string)$item->children('content', true)->encoded;
                } elseif (isset($item->description)) {
                    $content = (string)$item->description;
                }

                $posts[] = [
                    'title' => (string)$item->title,
                    'url' => (string)$item->link,
                    'date' => $postDate,
                    'content' => $content
                ];
            }
        }
    }

    return [
        'success' => true,
        'posts' => $posts,
        'response_time' => microtime(true) - $startTime
    ];
}