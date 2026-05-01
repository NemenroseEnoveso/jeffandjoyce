<?php

// Database credentials
define('DB_HOST', 'sql312.infinityfree.com');
define('DB_NAME', 'if0_41799017_wedding_db');
define('DB_USER', 'if0_41799017');
define('DB_PASS', '2oMrzFpzYD');
define('DB_CHARSET', 'utf8mb4');

/**
 * Database Connection Class
 * Handles all database operations using PDO
 */
class Database {
    private static $instance = null;
    private $connection;
    private $host;
    private $dbname;
    private $username;
    private $password;
    private $charset;

    /**
     * Private constructor for singleton pattern
     */
    private function __construct() {
        $this->host = DB_HOST;
        $this->dbname = DB_NAME;
        $this->username = DB_USER;
        $this->password = DB_PASS;
        $this->charset = DB_CHARSET;

        $this->connect();
    }

    /**
     * Get singleton instance of Database
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }

    /**
     * Establish database connection
     */
    private function connect() {
        try {
            $dsn = "mysql:host={$this->host};dbname={$this->dbname};charset={$this->charset}";
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES {$this->charset}"
            ];
            
            $this->connection = new PDO($dsn, $this->username, $this->password, $options);
        } catch (PDOException $e) {
            $this->handleError($e);
        }
    }


        /**
     * Create default admin user with correct password hash
     */
    public function createDefaultAdmin() {
        // Check if admin exists
        $adminExists = $this->fetchOne("SELECT id FROM admin_users WHERE username = ?", ['admin']);
        
        if (!$adminExists) {
            // Create new admin with correct password hash
            $hashedPassword = password_hash('admin123', PASSWORD_DEFAULT);
            $this->insert('admin_users', [
                'username' => 'admin',
                'password_hash' => $hashedPassword
            ]);
            return true;
        } else {
            // Reset password to ensure it works
            $hashedPassword = password_hash('admin123', PASSWORD_DEFAULT);
            $this->update('admin_users', ['password_hash' => $hashedPassword], 'username = ?', ['admin']);
            return true;
        }
    }

    /**
     * Get the PDO connection
     */
    public function getConnection() {
        return $this->connection;
    }

    /**
     * Prepare and execute a query
     */
    public function query($sql, $params = []) {
        try {
            $stmt = $this->connection->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            $this->handleError($e);
            return false;
        }
    }

    /**
     * Get single record
     */
    public function fetchOne($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        return $stmt ? $stmt->fetch() : false;
    }

    /**
     * Get multiple records
     */
    public function fetchAll($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        return $stmt ? $stmt->fetchAll() : [];
    }

    /**
     * Insert record and return last insert ID
     */
    public function insert($table, $data) {
        $fields = array_keys($data);
        $placeholders = array_fill(0, count($fields), '?');
        
        $sql = "INSERT INTO {$table} (" . implode(', ', $fields) . ") 
                VALUES (" . implode(', ', $placeholders) . ")";
        
        $this->query($sql, array_values($data));
        return $this->connection->lastInsertId();
    }

    /**
     * Update records
     */
    public function update($table, $data, $where, $whereParams = []) {
        $set = [];
        foreach ($data as $field => $value) {
            $set[] = "{$field} = ?";
        }
        
        $sql = "UPDATE {$table} SET " . implode(', ', $set) . " WHERE {$where}";
        $params = array_merge(array_values($data), $whereParams);
        
        $stmt = $this->query($sql, $params);
        return $stmt ? $stmt->rowCount() : 0;
    }

    /**
     * Delete records
     */
    public function delete($table, $where, $params = []) {
        $sql = "DELETE FROM {$table} WHERE {$where}";
        $stmt = $this->query($sql, $params);
        return $stmt ? $stmt->rowCount() : 0;
    }

    /**
     * Get count of records
     */
    public function count($table, $where = '', $params = []) {
        $sql = "SELECT COUNT(*) as total FROM {$table}";
        if ($where) {
            $sql .= " WHERE {$where}";
        }
        $result = $this->fetchOne($sql, $params);
        return $result ? (int)$result['total'] : 0;
    }

    /**
     * Begin transaction
     */
    public function beginTransaction() {
        return $this->connection->beginTransaction();
    }

    /**
     * Commit transaction
     */
    public function commit() {
        return $this->connection->commit();
    }

    /**
     * Rollback transaction
     */
    public function rollback() {
        return $this->connection->rollBack();
    }

    /**
     * Sanitize input data
     */
    public function sanitize($input) {
        if (is_array($input)) {
            return array_map([$this, 'sanitize'], $input);
        }
        return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
    }

    /**
     * Validate email
     */
    public function validateEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL);
    }

    /**
     * Handle database errors
     */
    private function handleError($e) {
        // For development - log errors
        error_log("Database Error: " . $e->getMessage() . " in " . $e->getFile() . " on line " . $e->getLine());
        
        // For production - show user-friendly message
        if (defined('ENVIRONMENT') && ENVIRONMENT === 'development') {
            die("Database Error: " . $e->getMessage());
        } else {
            die("A database error occurred. Please try again later.");
        }
    }

    /**
     * Check if table exists
     */
    public function tableExists($table) {
        $result = $this->fetchOne("SHOW TABLES LIKE '{$table}'");
        return !empty($result);
    }

    /**
     * Create RSVP table if not exists
     */
    public function createRsvpTable() {
        $sql = "CREATE TABLE IF NOT EXISTS rsvp_responses (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            email VARCHAR(100) NOT NULL,
            phone VARCHAR(20),
            guests INT DEFAULT 1,
            attendance ENUM('yes', 'no') DEFAULT 'yes',
            dietary VARCHAR(200),
            message TEXT,
            ip_address VARCHAR(45),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_email (email),
            INDEX idx_attendance (attendance),
            INDEX idx_created_at (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        
        return $this->query($sql);
    }

    /**
     * Create guest wishes table if not exists
     */
    public function createWishesTable() {
        $sql = "CREATE TABLE IF NOT EXISTS guest_wishes (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            message TEXT NOT NULL,
            is_approved BOOLEAN DEFAULT TRUE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_created_at (created_at),
            INDEX idx_approved (is_approved)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        
        return $this->query($sql);
    }

    /**
     * Create admin users table if not exists
     */
    public function createAdminTable() {
        $sql = "CREATE TABLE IF NOT EXISTS admin_users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        
        return $this->query($sql);
    }

    /**
     * Initialize all tables
     */
    public function initializeTables() {
        $this->createRsvpTable();
        $this->createWishesTable();
        $this->createAdminTable();
        
        // Check if default admin exists
        $adminExists = $this->fetchOne("SELECT id FROM admin_users WHERE username = ?", ['admin']);
        if (!$adminExists) {
            $defaultPassword = password_hash('admin123', PASSWORD_DEFAULT);
            $this->insert('admin_users', [
                'username' => 'admin',
                'password_hash' => $defaultPassword
            ]);
        }
    }

    /**
     * Get RSVP statistics
     */
    public function getRsvpStats() {
        $stats = [];
        
        // Total RSVPs
        $stats['total'] = $this->count('rsvp_responses');
        
        // Attending count
        $stats['attending'] = $this->count('rsvp_responses', "attendance = 'yes'");
        
        // Declined count
        $stats['declined'] = $this->count('rsvp_responses', "attendance = 'no'");
        
        // Total guests
        $result = $this->fetchOne("SELECT SUM(guests) as total_guests FROM rsvp_responses WHERE attendance = 'yes'");
        $stats['total_guests'] = $result ? (int)$result['total_guests'] : 0;
        
        // Recent RSVPs (last 7 days)
        $stats['recent'] = $this->count('rsvp_responses', "created_at > DATE_SUB(NOW(), INTERVAL 7 DAY)");
        
        return $stats;
    }

    /**
     * Get recent RSVPs with pagination
     */
    public function getRecentRsvps($limit = 20, $offset = 0) {
        return $this->fetchAll(
            "SELECT * FROM rsvp_responses ORDER BY created_at DESC LIMIT ? OFFSET ?",
            [$limit, $offset]
        );
    }

    /**
     * Get guest wishes with pagination
     */
    public function getGuestWishes($limit = 30, $offset = 0, $approvedOnly = true) {
        $where = $approvedOnly ? "WHERE is_approved = 1" : "";
        return $this->fetchAll(
            "SELECT * FROM guest_wishes {$where} ORDER BY created_at DESC LIMIT ? OFFSET ?",
            [$limit, $offset]
        );
    }

    /**
     * Add guest wish
     */
    public function addGuestWish($name, $message) {
        return $this->insert('guest_wishes', [
            'name' => $this->sanitize($name),
            'message' => $this->sanitize($message),
            'is_approved' => 1
        ]);
    }

    /**
     * Add RSVP response
     */
    public function addRsvp($data) {
        return $this->insert('rsvp_responses', [
            'name' => $this->sanitize($data['name']),
            'email' => $this->sanitize($data['email']),
            'phone' => isset($data['phone']) ? $this->sanitize($data['phone']) : null,
            'guests' => (int)$data['guests'],
            'attendance' => $data['attendance'],
            'dietary' => isset($data['dietary']) ? $this->sanitize($data['dietary']) : null,
            'message' => isset($data['message']) ? $this->sanitize($data['message']) : null,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null
        ]);
    }

    /**
     * Check for duplicate RSVP (same email within 24 hours)
     */
    public function isDuplicateRsvp($email) {
        $result = $this->fetchOne(
            "SELECT id FROM rsvp_responses WHERE email = ? AND created_at > DATE_SUB(NOW(), INTERVAL 1 DAY)",
            [$email]
        );
        return !empty($result);
    }

    /**
     * Search RSVPs by name or email
     */
    public function searchRsvps($keyword) {
        $keyword = "%{$keyword}%";
        return $this->fetchAll(
            "SELECT * FROM rsvp_responses WHERE name LIKE ? OR email LIKE ? ORDER BY created_at DESC",
            [$keyword, $keyword]
        );
    }

    /**
     * Export RSVP data to CSV
     */
    public function exportRsvpToCsv() {
        $rsvps = $this->fetchAll(
            "SELECT name, email, phone, guests, attendance, dietary, message, created_at 
             FROM rsvp_responses ORDER BY created_at DESC"
        );
        
        $filename = "wedding_rsvp_export_" . date('Y-m-d') . ".csv";
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        
        $output = fopen('php://output', 'w');
        fputcsv($output, ['Name', 'Email', 'Phone', 'Guests', 'Attendance', 'Dietary', 'Message', 'Date']);
        
        foreach ($rsvps as $rsvp) {
            fputcsv($output, $rsvp);
        }
        
        fclose($output);
        exit;
    }
}

/**
 * Helper function to get database instance
 */
function db() {
    return Database::getInstance();
}

/**
 * Initialize database on first run
 */
function initDatabase() {
    $db = db();
    $db->initializeTables();
    return true;
}

// Auto-initialize if tables don't exist (optional - remove in production)
if (!db()->tableExists('rsvp_responses')) {
    initDatabase();
}
?>