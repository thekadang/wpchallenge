-- ============================================
-- 워드프레스 포스팅 챌린지 데이터베이스 스키마
-- 버전: 1.0
-- 작성일: 2024-12-20
-- ============================================



-- ============================================
-- 1. 관리자 테이블
-- ============================================
DROP TABLE IF EXISTS `admins`;
CREATE TABLE `admins` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `username` VARCHAR(50) NOT NULL UNIQUE COMMENT '사용자명',
    `password` VARCHAR(255) NOT NULL COMMENT '비밀번호 (bcrypt)',
    `email` VARCHAR(100) NOT NULL UNIQUE COMMENT '이메일',
    `name` VARCHAR(100) NOT NULL COMMENT '실명',
    `role` ENUM('super_admin', 'admin', 'moderator') DEFAULT 'moderator' COMMENT '권한 레벨',
    `last_login` DATETIME DEFAULT NULL COMMENT '마지막 로그인 시간',
    `login_attempts` INT(11) DEFAULT 0 COMMENT '로그인 시도 횟수',
    `locked_until` DATETIME DEFAULT NULL COMMENT '계정 잠금 시간',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT '생성일시',
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '수정일시',
    PRIMARY KEY (`id`),
    INDEX `idx_username` (`username`),
    INDEX `idx_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='관리자 정보';

-- ============================================
-- 2. 기수 정보 테이블
-- ============================================
DROP TABLE IF EXISTS `challenges`;
CREATE TABLE `challenges` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(100) NOT NULL COMMENT '기수명',
    `description` TEXT COMMENT '기수 설명',
    `start_date` DATE NOT NULL COMMENT '시작일',
    `end_date` DATE NOT NULL COMMENT '종료일',
    `total_days` INT(11) NOT NULL COMMENT '총 진행일수',
    `status` ENUM('upcoming', 'active', 'completed', 'cancelled') DEFAULT 'upcoming' COMMENT '상태',
    `created_by` INT(11) UNSIGNED COMMENT '생성자 (관리자 ID)',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT '생성일시',
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '수정일시',
    PRIMARY KEY (`id`),
    INDEX `idx_status` (`status`),
    INDEX `idx_dates` (`start_date`, `end_date`),
    FOREIGN KEY (`created_by`) REFERENCES `admins`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='챌린지 기수 정보';

-- ============================================
-- 3. 단계별 조건 테이블
-- ============================================
DROP TABLE IF EXISTS `challenge_stages`;
CREATE TABLE `challenge_stages` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `challenge_id` INT(11) UNSIGNED NOT NULL COMMENT '챌린지 ID',
    `stage_name` VARCHAR(50) NOT NULL COMMENT '단계명',
    `stage_order` INT(11) NOT NULL DEFAULT 0 COMMENT '단계 순서',
    `start_day` INT(11) NOT NULL COMMENT '시작일 (1부터)',
    `end_day` INT(11) NOT NULL COMMENT '종료일',
    `min_posts_per_day` INT(11) NOT NULL DEFAULT 1 COMMENT '일일 최소 포스팅 수',
    `min_characters_per_post` INT(11) NOT NULL DEFAULT 800 COMMENT '포스팅당 최소 글자수',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT '생성일시',
    PRIMARY KEY (`id`),
    INDEX `idx_challenge` (`challenge_id`),
    INDEX `idx_days` (`start_day`, `end_day`),
    FOREIGN KEY (`challenge_id`) REFERENCES `challenges`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='챌린지 단계별 조건';

-- ============================================
-- 4. 참가자 정보 테이블
-- ============================================
DROP TABLE IF EXISTS `participants`;
CREATE TABLE `participants` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `challenge_id` INT(11) UNSIGNED NOT NULL COMMENT '챌린지 ID',
    `nickname` VARCHAR(50) NOT NULL COMMENT '닉네임',
    `real_name` VARCHAR(100) COMMENT '실명 (선택)',
    `blog_url` VARCHAR(255) NOT NULL COMMENT '블로그 URL',
    `email` VARCHAR(100) COMMENT '이메일 (선택)',
    `phone` VARCHAR(20) COMMENT '전화번호 (선택)',
    `status` ENUM('active', 'inactive', 'withdrawn') DEFAULT 'active' COMMENT '상태',
    `withdrawal_reason` TEXT COMMENT '탈퇴 사유',
    `withdrawal_date` DATETIME DEFAULT NULL COMMENT '탈퇴일시',
    `join_date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT '참가일시',
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '수정일시',
    PRIMARY KEY (`id`),
    UNIQUE KEY `unique_challenge_nickname` (`challenge_id`, `nickname`),
    UNIQUE KEY `unique_challenge_blog` (`challenge_id`, `blog_url`),
    INDEX `idx_challenge_status` (`challenge_id`, `status`),
    FOREIGN KEY (`challenge_id`) REFERENCES `challenges`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='챌린지 참가자 정보';

