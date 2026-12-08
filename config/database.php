<?php
/**
 * NØVA Fashion Wear — Database Connection (PDO Singleton)
 * File: config/database.php
 */

class Database
{
    private string $host    = 'localhost';
    private string $db      = 'nova_fashion';
    private string $user    = 'root';
    private string $pass    = '';
    private string $charset = 'utf8mb4';

    private static ?Database $instance = null;
    private PDO $pdo;

    // ----------------------------------------------------------------
    // Private constructor — prevents direct instantiation
    // ----------------------------------------------------------------
    private function __construct()
    {
        $dsn = "mysql:host={$this->host};dbname={$this->db};charset={$this->charset}";

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
        ];

        try {
            $this->pdo = new PDO($dsn, $this->user, $this->pass, $options);
        } catch (PDOException $e) {
            // In production, log the error rather than exposing it
            error_log('[NOVA DB] Connection failed: ' . $e->getMessage());
            http_response_code(500);
            die(json_encode([
                'success' => false,
                'message' => 'Database connection failed. Please try again later.',
            ]));
        }
    }

    // ----------------------------------------------------------------
    // Singleton accessor
    // ----------------------------------------------------------------
    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    // Prevent cloning and unserialization
    private function __clone() {}
    public function __wakeup(): void
    {
        throw new \Exception('Database singleton cannot be unserialized.');
    }

    // ----------------------------------------------------------------
    // Raw PDO connection
    // ----------------------------------------------------------------
    public function getConnection(): PDO
    {
        return $this->pdo;
    }

    // ----------------------------------------------------------------
    // Convenience query method (prepare + execute)
    // ----------------------------------------------------------------
    public function query(string $sql, array $params = []): PDOStatement
    {
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            error_log('[NOVA DB] Query failed: ' . $e->getMessage() . ' | SQL: ' . $sql);
            throw $e; // Re-throw so callers can handle it
        }
    }

    // ----------------------------------------------------------------
    // Fetch single row
    // ----------------------------------------------------------------
    public function fetchOne(string $sql, array $params = []): array|false
    {
        return $this->query($sql, $params)->fetch();
    }

    // ----------------------------------------------------------------
    // Fetch all rows
    // ----------------------------------------------------------------
    public function fetchAll(string $sql, array $params = []): array
    {
        return $this->query($sql, $params)->fetchAll();
    }

    // ----------------------------------------------------------------
    // Last inserted ID
    // ----------------------------------------------------------------
    public function lastInsertId(): string
    {
        return $this->pdo->lastInsertId();
    }

    // ----------------------------------------------------------------
    // Transaction helpers
    // ----------------------------------------------------------------
    public function beginTransaction(): bool
    {
        return $this->pdo->beginTransaction();
    }

    public function commit(): bool
    {
        return $this->pdo->commit();
    }

    public function rollBack(): bool
    {
        return $this->pdo->rollBack();
    }
}
