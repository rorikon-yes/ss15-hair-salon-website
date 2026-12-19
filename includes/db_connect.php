<?php
// includes/db_connect.php
// Database connection + schema creation/migration for SS15 Hair Salon.

mysqli_report(MYSQLI_REPORT_OFF);

$host = 'localhost';
$dbname = 'ss15_hair_salon';
$username = 'root';
$password = '';

function dbFail($message) {
    if (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false) {
        header('Content-Type: application/json');
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $message]);
    } else {
        echo '<div style="margin:120px auto;max-width:900px;padding:24px;background:#161616;color:#d4cfc7;border:1px solid #c9a96e;font-family:Arial;line-height:1.7;">';
        echo '<h2 style="color:#c9a96e;">Database Error</h2>';
        echo '<p>' . htmlspecialchars($message) . '</p>';
        echo '</div>';
    }
    exit;
}

$conn = new mysqli($host, $username, $password);
if ($conn->connect_error) {
    dbFail('Cannot connect to MySQL. Make sure XAMPP MySQL is running. Error: ' . $conn->connect_error);
}

$conn->set_charset('utf8mb4');

if (!$conn->query("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci")) {
    dbFail('Could not create/select database: ' . $conn->error);
}

if (!$conn->select_db($dbname)) {
    dbFail('Could not select database: ' . $conn->error);
}

function tableExists($conn, $tableName) {
    $safe = $conn->real_escape_string($tableName);
    $res = $conn->query("SHOW TABLES LIKE '$safe'");
    return $res && $res->num_rows > 0;
}

function columnExists($conn, $tableName, $columnName) {
    $safeTable = $conn->real_escape_string($tableName);
    $safeCol = $conn->real_escape_string($columnName);
    $res = $conn->query("SHOW COLUMNS FROM `$safeTable` LIKE '$safeCol'");
    return $res && $res->num_rows > 0;
}