-- ============================================
-- 5. 일일 포스팅 검증 결과 테이블
-- ============================================
DROP TABLE IF EXISTS `daily_checks`;
CREATE TABLE `daily_checks` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `participant_id` INT(11) UNSIGNED NOT NULL COMMENT '참가자 ID',
    `check_date` DATE NOT NULL COMMENT '검증 대상일',
    `posts_count` INT(11) DEFAULT 0 COMMENT '포스팅 개수',
    `total_characters` INT(11) DEFAULT 0 COMMENT '총 글자수',
    `min_characters` INT(11) DEFAULT 0 COMMENT '최소 글자수 포스트',
    `max_characters` INT(11) DEFAULT 0 COMMENT '최대 글자수 포스트',
    `is_success` BOOLEAN DEFAULT FALSE COMMENT '성공 여부',
    `failure_reason` VARCHAR(255) COMMENT '실패 사유',
    `check_time` TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT '검증 시간',
    `retry_count` INT(11) DEFAULT 0 COMMENT '재시도 횟수',
    `raw_data` JSON COMMENT '원본 크롤링 데이터',
    PRIMARY KEY (`id`),
    UNIQUE KEY `unique_participant_date` (`participant_id`, `check_date`),
    INDEX `idx_check_date` (`check_date`),
    INDEX `idx_success` (`is_success`),
    FOREIGN KEY (`participant_id`) REFERENCES `participants`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='일일 포스팅 검증 결과';

-- ============================================
-- 6. 포스팅 상세 정보 테이블 (선택적)
-- ============================================
DROP TABLE IF EXISTS `post_details`;
CREATE TABLE `post_details` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `daily_check_id` INT(11) UNSIGNED NOT NULL COMMENT '일일 검증 ID',
    `post_title` VARCHAR(500) COMMENT '포스트 제목',
    `post_url` VARCHAR(500) COMMENT '포스트 URL',
    `post_date` DATETIME COMMENT '포스트 작성일시',
    `character_count` INT(11) DEFAULT 0 COMMENT '글자수',
    `excerpt` TEXT COMMENT '요약/발췌',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT '저장일시',
    PRIMARY KEY (`id`),
    INDEX `idx_daily_check` (`daily_check_id`),
    FOREIGN KEY (`daily_check_id`) REFERENCES `daily_checks`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='포스팅 상세 정보';

-- ============================================
-- 7. 크롤링 로그 테이블
-- ============================================
DROP TABLE IF EXISTS `crawl_logs`;
CREATE TABLE `crawl_logs` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `participant_id` INT(11) UNSIGNED COMMENT '참가자 ID',
    `blog_url` VARCHAR(255) COMMENT '블로그 URL',
    `crawl_date` DATE NOT NULL COMMENT '크롤링 대상일',
    `status` ENUM('success', 'failed', 'timeout', 'error') COMMENT '상태',
    `error_message` TEXT COMMENT '에러 메시지',
    `response_time` FLOAT COMMENT '응답시간 (초)',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT '로그 시간',
    PRIMARY KEY (`id`),
    INDEX `idx_participant` (`participant_id`),
    INDEX `idx_crawl_date` (`crawl_date`),
    INDEX `idx_status` (`status`),
    FOREIGN KEY (`participant_id`) REFERENCES `participants`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='크롤링 로그';

