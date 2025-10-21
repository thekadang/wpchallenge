<?php
/**
 * 데이터베이스 연결 클래스
 *
 * PDO를 사용한 MySQL 데이터베이스 연결 관리
 */

class Database {
    private static $instance = null;
    private $pdo;
    private $error;
    private $stmt;
    private $debugMode = false;

    /**
     * 생성자 - 데이터베이스 연결 초기화
     */
    private function __construct() {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;

        $options = [
            PDO::ATTR_PERSISTENT => false,
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES " . DB_CHARSET . " COLLATE utf8mb4_unicode_ci"
        ];

        try {
            $this->pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
            $this->debugMode = defined('DEBUG_MODE') ? DEBUG_MODE : false;
        } catch (PDOException $e) {
            $this->error = $e->getMessage();
            $this->logError('Database connection failed: ' . $this->error);

            if ($this->debugMode) {
                die('데이터베이스 연결 실패: ' . $this->error);
            } else {
                die('시스템 오류가 발생했습니다. 관리자에게 문의하세요.');
            }
        }
    }

    /**
     * 싱글톤 인스턴스 반환
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * PDO 객체 반환
     */
    public function getConnection() {
        return $this->pdo;
    }

    /**
     * 쿼리 준비
     */
    public function prepare($sql) {
        try {
            $this->stmt = $this->pdo->prepare($sql);
            return $this->stmt;
        } catch (PDOException $e) {
            $this->error = $e->getMessage();
            $this->logError('Query prepare failed: ' . $this->error . ' SQL: ' . $sql);
            return false;
        }
    }

    /**
     * 파라미터 바인딩
     */
    public function bind($param, $value, $type = null) {
        // Statement가 준비되지 않았으면 false 반환
        if (!$this->stmt) {
            $this->logError('Cannot bind parameter: Statement not prepared');
            return false;
        }

        if (is_null($type)) {
            switch (true) {
                case is_int($value):
                    $type = PDO::PARAM_INT;
                    break;
                case is_bool($value):
                    $type = PDO::PARAM_BOOL;
                    break;
                case is_null($value):
                    $type = PDO::PARAM_NULL;
                    break;
                default:
                    $type = PDO::PARAM_STR;
            }
        }

        try {
            return $this->stmt->bindValue($param, $value, $type);
        } catch (PDOException $e) {
            $this->error = $e->getMessage();
            $this->logError('Bind failed: ' . $this->error);
            return false;
        }
    }

    /**
     * 쿼리 실행
     */
    public function execute($params = null) {
        // Statement가 준비되지 않았으면 false 반환
        if (!$this->stmt) {
            $this->error = 'Cannot execute query: Statement not prepared';
            $this->logError($this->error);

            // 디버그 모드에서는 상세 에러 표시
            if ($this->debugMode) {
                die('데이터베이스 에러: ' . $this->error . '<br>prepare() 메서드가 실패했습니다. 로그를 확인하세요.');
            }

            return false;
        }

        try {
            if ($params) {
                return $this->stmt->execute($params);
            } else {
                return $this->stmt->execute();
            }
        } catch (PDOException $e) {
            $this->error = $e->getMessage();
            $this->logError('Query execution failed: ' . $this->error);
            return false;
        }
    }

    /**
     * 단일 행 반환
     */
    public function fetch($fetchStyle = PDO::FETCH_ASSOC) {
        return $this->stmt->fetch($fetchStyle);
    }

    /**
     * 모든 행 반환
     */
    public function fetchAll($fetchStyle = PDO::FETCH_ASSOC) {
        return $this->stmt->fetchAll($fetchStyle);
    }

    /**
     * 단일 값 반환
     */
    public function fetchColumn($columnNumber = 0) {
        return $this->stmt->fetchColumn($columnNumber);
    }

    /**
     * 영향받은 행 수 반환
     */
    public function rowCount() {
        return $this->stmt->rowCount();
    }

    /**
     * 마지막 삽입 ID 반환
     */
    public function lastInsertId() {
        return $this->pdo->lastInsertId();
    }

    /**
     * 트랜잭션 시작
     */
    public function beginTransaction() {
        return $this->pdo->beginTransaction();
    }

    /**
     * 트랜잭션 커밋
     */
    public function commit() {
        return $this->pdo->commit();
    }

