<?php
/**
 * Database Configuration and Connection
 * SQLite Database for Tinkerstore Quotation System
 */

class Database {
    private static $instance = null;
    private $db;

    private function __construct() {
        $dbPath = __DIR__ . '/../data/tinkerstore.db';
        $dbDir = dirname($dbPath);
        
        // Create data directory if it doesn't exist
        if (!is_dir($dbDir)) {
            mkdir($dbDir, 0755, true);
        }
        
        try {
            $this->db = new PDO('sqlite:' . $dbPath);
            $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            
            // Initialize database schema
            $this->initializeSchema();
        } catch (PDOException $e) {
            die("Database connection failed: " . $e->getMessage());
        }
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getConnection() {
        return $this->db;
    }

    /**
     * Initialize database schema
     */
    private function initializeSchema() {
        // Users table
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                username TEXT UNIQUE NOT NULL,
                password TEXT NOT NULL,
                full_name TEXT NOT NULL,
                email TEXT,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ");

        // Items table
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS items (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                item_code TEXT UNIQUE NOT NULL,
                item_name TEXT NOT NULL,
                purchase_price REAL NOT NULL,
                profit_percentage REAL NOT NULL,
                selling_price REAL NOT NULL,
                category TEXT,
                unit TEXT DEFAULT 'pcs',
                description TEXT,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ");

        // Quotations table
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS quotations (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                quotation_number TEXT UNIQUE NOT NULL,
                customer_name TEXT,
                customer_email TEXT,
                customer_phone TEXT,
                subtotal_amount REAL NOT NULL,
                gst_percentage REAL DEFAULT 0,
                gst_amount REAL DEFAULT 0,
                total_amount REAL NOT NULL,
                validity_days INTEGER DEFAULT 30,
                status TEXT DEFAULT 'Draft',
                created_by INTEGER NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (created_by) REFERENCES users(id)
            )
        ");
        
        // Add GST columns and validity_days if they don't exist (for existing databases)
        $columns = [];
        $result = $this->db->query("PRAGMA table_info(quotations)");
        while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
            $columns[] = $row['name'];
        }
        
        if (!in_array('subtotal_amount', $columns)) {
            try {
                $this->db->exec("ALTER TABLE quotations ADD COLUMN subtotal_amount REAL DEFAULT 0");
                // Update existing records
                $this->db->exec("UPDATE quotations SET subtotal_amount = total_amount WHERE subtotal_amount = 0");
            } catch (PDOException $e) {}
        }
        if (!in_array('gst_percentage', $columns)) {
            try {
                $this->db->exec("ALTER TABLE quotations ADD COLUMN gst_percentage REAL DEFAULT 0");
            } catch (PDOException $e) {}
        }
        if (!in_array('gst_amount', $columns)) {
            try {
                $this->db->exec("ALTER TABLE quotations ADD COLUMN gst_amount REAL DEFAULT 0");
            } catch (PDOException $e) {}
        }
        if (!in_array('validity_days', $columns)) {
            try {
                $this->db->exec("ALTER TABLE quotations ADD COLUMN validity_days INTEGER DEFAULT 30");
            } catch (PDOException $e) {}
        }
        if (!in_array('status', $columns)) {
            try {
                $this->db->exec("ALTER TABLE quotations ADD COLUMN status TEXT DEFAULT 'Draft'");
            } catch (PDOException $e) {}
        }
        
        // Add new columns to items table if they don't exist
        $itemColumns = [];
        $result = $this->db->query("PRAGMA table_info(items)");
        while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
            $itemColumns[] = $row['name'];
        }
        
        if (!in_array('category', $itemColumns)) {
            try {
                $this->db->exec("ALTER TABLE items ADD COLUMN category TEXT");
            } catch (PDOException $e) {}
        }
        if (!in_array('unit', $itemColumns)) {
            try {
                $this->db->exec("ALTER TABLE items ADD COLUMN unit TEXT DEFAULT 'pcs'");
                $this->db->exec("UPDATE items SET unit = 'pcs' WHERE unit IS NULL");
            } catch (PDOException $e) {}
        }
        if (!in_array('description', $itemColumns)) {
            try {
                $this->db->exec("ALTER TABLE items ADD COLUMN description TEXT");
            } catch (PDOException $e) {}
        }
        
        // Add missing columns to kits table if they don't exist
        $kitColumns = [];
        $result = $this->db->query("PRAGMA table_info(kits)");
        while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
            $kitColumns[] = $row['name'];
        }
        
        if (!in_array('created_by', $kitColumns)) {
            try {
                $this->db->exec("ALTER TABLE kits ADD COLUMN created_by INTEGER");
                // Set default created_by for existing kits (use first user or 1)
                $userStmt = $this->db->query("SELECT id FROM users ORDER BY id LIMIT 1");
                $firstUser = $userStmt->fetch();
                if ($firstUser) {
                    $this->db->exec("UPDATE kits SET created_by = " . intval($firstUser['id']) . " WHERE created_by IS NULL");
                } else {
                    // If no users exist, set to 1 (will fail foreign key if user doesn't exist, but better than NULL)
                    $this->db->exec("UPDATE kits SET created_by = 1 WHERE created_by IS NULL");
                }
            } catch (PDOException $e) {}
        }
        if (!in_array('description', $kitColumns)) {
            try {
                $this->db->exec("ALTER TABLE kits ADD COLUMN description TEXT");
            } catch (PDOException $e) {}
        }
        if (!in_array('category', $kitColumns)) {
            try {
                $this->db->exec("ALTER TABLE kits ADD COLUMN category TEXT");
            } catch (PDOException $e) {}
        }
        if (!in_array('total_price', $kitColumns)) {
            try {
                $this->db->exec("ALTER TABLE kits ADD COLUMN total_price REAL NOT NULL DEFAULT 0");
            } catch (PDOException $e) {}
        }