-- ============================================
-- 8. 시스템 설정 테이블
-- ============================================
DROP TABLE IF EXISTS `system_settings`;
CREATE TABLE `system_settings` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `setting_key` VARCHAR(100) NOT NULL UNIQUE COMMENT '설정 키',
    `setting_value` TEXT COMMENT '설정 값',
    `setting_type` ENUM('string', 'integer', 'boolean', 'json') DEFAULT 'string' COMMENT '값 타입',
    `description` VARCHAR(255) COMMENT '설정 설명',
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '수정일시',
    PRIMARY KEY (`id`),
    UNIQUE KEY `unique_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='시스템 설정';

-- ============================================
-- 9. 활동 로그 테이블
-- ============================================
DROP TABLE IF EXISTS `activity_logs`;
CREATE TABLE `activity_logs` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `admin_id` INT(11) UNSIGNED COMMENT '관리자 ID',
    `action` VARCHAR(100) NOT NULL COMMENT '작업 내용',
    `target_type` VARCHAR(50) COMMENT '대상 타입',
    `target_id` INT(11) UNSIGNED COMMENT '대상 ID',
    `old_data` JSON COMMENT '변경 전 데이터',
    `new_data` JSON COMMENT '변경 후 데이터',
    `ip_address` VARCHAR(45) COMMENT 'IP 주소',
    `user_agent` VARCHAR(255) COMMENT '사용자 에이전트',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT '활동 시간',
    PRIMARY KEY (`id`),
    INDEX `idx_admin` (`admin_id`),
    INDEX `idx_action` (`action`),
    INDEX `idx_created` (`created_at`),
    FOREIGN KEY (`admin_id`) REFERENCES `admins`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='관리자 활동 로그';

-- ============================================
-- 10. 세션 테이블 (DB 세션 사용 시)
-- ============================================
DROP TABLE IF EXISTS `sessions`;
CREATE TABLE `sessions` (
    `id` VARCHAR(128) NOT NULL,
    `admin_id` INT(11) UNSIGNED COMMENT '관리자 ID',
    `ip_address` VARCHAR(45) NOT NULL,
    `user_agent` VARCHAR(255),
    `payload` TEXT NOT NULL,
    `last_activity` INT(11) NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_admin` (`admin_id`),
    INDEX `idx_last_activity` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='세션 정보';

-- ============================================
-- 초기 데이터 삽입
-- ============================================

-- 기본 관리자 계정 (비밀번호: admin123!)
-- 실제 배포 시 반드시 변경 필요!
INSERT INTO `admins` (`username`, `password`, `email`, `name`, `role`) VALUES
('admin', '$2y$12$YourHashedPasswordHere', 'admin@example.com', '시스템 관리자', 'super_admin');

-- 시스템 기본 설정
INSERT INTO `system_settings` (`setting_key`, `setting_value`, `setting_type`, `description`) VALUES
('site_name', '워드프레스 포스팅 챌린지', 'string', '사이트 이름'),
('site_url', 'https://your-domain.com', 'string', '사이트 URL'),
('timezone', 'Asia/Seoul', 'string', '타임존'),
('crawl_time', '00:01', 'string', '크롤링 실행 시간'),
('crawl_retry_count', '3', 'integer', '크롤링 재시도 횟수'),
('crawl_retry_interval', '30,120,300', 'string', '재시도 간격 (초)'),
('session_timeout', '1800', 'integer', '세션 타임아웃 (초)'),
('login_max_attempts', '5', 'integer', '최대 로그인 시도 횟수'),
('login_lock_duration', '1800', 'integer', '계정 잠금 시간 (초)'),
('enable_email_notification', 'false', 'boolean', '이메일 알림 사용'),
('admin_email', 'admin@example.com', 'string', '관리자 이메일');

