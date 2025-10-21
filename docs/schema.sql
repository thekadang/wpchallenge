-- ============================================
-- 워드프레스 포스팅 챌린지 관리 시스템
-- 데이터베이스 스키마
-- ============================================
-- 버전: 1.0
-- 생성일: 2024-12-20
-- 인코딩: UTF-8 (이모지 지원을 위한 utf8mb4)
-- ============================================

-- 데이터베이스 생성
CREATE DATABASE IF NOT EXISTS posting_challenge
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE posting_challenge;

-- ============================================
-- 1. 관리자 테이블 (admins)
-- ============================================
CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL COMMENT '관리자 이름',
    email VARCHAR(255) NOT NULL UNIQUE COMMENT '이메일 (로그인 ID)',
    password VARCHAR(255) NOT NULL COMMENT 'bcrypt 해시 비밀번호',
    role ENUM('super_admin', 'admin', 'moderator') DEFAULT 'admin' COMMENT '권한 레벨',
    is_active TINYINT(1) DEFAULT 1 COMMENT '활성화 상태',
    last_login DATETIME NULL COMMENT '마지막 로그인 시각',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP COMMENT '생성 일시',
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '수정 일시',
    INDEX idx_email (email),
    INDEX idx_is_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='관리자 계정 정보';

-- ============================================
-- 2. 챌린지/기수 테이블 (challenges)
-- ============================================
CREATE TABLE IF NOT EXISTS challenges (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL COMMENT '챌린지명 (예: "1기", "2024년 여름반")',
    description TEXT NULL COMMENT '챌린지 설명',
    start_date DATE NOT NULL COMMENT '시작일',
    end_date DATE NOT NULL COMMENT '종료일',
    total_days INT NOT NULL COMMENT '총 일수 (자동 계산)',
    total_stages INT DEFAULT 3 COMMENT '단계 수 (기본 3단계)',
    status ENUM('pending', 'active', 'completed', 'cancelled') DEFAULT 'pending' COMMENT '상태',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP COMMENT '생성 일시',
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '수정 일시',
    INDEX idx_status (status),
    INDEX idx_dates (start_date, end_date),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='챌린지 기수 정보';

-- ============================================
-- 3. 챌린지 단계 설정 테이블 (challenge_stages)
-- ============================================
CREATE TABLE IF NOT EXISTS challenge_stages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    challenge_id INT NOT NULL COMMENT '챌린지 ID',
    stage_number INT NOT NULL COMMENT '단계 번호 (1, 2, 3...)',
    start_day INT NOT NULL COMMENT '시작 일수 (1일차부터)',
    end_day INT NOT NULL COMMENT '종료 일수',
    min_posts_per_day INT DEFAULT 1 COMMENT '일일 최소 포스팅 개수',
    min_chars_per_post INT DEFAULT 800 COMMENT '포스트당 최소 글자수',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP COMMENT '생성 일시',
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '수정 일시',
    FOREIGN KEY (challenge_id) REFERENCES challenges(id) ON DELETE CASCADE,
    INDEX idx_challenge_id (challenge_id),
    INDEX idx_stage_number (stage_number),
    UNIQUE KEY unique_challenge_stage (challenge_id, stage_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='챌린지 단계별 조건';

-- ============================================
-- 4. 참가자 테이블 (participants)
-- ============================================
CREATE TABLE IF NOT EXISTS participants (
    id INT AUTO_INCREMENT PRIMARY KEY,
    challenge_id INT NOT NULL COMMENT '참가 챌린지 ID',
    nickname VARCHAR(100) NOT NULL COMMENT '참가자 닉네임',
    email VARCHAR(255) NULL COMMENT '이메일 (선택)',
    blog_url VARCHAR(500) NOT NULL COMMENT '블로그 URL',
    rss_url VARCHAR(500) NOT NULL COMMENT 'RSS 피드 URL (자동 생성)',
    status ENUM('active', 'completed', 'failed', 'withdrawn', 'paused') DEFAULT 'active' COMMENT '참가 상태',
    join_date DATE NOT NULL COMMENT '참가 시작일',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP COMMENT '등록 일시',
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '수정 일시',
    FOREIGN KEY (challenge_id) REFERENCES challenges(id) ON DELETE CASCADE,
    INDEX idx_challenge_id (challenge_id),
    INDEX idx_status (status),
    INDEX idx_email (email),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='챌린지 참가자 정보';

-- ============================================
-- 5. 일일 검증 결과 테이블 (daily_checks)
-- ============================================
CREATE TABLE IF NOT EXISTS daily_checks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    participant_id INT NOT NULL COMMENT '참가자 ID',
    check_date DATE NOT NULL COMMENT '검증 대상 날짜',
    posts_count INT DEFAULT 0 COMMENT '해당 날짜 포스트 개수',
    total_chars INT DEFAULT 0 COMMENT '총 글자수',
    min_chars INT DEFAULT 0 COMMENT '최소 글자수 (해당 단계 기준)',
    required_posts INT DEFAULT 1 COMMENT '필요한 포스트 개수',
    is_success TINYINT(1) DEFAULT 0 COMMENT '검증 성공 여부',
    retry_count INT DEFAULT 0 COMMENT '재시도 횟수',
    error_message TEXT NULL COMMENT '에러 메시지 (실패 시)',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP COMMENT '검증 실행 일시',
    FOREIGN KEY (participant_id) REFERENCES participants(id) ON DELETE CASCADE,
    INDEX idx_participant_id (participant_id),
    INDEX idx_check_date (check_date),
    INDEX idx_is_success (is_success),
    INDEX idx_created_at (created_at),
    UNIQUE KEY unique_participant_date (participant_id, check_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='일일 포스팅 검증 결과';

-- ============================================
-- 6. 크롤링 로그 테이블 (crawl_logs)
-- ============================================
CREATE TABLE IF NOT EXISTS crawl_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    participant_id INT NULL COMMENT '참가자 ID (NULL = 전체 크롤링)',
    crawl_date DATE NOT NULL COMMENT '크롤링 대상 날짜',
    status ENUM('success', 'failed', 'partial') DEFAULT 'success' COMMENT '크롤링 상태',
    execution_time DECIMAL(10,2) NULL COMMENT '실행 시간 (초)',
    error_message TEXT NULL COMMENT '에러 메시지',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP COMMENT '크롤링 실행 일시',
    FOREIGN KEY (participant_id) REFERENCES participants(id) ON DELETE SET NULL,
    INDEX idx_participant_id (participant_id),
    INDEX idx_crawl_date (crawl_date),
    INDEX idx_status (status),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='RSS 크롤링 로그';

-- ============================================
-- 7. 활동 로그 테이블 (activity_logs)
-- ============================================
CREATE TABLE IF NOT EXISTS activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admin_id INT NULL COMMENT '관리자 ID (시스템 작업은 NULL)',
    action VARCHAR(255) NOT NULL COMMENT '수행한 작업',
    target_type VARCHAR(50) NULL COMMENT '대상 타입 (challenge, participant, admin)',
    target_id INT NULL COMMENT '대상 ID',
    ip_address VARCHAR(45) NULL COMMENT 'IP 주소',
    user_agent TEXT NULL COMMENT 'User Agent',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP COMMENT '작업 일시',
    FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE SET NULL,
    INDEX idx_admin_id (admin_id),
    INDEX idx_target (target_type, target_id),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='관리자 활동 로그';

-- ============================================
-- 8. 시스템 설정 테이블 (system_settings)
-- ============================================
CREATE TABLE IF NOT EXISTS system_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE COMMENT '설정 키',
    setting_value TEXT NULL COMMENT '설정 값',
    setting_type ENUM('string', 'int', 'boolean', 'json') DEFAULT 'string' COMMENT '값 타입',
    description TEXT NULL COMMENT '설정 설명',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP COMMENT '생성 일시',
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '수정 일시',
    INDEX idx_setting_key (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='시스템 설정';

-- ============================================
-- 기본 데이터 삽입
-- ============================================

-- 기본 관리자 계정 (비밀번호: admin123 - 변경 필수!)
INSERT INTO admins (name, email, password, role) VALUES
('관리자', 'admin@example.com', '$2y$12$LQv3c1yqBWVHxkd0LHAkCOYz6TtxMQJqhN8/LewY5oe2tDZ.qC5kC', 'super_admin');

-- 기본 시스템 설정
INSERT INTO system_settings (setting_key, setting_value, setting_type, description) VALUES
('site_name', '포스팅 챌린지', 'string', '사이트 이름'),
('cron_time', '00:01', 'string', '크롤링 실행 시간 (HH:MM)'),
('max_retry', '3', 'int', '크롤링 최대 재시도 횟수'),
('retry_intervals', '[30, 120, 300]', 'json', '재시도 간격 (초)'),
('notification_email', 'admin@example.com', 'string', '알림 수신 이메일'),
('enable_notifications', 'true', 'boolean', '알림 활성화 여부');

-- ============================================
-- 완료 메시지
-- ============================================
SELECT '데이터베이스 스키마 생성 완료!' as message;
SELECT 'UTF-8mb4 인코딩으로 이모지를 포함한 모든 문자 지원' as notice;
SELECT '기본 관리자 계정 생성: admin@example.com / admin123 (변경 필수!)' as admin_account;