        // Quotation items table
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS quotation_items (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                quotation_id INTEGER NOT NULL,
                item_id INTEGER NOT NULL,
                quantity INTEGER NOT NULL,
                unit_price REAL NOT NULL,
                total_price REAL NOT NULL,
                FOREIGN KEY (quotation_id) REFERENCES quotations(id) ON DELETE CASCADE,
                FOREIGN KEY (item_id) REFERENCES items(id)
            )
        ");

        // Kits table
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS kits (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                kit_code TEXT UNIQUE NOT NULL,
                kit_name TEXT NOT NULL,
                description TEXT,
                total_price REAL NOT NULL DEFAULT 0,
                category TEXT,
                created_by INTEGER NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (created_by) REFERENCES users(id)
            )
        ");

        // Kit items table (items that belong to a kit)
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS kit_items (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                kit_id INTEGER NOT NULL,
                item_id INTEGER NOT NULL,
                quantity INTEGER NOT NULL DEFAULT 1,
                unit_price REAL NOT NULL,
                total_price REAL NOT NULL,
                FOREIGN KEY (kit_id) REFERENCES kits(id) ON DELETE CASCADE,
                FOREIGN KEY (item_id) REFERENCES items(id)
            )
        ");

        // AI Guide Rules table
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS ai_guide_rules (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                rule_name TEXT NOT NULL,
                condition_type TEXT NOT NULL,
                condition_value TEXT,
                message TEXT NOT NULL,
                suggested_action TEXT,
                priority INTEGER DEFAULT 0,
                is_active INTEGER DEFAULT 1,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ");

        // AI Guide Dismissed Tips (to avoid repeating)
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS ai_guide_dismissed (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                rule_id INTEGER,
                tip_message TEXT,
                dismissed_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id)
            )
        ");

        // Insert default AI guide rules
        $this->initializeAIGuideRules();

        // Create default admin user if not exists
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM users");
        $stmt->execute();
        if ($stmt->fetchColumn() == 0) {
            $defaultPassword = password_hash('admin123', PASSWORD_DEFAULT);
            $this->db->exec("
                INSERT INTO users (username, password, full_name, email) 
                VALUES ('admin', '$defaultPassword', 'Administrator', 'admin@tinkerstore.com')
            ");
        }
    }

    /**
     * Initialize AI Guide Rules
     */
    private function initializeAIGuideRules() {
        // Check if rules already exist
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM ai_guide_rules");
        $stmt->execute();
        if ($stmt->fetchColumn() > 0) {
            return; // Rules already exist
        }

        $rules = [
            [
                'rule_name' => 'Welcome Message',
                'condition_type' => 'first_login',
                'condition_value' => 'true',
                'message' => 'Hi 👋 I\'m your assistant. I can help you create quotations step-by-step.',
                'suggested_action' => 'dashboard',
                'priority' => 10
            ],
            [
                'rule_name' => 'No Items Exist',
                'condition_type' => 'items_count',
                'condition_value' => '0',
                'message' => 'You don\'t have any items yet. Would you like to add items to your catalog?',
                'suggested_action' => 'items/add.php',
                'priority' => 9
            ],
            [
                'rule_name' => 'No Quotations Exist',
                'condition_type' => 'quotations_count',
                'condition_value' => '0',
                'message' => 'You haven\'t created any quotations yet. Start by adding items, then create your first quotation!',
                'suggested_action' => 'quotation/create.php',
                'priority' => 8
            ],
            [
                'rule_name' => 'Suggest Bulk Upload',
                'condition_type' => 'items_count',
                'condition_value' => 'less_than_5',
                'message' => 'Tip: If you have many items, try using bulk CSV upload to save time!',
                'suggested_action' => 'items/upload.php',
                'priority' => 5
            ],
            [
                'rule_name' => 'Dashboard Help',
                'condition_type' => 'page',
                'condition_value' => 'dashboard',
                'message' => 'From here you can manage items, create quotations, or view existing quotations.',
                'suggested_action' => null,
                'priority' => 3
            ]
        ];

        $stmt = $this->db->prepare("
            INSERT INTO ai_guide_rules (rule_name, condition_type, condition_value, message, suggested_action, priority)
            VALUES (?, ?, ?, ?, ?, ?)
        ");

        foreach ($rules as $rule) {
            $stmt->execute([
                $rule['rule_name'],
                $rule['condition_type'],
                $rule['condition_value'],
                $rule['message'],
                $rule['suggested_action'],
                $rule['priority']
            ]);
        }
    }
}
?>