-- ============================================
-- 뷰 생성 (선택사항)
-- ============================================

-- 참가자 통계 뷰
CREATE OR REPLACE VIEW `participant_stats` AS
SELECT
    p.id,
    p.challenge_id,
    p.nickname,
    p.blog_url,
    p.status,
    COUNT(dc.id) as total_days_checked,
    SUM(CASE WHEN dc.is_success = TRUE THEN 1 ELSE 0 END) as success_days,
    SUM(CASE WHEN dc.is_success = FALSE THEN 1 ELSE 0 END) as failure_days,
    ROUND((SUM(CASE WHEN dc.is_success = TRUE THEN 1 ELSE 0 END) / COUNT(dc.id)) * 100, 2) as success_rate,
    SUM(dc.posts_count) as total_posts,
    SUM(dc.total_characters) as total_characters
FROM participants p
LEFT JOIN daily_checks dc ON p.id = dc.participant_id
GROUP BY p.id;

-- 챌린지 통계 뷰
CREATE OR REPLACE VIEW `challenge_stats` AS
SELECT
    c.id,
    c.name,
    c.status,
    COUNT(DISTINCT p.id) as participant_count,
    COUNT(DISTINCT CASE WHEN p.status = 'active' THEN p.id END) as active_participants,
    AVG(ps.success_rate) as avg_success_rate
FROM challenges c
LEFT JOIN participants p ON c.id = p.challenge_id
LEFT JOIN participant_stats ps ON p.id = ps.id
GROUP BY c.id;

-- ============================================
-- 인덱스 최적화
-- ============================================
ALTER TABLE `daily_checks` ADD INDEX `idx_composite` (`participant_id`, `check_date`, `is_success`);
ALTER TABLE `crawl_logs` ADD INDEX `idx_composite` (`participant_id`, `crawl_date`, `status`);
ALTER TABLE `activity_logs` ADD INDEX `idx_composite` (`admin_id`, `action`, `created_at`);

-- ============================================
-- 트리거 생성 (선택사항)
-- ============================================

-- 챌린지 상태 자동 업데이트 트리거
DELIMITER $$
CREATE TRIGGER update_challenge_status
BEFORE UPDATE ON challenges
FOR EACH ROW
BEGIN
    -- 시작일이 되면 자동으로 active로 변경
    IF NEW.start_date <= CURDATE() AND NEW.end_date >= CURDATE() AND NEW.status = 'upcoming' THEN
        SET NEW.status = 'active';
    END IF;

    -- 종료일이 지나면 자동으로 completed로 변경
    IF NEW.end_date < CURDATE() AND NEW.status = 'active' THEN
        SET NEW.status = 'completed';
    END IF;
END$$
DELIMITER ;

-- ============================================
-- 프로시저 생성 (선택사항)
-- ============================================

-- 일일 챌린지 상태 업데이트 프로시저
DELIMITER $$
CREATE PROCEDURE update_challenge_statuses()
BEGIN
    -- upcoming → active
    UPDATE challenges
    SET status = 'active'
    WHERE status = 'upcoming'
    AND start_date <= CURDATE();

    -- active → completed
    UPDATE challenges
    SET status = 'completed'
    WHERE status = 'active'
    AND end_date < CURDATE();
END$$
DELIMITER ;

-- ============================================
-- 권한 설정 (프로덕션 환경)
-- ============================================
-- CREATE USER 'posting_user'@'localhost' IDENTIFIED BY 'strong_password_here';
-- GRANT SELECT, INSERT, UPDATE, DELETE ON posting_challenge.* TO 'posting_user'@'localhost';
-- FLUSH PRIVILEGES;