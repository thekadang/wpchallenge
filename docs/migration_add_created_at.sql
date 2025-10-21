-- ============================================
-- 마이그레이션 스크립트: created_at 컬럼 추가
-- ============================================
-- 목적: 기존 테이블에 created_at 컬럼 추가
-- 적용 시기: 데이터베이스가 이미 존재하는 경우
-- 생성일: 2024-12-20
-- ============================================

USE posting_challenge;

-- ============================================
-- 백업 권장사항
-- ============================================
-- 실행 전 반드시 데이터베이스 백업을 수행하세요:
-- mysqldump -u username -p posting_challenge > backup_before_migration.sql
-- ============================================

-- 1. challenges 테이블에 created_at, updated_at 추가
ALTER TABLE challenges
    ADD COLUMN IF NOT EXISTS created_at DATETIME DEFAULT CURRENT_TIMESTAMP COMMENT '생성 일시',
    ADD COLUMN IF NOT EXISTS updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '수정 일시';

-- created_at 인덱스 추가
ALTER TABLE challenges
    ADD INDEX IF NOT EXISTS idx_created_at (created_at);

SELECT 'challenges 테이블 마이그레이션 완료' as status;

-- 2. challenge_stages 테이블에 created_at, updated_at 추가
ALTER TABLE challenge_stages
    ADD COLUMN IF NOT EXISTS created_at DATETIME DEFAULT CURRENT_TIMESTAMP COMMENT '생성 일시',
    ADD COLUMN IF NOT EXISTS updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '수정 일시';

SELECT 'challenge_stages 테이블 마이그레이션 완료' as status;

-- 3. participants 테이블에 created_at, updated_at 추가
ALTER TABLE participants
    ADD COLUMN IF NOT EXISTS created_at DATETIME DEFAULT CURRENT_TIMESTAMP COMMENT '등록 일시',
    ADD COLUMN IF NOT EXISTS updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '수정 일시';

-- created_at 인덱스 추가
ALTER TABLE participants
    ADD INDEX IF NOT EXISTS idx_created_at (created_at);

SELECT 'participants 테이블 마이그레이션 완료' as status;

-- 4. daily_checks 테이블에 created_at 추가 (이미 있으면 스킵)
ALTER TABLE daily_checks
    ADD COLUMN IF NOT EXISTS created_at DATETIME DEFAULT CURRENT_TIMESTAMP COMMENT '검증 실행 일시';

-- created_at 인덱스 추가
ALTER TABLE daily_checks
    ADD INDEX IF NOT EXISTS idx_created_at (created_at);

SELECT 'daily_checks 테이블 마이그레이션 완료' as status;

-- 5. crawl_logs 테이블에 created_at 추가 (이미 있으면 스킵)
ALTER TABLE crawl_logs
    ADD COLUMN IF NOT EXISTS created_at DATETIME DEFAULT CURRENT_TIMESTAMP COMMENT '크롤링 실행 일시';

-- created_at 인덱스 추가
ALTER TABLE crawl_logs
    ADD INDEX IF NOT EXISTS idx_created_at (created_at);

SELECT 'crawl_logs 테이블 마이그레이션 완료' as status;

-- 6. activity_logs 테이블에 created_at 추가 (이미 있으면 스킵)
ALTER TABLE activity_logs
    ADD COLUMN IF NOT EXISTS created_at DATETIME DEFAULT CURRENT_TIMESTAMP COMMENT '작업 일시';

-- created_at 인덱스 추가
ALTER TABLE activity_logs
    ADD INDEX IF NOT EXISTS idx_created_at (created_at);

SELECT 'activity_logs 테이블 마이그레이션 완료' as status;

-- 7. admins 테이블에 created_at, updated_at 추가 (이미 있으면 스킵)
ALTER TABLE admins
    ADD COLUMN IF NOT EXISTS created_at DATETIME DEFAULT CURRENT_TIMESTAMP COMMENT '생성 일시',
    ADD COLUMN IF NOT EXISTS updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '수정 일시';

SELECT 'admins 테이블 마이그레이션 완료' as status;

-- 8. system_settings 테이블에 created_at, updated_at 추가 (이미 있으면 스킵)
ALTER TABLE system_settings
    ADD COLUMN IF NOT EXISTS created_at DATETIME DEFAULT CURRENT_TIMESTAMP COMMENT '생성 일시',
    ADD COLUMN IF NOT EXISTS updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '수정 일시';

SELECT 'system_settings 테이블 마이그레이션 완료' as status;

-- ============================================
-- 완료 메시지
-- ============================================
SELECT '모든 테이블 마이그레이션 완료!' as message;
SELECT '이제 ORDER BY created_at을 사용할 수 있습니다' as notice;

-- ============================================
-- 롤백 스크립트 (필요 시 사용)
-- ============================================
-- 마이그레이션을 되돌리려면 아래 명령어를 실행하세요:
/*
ALTER TABLE challenges DROP COLUMN created_at, DROP COLUMN updated_at;
ALTER TABLE challenge_stages DROP COLUMN created_at, DROP COLUMN updated_at;
ALTER TABLE participants DROP COLUMN created_at, DROP COLUMN updated_at;
ALTER TABLE daily_checks DROP COLUMN created_at;
ALTER TABLE crawl_logs DROP COLUMN created_at;
ALTER TABLE activity_logs DROP COLUMN created_at;
ALTER TABLE admins DROP COLUMN created_at, DROP COLUMN updated_at;
ALTER TABLE system_settings DROP COLUMN created_at, DROP COLUMN updated_at;
*/