    /**
     * 트랜잭션 롤백
     */
    public function rollBack() {
        return $this->pdo->rollBack();
    }

    /**
     * 트랜잭션 상태 확인
     */
    public function inTransaction() {
        return $this->pdo->inTransaction();
    }

    /**
     * 디버그 정보 출력
     */
    public function debugDumpParams() {
        return $this->stmt->debugDumpParams();
    }

    /**
     * 에러 메시지 반환
     */
    public function getError() {
        return $this->error;
    }

    /**
     * 에러 로깅
     */
    private function logError($message) {
        if (!defined('LOG_DIR')) {
            return;
        }

        $logFile = LOG_DIR . 'database_' . date('Y-m-d') . '.log';
        $timestamp = date('Y-m-d H:i:s');
        $logMessage = "[{$timestamp}] {$message}\n";

        @file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);
    }

    /**
     * SELECT 쿼리 헬퍼
     */
    public function select($table, $conditions = [], $columns = '*', $orderBy = '', $limit = '') {
        $sql = "SELECT {$columns} FROM {$table}";

        if (!empty($conditions)) {
            $whereClause = [];
            foreach ($conditions as $key => $value) {
                $whereClause[] = "{$key} = :{$key}";
            }
            $sql .= " WHERE " . implode(' AND ', $whereClause);
        }

        if ($orderBy) {
            $sql .= " ORDER BY {$orderBy}";
        }

        if ($limit) {
            $sql .= " LIMIT {$limit}";
        }

        $this->prepare($sql);

        foreach ($conditions as $key => $value) {
            $this->bind(":{$key}", $value);
        }

        $this->execute();
        return $this->fetchAll();
    }

    /**
     * INSERT 쿼리 헬퍼
     */
    public function insert($table, $data) {
        $columns = array_keys($data);
        $values = array_map(function($col) { return ":{$col}"; }, $columns);

        $sql = "INSERT INTO {$table} (" . implode(', ', $columns) . ") VALUES (" . implode(', ', $values) . ")";

        $this->prepare($sql);

        foreach ($data as $key => $value) {
            $this->bind(":{$key}", $value);
        }

        if ($this->execute()) {
            return $this->lastInsertId();
        }

        return false;
    }

    /**
     * UPDATE 쿼리 헬퍼
     */
    public function update($table, $data, $conditions) {
        $setClause = [];
        foreach ($data as $key => $value) {
            $setClause[] = "{$key} = :set_{$key}";
        }

        $whereClause = [];
        foreach ($conditions as $key => $value) {
            $whereClause[] = "{$key} = :where_{$key}";
        }

        $sql = "UPDATE {$table} SET " . implode(', ', $setClause) . " WHERE " . implode(' AND ', $whereClause);

        $this->prepare($sql);

        foreach ($data as $key => $value) {
            $this->bind(":set_{$key}", $value);
        }

        foreach ($conditions as $key => $value) {
            $this->bind(":where_{$key}", $value);
        }

        return $this->execute();
    }

    /**
     * DELETE 쿼리 헬퍼
     */
    public function delete($table, $conditions) {
        $whereClause = [];
        foreach ($conditions as $key => $value) {
            $whereClause[] = "{$key} = :{$key}";
        }

        $sql = "DELETE FROM {$table} WHERE " . implode(' AND ', $whereClause);

        $this->prepare($sql);

        foreach ($conditions as $key => $value) {
            $this->bind(":{$key}", $value);
        }

        return $this->execute();
    }

    /**
     * 테이블 존재 여부 확인
     */
    public function tableExists($table) {
        $sql = "SHOW TABLES LIKE :table";
        $this->prepare($sql);
        $this->bind(':table', $table);
        $this->execute();
        return $this->rowCount() > 0;
    }

    /**
     * 컬럼 존재 여부 확인
     */
    public function columnExists($table, $column) {
        $sql = "SHOW COLUMNS FROM {$table} LIKE :column";
        $this->prepare($sql);
        $this->bind(':column', $column);
        $this->execute();
        return $this->rowCount() > 0;
    }

    /**
     * Destructor
     */
    public function __destruct() {
        $this->pdo = null;
    }

    /**
     * Clone 방지
     */
    private function __clone() {}

    /**
     * Wakeup 방지
     */
    public function __wakeup() {}
}