function createAdminUsersTable($conn) {
    $sql = "CREATE TABLE IF NOT EXISTS admin_users (
        admin_id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    if (!$conn->query($sql)) dbFail('Could not create admin_users table: ' . $conn->error);

    $res = $conn->query("SELECT admin_id FROM admin_users WHERE username = 'admin' LIMIT 1");
    if ($res && $res->num_rows === 0) {
        $defaultHash = password_hash('admin123', PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO admin_users (username, password_hash) VALUES ('admin', ?)");
        $stmt->bind_param('s', $defaultHash);
        $stmt->execute();
        $stmt->close();
    }
}

function createCustomersTable($conn) {
    $sql = "CREATE TABLE IF NOT EXISTS customers (
        customer_id INT AUTO_INCREMENT PRIMARY KEY,
        customer_name VARCHAR(100) NOT NULL,
        email VARCHAR(150) NOT NULL,
        contact VARCHAR(30) NOT NULL,
        email_verified TINYINT(1) NOT NULL DEFAULT 0,
        email_verified_at DATETIME NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_customer_email (email)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    if (!$conn->query($sql)) dbFail('Could not create customers table: ' . $conn->error);
}

function createAppointmentsTable($conn) {
    $sql = "CREATE TABLE IF NOT EXISTS appointments (
        appointment_id INT AUTO_INCREMENT PRIMARY KEY,
        customer_id INT NOT NULL,
        service_type VARCHAR(100) NULL,
        service_price_min DECIMAL(10,2) NOT NULL DEFAULT 0,
        loyalty_points_eligible INT NOT NULL DEFAULT 0,
        loyalty_points_awarded INT NOT NULL DEFAULT 0,
        loyalty_points_credited TINYINT(1) NOT NULL DEFAULT 0,
        appointment_date DATE NOT NULL,
        appointment_time TIME NOT NULL,
        message TEXT NULL,
        status VARCHAR(40) NOT NULL DEFAULT 'Pending Email Verification',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        CONSTRAINT fk_appointments_customer
            FOREIGN KEY (customer_id) REFERENCES customers(customer_id)
            ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    if (!$conn->query($sql)) dbFail('Could not create appointments table: ' . $conn->error);
}

function addServiceTypeColumn($conn) {
    if (!columnExists($conn, 'appointments', 'service_type')) {
        if (!$conn->query("ALTER TABLE appointments ADD COLUMN service_type VARCHAR(100) NULL AFTER customer_id")) {
            dbFail('Could not add service_type column to appointments: ' . $conn->error);
        }
    }
}

function addAppointmentLoyaltyColumns($conn) {
    // These columns store the minimum price used for points, the points an
    // appointment can earn, and whether those points have been credited.
    $addCols = [
        'service_price_min' => "ALTER TABLE appointments ADD COLUMN service_price_min DECIMAL(10,2) NOT NULL DEFAULT 0",
        'loyalty_points_eligible' => "ALTER TABLE appointments ADD COLUMN loyalty_points_eligible INT NOT NULL DEFAULT 0",
        'loyalty_points_awarded' => "ALTER TABLE appointments ADD COLUMN loyalty_points_awarded INT NOT NULL DEFAULT 0",
        'loyalty_points_credited' => "ALTER TABLE appointments ADD COLUMN loyalty_points_credited TINYINT(1) NOT NULL DEFAULT 0",
        'is_promotion' => "ALTER TABLE appointments ADD COLUMN is_promotion TINYINT(1) NOT NULL DEFAULT 0",
        'reward_refunded' => "ALTER TABLE appointments ADD COLUMN reward_refunded TINYINT(1) NOT NULL DEFAULT 0",
        'promotion_title' => "ALTER TABLE appointments ADD COLUMN promotion_title VARCHAR(150) NULL",
        'reward_title' => "ALTER TABLE appointments ADD COLUMN reward_title VARCHAR(150) NULL",
        'reward_points' => "ALTER TABLE appointments ADD COLUMN reward_points INT NOT NULL DEFAULT 0",
    ];
    foreach ($addCols as $colName => $sql) {
        if (!columnExists($conn, 'appointments', $colName)) {
            if (!$conn->query($sql)) {
                dbFail('Could not add column ' . $colName . ' to appointments: ' . $conn->error);
            }
        }
    }
}

function createEmailVerificationTokensTable($conn) {
    $sql = "CREATE TABLE IF NOT EXISTS email_verification_tokens (
        token_id INT AUTO_INCREMENT PRIMARY KEY,
        customer_id INT NOT NULL,
        appointment_id INT NOT NULL,
        token VARCHAR(128) NOT NULL,
        expires_at DATETIME NOT NULL,
        used_at DATETIME NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_token (token),
        CONSTRAINT fk_tokens_customer
            FOREIGN KEY (customer_id) REFERENCES customers(customer_id)
            ON DELETE CASCADE,
        CONSTRAINT fk_tokens_appointment
            FOREIGN KEY (appointment_id) REFERENCES appointments(appointment_id)
            ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    if (!$conn->query($sql)) dbFail('Could not create email_verification_tokens table: ' . $conn->error);
}

function createPasswordResetTokensTable($conn) {
    $sql = "CREATE TABLE IF NOT EXISTS customer_password_reset_tokens (
        reset_id INT AUTO_INCREMENT PRIMARY KEY,
        customer_id INT NOT NULL,
        token_hash CHAR(64) NOT NULL UNIQUE,
        expires_at DATETIME NOT NULL,
        used_at DATETIME NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_reset_customer_created (customer_id, created_at),
        CONSTRAINT fk_reset_customer FOREIGN KEY (customer_id) REFERENCES customers(customer_id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    if (!$conn->query($sql)) dbFail('Could not create password reset table: ' . $conn->error);
}

function createEmailLogsTable($conn) {
    $sql = "CREATE TABLE IF NOT EXISTS email_logs (
        email_log_id INT AUTO_INCREMENT PRIMARY KEY,
        customer_id INT NULL,
        appointment_id INT NULL,
        email_type VARCHAR(50) NOT NULL,
        recipient_email VARCHAR(150) NOT NULL,
        subject VARCHAR(255) NOT NULL,
        status VARCHAR(20) NOT NULL,
        error_message TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_email_type_appointment (email_type, appointment_id),
        CONSTRAINT fk_logs_customer
            FOREIGN KEY (customer_id) REFERENCES customers(customer_id)
            ON DELETE SET NULL,
        CONSTRAINT fk_logs_appointment
            FOREIGN KEY (appointment_id) REFERENCES appointments(appointment_id)
            ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    if (!$conn->query($sql)) dbFail('Could not create email_logs table: ' . $conn->error);
}

function createCustomerLoginColumns($conn) {
    // Add customer login/password + profile columns to customers table if missing.
    $addCols = [
        "password_version INT NOT NULL DEFAULT 0" => "ALTER TABLE customers ADD COLUMN password_version INT NOT NULL DEFAULT 0",
        "must_change_password TINYINT(1) NOT NULL DEFAULT 0" => "ALTER TABLE customers ADD COLUMN must_change_password TINYINT(1) NOT NULL DEFAULT 0",
        "temporary_password_expires_at DATETIME NULL" => "ALTER TABLE customers ADD COLUMN temporary_password_expires_at DATETIME NULL",
        "password_hash VARCHAR(255) NULL" => "ALTER TABLE customers ADD COLUMN password_hash VARCHAR(255) NULL",
        "face_shape VARCHAR(50) NULL" => "ALTER TABLE customers ADD COLUMN face_shape VARCHAR(50) NULL",
        "height VARCHAR(20) NULL" => "ALTER TABLE customers ADD COLUMN height VARCHAR(20) NULL",
        "hair_type VARCHAR(50) NULL" => "ALTER TABLE customers ADD COLUMN hair_type VARCHAR(50) NULL",
        "loyalty_points INT NOT NULL DEFAULT 0" => "ALTER TABLE customers ADD COLUMN loyalty_points INT NOT NULL DEFAULT 0",
    ];
    foreach ($addCols as $colDesc => $sql) {
        $colName = explode(' ', $colDesc)[0];
        if (!columnExists($conn, 'customers', $colName)) {
            if (!$conn->query($sql)) dbFail('Could not add column ' . $colName . ' to customers: ' . $conn->error);
        }
    }
}

function createLoyaltyTransactionsTable($conn) {
    $sql = "CREATE TABLE IF NOT EXISTS loyalty_transactions (
        transaction_id INT AUTO_INCREMENT PRIMARY KEY,
        customer_id INT NOT NULL,
        points INT NOT NULL,
        type ENUM('earn', 'redeem', 'adjust') NOT NULL,
        description VARCHAR(255) NULL,
        reference_type VARCHAR(50) NULL,
        reference_id INT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT fk_loyalty_customer
            FOREIGN KEY (customer_id) REFERENCES customers(customer_id)
            ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    if (!$conn->query($sql)) dbFail('Could not create loyalty_transactions table: ' . $conn->error);
}

function createServiceHistoryTable($conn) {
    $sql = "CREATE TABLE IF NOT EXISTS service_history (
        service_id INT AUTO_INCREMENT PRIMARY KEY,
        customer_id INT NOT NULL,
        appointment_id INT NULL,
        service_type VARCHAR(100) NOT NULL,
        service_date DATE NOT NULL,
        notes TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT fk_service_customer
            FOREIGN KEY (customer_id) REFERENCES customers(customer_id)
            ON DELETE CASCADE,
        CONSTRAINT fk_service_appointment
            FOREIGN KEY (appointment_id) REFERENCES appointments(appointment_id)
            ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    if (!$conn->query($sql)) dbFail('Could not create service_history table: ' . $conn->error);
}

function createGalleryBookmarksTable($conn) {
    $sql = "CREATE TABLE IF NOT EXISTS gallery_bookmarks (
        bookmark_id INT AUTO_INCREMENT PRIMARY KEY,
        customer_id INT NOT NULL,
        image_url VARCHAR(500) NOT NULL,
        image_title VARCHAR(200) NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_customer_image (customer_id, image_url),
        CONSTRAINT fk_bookmark_customer
            FOREIGN KEY (customer_id) REFERENCES customers(customer_id)
            ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    if (!$conn->query($sql)) dbFail('Could not create gallery_bookmarks table: ' . $conn->error);
}

function createPromotionsTable($conn) {
    $sql = "CREATE TABLE IF NOT EXISTS promotions (
        promo_id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(150) NOT NULL,
        description TEXT NULL,
        image_url VARCHAR(500) NULL,
        start_date DATE NULL,
        end_date DATE NULL,
        discount VARCHAR(50) NULL,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    if (!$conn->query($sql)) dbFail('Could not create promotions table: ' . $conn->error);
}

function upgradePromotionsAndRequests($conn) {
    $cols = $conn->query("SHOW COLUMNS FROM promotions WHERE Field IN ('start_date','end_date')");
    while ($col = $cols->fetch_assoc()) {
        if ($col['Null'] !== 'YES' && !$conn->query("ALTER TABLE promotions MODIFY `" . $col['Field'] . "` DATE NULL")) dbFail('Could not update promotion dates.');
    }
    if (!$conn->query("CREATE TABLE IF NOT EXISTS ss15_schema_state (state_key VARCHAR(100) PRIMARY KEY) ENGINE=InnoDB")) dbFail('Could not create migration state table.');
    if (!$conn->query("CREATE TABLE IF NOT EXISTS appointment_change_requests (
      request_id INT AUTO_INCREMENT PRIMARY KEY, appointment_id INT NOT NULL, customer_id INT NOT NULL,
      request_type VARCHAR(20) NOT NULL, proposed_date DATE NULL, proposed_time TIME NULL,
      status VARCHAR(20) NOT NULL DEFAULT 'Pending', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      resolved_at DATETIME NULL, resolved_by_admin_id INT NULL,
      INDEX idx_change_status (status), INDEX idx_change_customer (customer_id),
      FOREIGN KEY (appointment_id) REFERENCES appointments(appointment_id) ON DELETE CASCADE,
      FOREIGN KEY (customer_id) REFERENCES customers(customer_id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4")) dbFail('Could not create appointment requests table.');
    // Import existing local poster offers exactly once, preserving admin edits and deactivations.
    $conn->begin_transaction();
    if (!$conn->query("INSERT IGNORE INTO ss15_schema_state (state_key) VALUES ('poster_offers_imported_v1')")) { $conn->rollback(); dbFail('Could not initialize promotion migration.'); }
    if ($conn->affected_rows === 1) {
        $posters = require __DIR__ . '/promotion_posters.php';
        $stmt = $conn->prepare('INSERT INTO promotions (title, description, image_url, start_date, end_date, discount, is_active) VALUES (?, ?, ?, ?, ?, ?, 1)');
        if (!$stmt) { $conn->rollback(); dbFail('Could not prepare promotion migration.'); }
        foreach ($posters as $p) {
            $stmt->bind_param('ssssss', $p['title'], $p['description'], $p['image_url'], $p['start_date'], $p['end_date'], $p['discount']);
            if (!$stmt->execute()) { $conn->rollback(); dbFail('Could not import promotion posters.'); }
        }
        $stmt->close();
    }
    if (!$conn->commit()) dbFail('Could not finish promotion migration.');
}

function createAppointmentStatusHistoryTable($conn) {
    $sql = "CREATE TABLE IF NOT EXISTS appointment_status_history (
        history_id INT AUTO_INCREMENT PRIMARY KEY,
        appointment_id INT NOT NULL,
        old_status VARCHAR(40) NULL,
        new_status VARCHAR(40) NOT NULL,
        changed_by_admin_id INT NULL,
        changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT fk_hist_appointment
            FOREIGN KEY (appointment_id) REFERENCES appointments(appointment_id)
            ON DELETE CASCADE,
        CONSTRAINT fk_hist_admin
            FOREIGN KEY (changed_by_admin_id) REFERENCES admin_users(admin_id)
            ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    if (!$conn->query($sql)) dbFail('Could not create appointment_status_history table: ' . $conn->error);
}

function createAdminActionLogTable($conn) {
    $sql = "CREATE TABLE IF NOT EXISTS admin_action_log (
        log_id INT AUTO_INCREMENT PRIMARY KEY,
        admin_id INT NULL,
        action VARCHAR(100) NOT NULL,
        target_type VARCHAR(50) NULL,
        target_id INT NULL,
        details TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT fk_alog_admin
            FOREIGN KEY (admin_id) REFERENCES admin_users(admin_id)
            ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    if (!$conn->query($sql)) dbFail('Could not create admin_action_log table: ' . $conn->error);
}

function createIndexes($conn) {
    // MySQL does not support CREATE INDEX IF NOT EXISTS. Check first, then
    // use standard CREATE INDEX; tolerate a concurrent duplicate creation.
    $indexes = [
        ['appointments', 'idx_appt_date_time', 'appointment_date, appointment_time'],
        ['appointments', 'idx_appt_status', 'status'],
        ['appointments', 'idx_appt_customer', 'customer_id'],
        ['loyalty_transactions', 'idx_loyalty_customer', 'customer_id'],
        ['service_history', 'idx_service_customer', 'customer_id'],
        ['gallery_bookmarks', 'idx_bookmark_customer', 'customer_id'],
        ['promotions', 'idx_promo_dates', 'start_date, end_date'],
    ];
    foreach ($indexes as [$table, $name, $columns]) {
        $existing = $conn->query("SHOW INDEX FROM `{$table}` WHERE Key_name = '{$name}'");
        if ($existing && $existing->num_rows > 0) continue;
        if (!$conn->query("CREATE INDEX `{$name}` ON `{$table}` ({$columns})") && $conn->errno !== 1061) {
            error_log('SS15 could not create index ' . $name . ': ' . $conn->error);
        }
    }
}

function migrateLegacyAppointmentsIfNeeded($conn) {
    if (!tableExists($conn, 'appointments')) return;
    if (columnExists($conn, 'appointments', 'customer_id')) return;

    $legacyTable = 'appointments_legacy_' . date('YmdHis');
    if (!$conn->query("RENAME TABLE appointments TO `$legacyTable`")) {
        dbFail('Could not rename old appointments table: ' . $conn->error);
    }

    createAppointmentsTable($conn);

    $legacyRows = $conn->query("SELECT * FROM `$legacyTable`");
    if (!$legacyRows) return;

    while ($row = $legacyRows->fetch_assoc()) {
        $name = $row['customer_name'] ?? 'Unknown Customer';
        $email = $row['email'] ?? ('unknown_' . uniqid() . '@example.com');
        $contact = $row['contact'] ?? '';
        $date = $row['appointment_date'] ?? date('Y-m-d');
        $time = $row['appointment_time'] ?? '11:00:00';
        $message = $row['message'] ?? '';
        $status = $row['status'] ?? 'Pending';

        $stmt = $conn->prepare("INSERT INTO customers (customer_name, email, contact, email_verified, email_verified_at) VALUES (?, ?, ?, 0, NULL) ON DUPLICATE KEY UPDATE customer_name = VALUES(customer_name), contact = VALUES(contact)");
        $stmt->bind_param('sss', $name, $email, $contact);
        $stmt->execute();
        $stmt->close();

        $stmt = $conn->prepare("SELECT customer_id FROM customers WHERE email = ? LIMIT 1");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $customer = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$customer) continue;

        $customerId = (int)$customer['customer_id'];
        $stmt = $conn->prepare("INSERT INTO appointments (customer_id, appointment_date, appointment_time, message, status) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param('issss', $customerId, $date, $time, $message, $status);
        $stmt->execute();
        $stmt->close();
    }
}

createAdminUsersTable($conn);
createCustomersTable($conn);
createCustomerLoginColumns($conn);

// Appointments must exist before tables with foreign keys to it are created.
// migrateLegacyAppointmentsIfNeeded() creates the modern table when upgrading
// an old schema; createAppointmentsTable() is safe to call afterwards.
migrateLegacyAppointmentsIfNeeded($conn);
createAppointmentsTable($conn);
addServiceTypeColumn($conn);
addAppointmentLoyaltyColumns($conn);

createLoyaltyTransactionsTable($conn);
createServiceHistoryTable($conn);
createGalleryBookmarksTable($conn);
createPromotionsTable($conn);
upgradePromotionsAndRequests($conn);
createAppointmentStatusHistoryTable($conn);
createAdminActionLogTable($conn);
createEmailVerificationTokensTable($conn);
createPasswordResetTokensTable($conn);
createEmailLogsTable($conn);
createIndexes($conn);
?>
