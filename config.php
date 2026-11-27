<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
    $hostForCookie = strtolower((string) preg_replace('/:\d+$/', '', (string) ($_SERVER['HTTP_HOST'] ?? '')));
    if (in_array($hostForCookie, ['beautysecret.beauty', 'www.beautysecret.beauty'], true)) {
        $https = true;
    }
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

date_default_timezone_set('America/Costa_Rica');

/** Sube este valor al publicar cambios en CSS/JS para invalidar cache en todos los navegadores. */
const APP_ASSET_VERSION = '20261021.1';
const APP_NAME = 'Beauty Secrets';

$dbHost = 'localhost';
$dbUser = 'beauty_user';
$dbPass = 'beauty_password';
$dbName = 'beauty';

$appHost = strtolower((string) preg_replace('/:\d+$/', '', (string) ($_SERVER['HTTP_HOST'] ?? '')));
$isProductionHost = in_array($appHost, ['beautysecret.beauty', 'www.beautysecret.beauty'], true);
if (!$isProductionHost && is_file(__DIR__ . '/config.local.php')) {
    require __DIR__ . '/config.local.php';
}

try {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $conn = new mysqli($dbHost, $dbUser, $dbPass, $dbName);
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    error_log('Beauty Secrets DB: ' . $e->getMessage());
    http_response_code(500);
    exit('No se pudo conectar a la base de datos. En el hosting de beautysecret.beauty tienen que existir la base beauty y el usuario beauty_user.');
}

try {
    // Costa Rica no usa horario de verano: fuerza NOW()/TIMESTAMP a -06:00.
    $conn->query("SET time_zone = '-06:00'");
} catch (mysqli_sql_exception $e) {
    error_log('Beauty Secrets time_zone: ' . $e->getMessage());
}

function appIsProduction(): bool
{
    $host = strtolower((string) preg_replace('/:\d+$/', '', (string) ($_SERVER['HTTP_HOST'] ?? '')));
    return in_array($host, ['beautysecret.beauty', 'www.beautysecret.beauty'], true);
}

/** Carpeta web de la app. Vacía en https://beautysecret.beauty/ */
function appWebBase(): string
{
    if (appIsProduction()) {
        return '';
    }
    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $dir = rtrim(dirname($script), '/');
    if ($dir === '' || $dir === '/' || $dir === '.' || $dir === '\\') {
        return '';
    }
    return $dir;
}

function appBaseUrl(): string
{
    if (appIsProduction()) {
        return 'https://beautysecret.beauty';
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
    $scheme = $https ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return $scheme . '://' . $host . appWebBase();
}

function appUrl(string $path = ''): string
{
    $path = ltrim(str_replace('\\', '/', $path), '/');
    $base = appWebBase();
    if ($path === '') {
        return $base === '' ? '/' : $base . '/';
    }
    return ($base === '' ? '' : $base) . '/' . $path;
}

function appCostaRicaNow(): string
{
    return (new DateTime('now', new DateTimeZone('America/Costa_Rica')))->format('Y-m-d H:i:s');
}

/**
 * Combina la fecha de $dateSource con la hora de $dateTimeKeep.
 * Ambos se interpretan en America/Costa_Rica.
 */
function appCombineDateKeepTime(string $dateSource, string $dateTimeKeep): string
{
    $tz = new DateTimeZone('America/Costa_Rica');
    try {
        $datePart = (new DateTime($dateSource, $tz))->format('Y-m-d');
    } catch (Throwable $e) {
        $datePart = (new DateTime('now', $tz))->format('Y-m-d');
    }
    try {
        $timePart = (new DateTime($dateTimeKeep, $tz))->format('H:i:s');
    } catch (Throwable $e) {
        $timePart = '00:00:00';
    }
    return $datePart . ' ' . $timePart;
}

function dbTableExists(mysqli $conn, string $table): bool
{
    $safe = $conn->real_escape_string($table);
    $result = $conn->query("SHOW TABLES LIKE '{$safe}'");
    return $result !== false && $result->num_rows > 0;
}

function dbColumnExists(mysqli $conn, string $table, string $column): bool
{
    $tbl = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    $safeCol = $conn->real_escape_string($column);
    $result = $conn->query("SHOW COLUMNS FROM `{$tbl}` LIKE '{$safeCol}'");
    return $result !== false && $result->num_rows > 0;
}

function beautyServiceCategories(): array
{
    return [
        'unas' => 'Uñas',
        'cabello' => 'Cabello',
        'cejas' => 'Cejas y pestañas',
        'facial' => 'Facial',
        'bienestar' => 'Bienestar',
        'general' => 'Otros',
    ];
}

function ensureCoreSchema(mysqli $conn): void
{
    $conn->query("
        CREATE TABLE IF NOT EXISTS roles (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(50) NOT NULL UNIQUE
        )
    ");

    $conn->query("
        CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            full_name VARCHAR(120) NOT NULL,
            email VARCHAR(120) NOT NULL UNIQUE,
            phone VARCHAR(30) NULL,
            password_hash VARCHAR(255) NOT NULL,
            role_id INT NOT NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (role_id) REFERENCES roles(id)
        )
    ");

    $conn->query("
        CREATE TABLE IF NOT EXISTS services (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(220) NOT NULL,
            category_key VARCHAR(48) NOT NULL DEFAULT 'general',
            vehicle_tier VARCHAR(24) NULL,
            duration_minutes INT NOT NULL,
            price DECIMAL(10,2) NOT NULL,
            reference_price DECIMAL(10,2) NULL,
            sort_order INT NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");

    $conn->query("
        CREATE TABLE IF NOT EXISTS appointments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            client_id INT NOT NULL,
            staff_id INT NOT NULL,
            service_id INT NOT NULL,
            custom_amount DECIMAL(10,2) NULL,
            plate_id INT NULL,
            start_datetime DATETIME NOT NULL,
            end_datetime DATETIME NOT NULL,
            status ENUM('pendiente','confirmada','completada','cancelada') DEFAULT 'pendiente',
            payment_dismissed TINYINT(1) NOT NULL DEFAULT 0,
            notes TEXT NULL,
            created_by INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (client_id) REFERENCES users(id),
            FOREIGN KEY (staff_id) REFERENCES users(id),
            FOREIGN KEY (service_id) REFERENCES services(id),
            FOREIGN KEY (created_by) REFERENCES users(id)
        )
    ");

    $conn->query("
        CREATE TABLE IF NOT EXISTS appointment_payments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            appointment_id INT NOT NULL,
            amount DECIMAL(10,2) NOT NULL,
            method VARCHAR(50) NOT NULL,
            paid_at DATETIME NOT NULL,
            receipt_path VARCHAR(255) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (appointment_id) REFERENCES appointments(id)
        )
    ");

    $conn->query("
        CREATE TABLE IF NOT EXISTS staff_time_blocks (
            id INT AUTO_INCREMENT PRIMARY KEY,
            staff_id INT NOT NULL,
            block_start DATETIME NOT NULL,
            block_end DATETIME NOT NULL,
            is_full_day TINYINT(1) NOT NULL DEFAULT 0,
            reason VARCHAR(255) NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_by INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (staff_id) REFERENCES users(id),
            FOREIGN KEY (created_by) REFERENCES users(id)
        )
    ");

    $conn->query("
        CREATE TABLE IF NOT EXISTS products (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(120) NOT NULL,
            sku VARCHAR(80) NULL,
            sale_price DECIMAL(10,2) NOT NULL,
            cost_price DECIMAL(10,2) NOT NULL DEFAULT 0,
            stock INT NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");

    $conn->query("
        CREATE TABLE IF NOT EXISTS product_sales (
            id INT AUTO_INCREMENT PRIMARY KEY,
            product_id INT NOT NULL,
            quantity INT NOT NULL,
            unit_price DECIMAL(10,2) NOT NULL,
            unit_cost DECIMAL(10,2) NOT NULL DEFAULT 0,
            total_amount DECIMAL(10,2) NOT NULL,
            sold_at DATETIME NOT NULL,
            notes VARCHAR(255) NULL,
            sold_by INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (product_id) REFERENCES products(id),
            FOREIGN KEY (sold_by) REFERENCES users(id)
        )
    ");

    $conn->query("
        CREATE TABLE IF NOT EXISTS expenses (
            id INT AUTO_INCREMENT PRIMARY KEY,
            category VARCHAR(80) NOT NULL,
            description VARCHAR(255) NOT NULL,
            amount DECIMAL(10,2) NOT NULL,
            expense_date DATE NOT NULL,
            created_by INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (created_by) REFERENCES users(id)
        )
    ");

    $conn->query("
        CREATE TABLE IF NOT EXISTS user_module_permissions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            module_key VARCHAR(50) NOT NULL,
            is_allowed TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_user_module (user_id, module_key),
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        )
    ");
}

function seedBeautyDefaults(mysqli $conn): void
{
    $conn->query("INSERT IGNORE INTO roles (id, name) VALUES (1, 'admin'), (2, 'staff'), (3, 'cliente')");

    $userCount = (int) ($conn->query('SELECT COUNT(*) AS c FROM users')->fetch_assoc()['c'] ?? 0);
    if ($userCount === 0) {
        $ins = $conn->prepare('
            INSERT INTO users (full_name, email, phone, password_hash, role_id, is_active)
            VALUES (?, ?, ?, ?, ?, 1)
        ');
        $accounts = [
            ['Administradora', 'admin@beautysecrets.local', '88880000', password_hash('admin123', PASSWORD_DEFAULT), 1],
            ['Estilista 1', 'staff1@beautysecrets.local', '88880001', password_hash('staff123', PASSWORD_DEFAULT), 2],
            ['Estilista 2', 'staff2@beautysecrets.local', '88880002', password_hash('staff123', PASSWORD_DEFAULT), 2],
        ];
        foreach ($accounts as [$name, $email, $phone, $hash, $roleId]) {
            $ins->bind_param('ssssi', $name, $email, $phone, $hash, $roleId);
            $ins->execute();
        }
    }

    $serviceCount = (int) ($conn->query('SELECT COUNT(*) AS c FROM services')->fetch_assoc()['c'] ?? 0);
    if ($serviceCount === 0) {
        $ins = $conn->prepare('
            INSERT INTO services (name, category_key, duration_minutes, price, sort_order, is_active)
            VALUES (?, ?, ?, ?, ?, 1)
        ');
        $catalog = [
            ['Manicure clásico', 'unas', 45, 8000.0, 10],
            ['Manicure en gel', 'unas', 75, 15000.0, 20],
            ['Pedicure spa', 'unas', 60, 12000.0, 30],
            ['Corte dama', 'cabello', 45, 12000.0, 40],
            ['Corte caballero', 'cabello', 30, 8000.0, 50],
            ['Brushing y peinado', 'cabello', 40, 10000.0, 60],
            ['Tinte completo', 'cabello', 120, 28000.0, 70],
            ['Diseño de cejas', 'cejas', 30, 7000.0, 80],
            ['Lifting de pestañas', 'cejas', 60, 18000.0, 90],
            ['Limpieza facial', 'facial', 60, 20000.0, 100],
            ['Hidratación facial', 'facial', 50, 18000.0, 110],
            ['Masaje relajante', 'bienestar', 60, 22000.0, 120],
        ];
        foreach ($catalog as [$name, $category, $minutes, $price, $sort]) {
            $ins->bind_param('ssidi', $name, $category, $minutes, $price, $sort);
            $ins->execute();
        }
    }
}

function runSchemaMigrations(mysqli $conn): void
{
    try {
        ensureCoreSchema($conn);
        if (dbTableExists($conn, 'appointments')) {
            $hasCustomAmount = $conn->query("SHOW COLUMNS FROM appointments LIKE 'custom_amount'");
            if ($hasCustomAmount && $hasCustomAmount->num_rows === 0) {
                $conn->query("ALTER TABLE appointments ADD COLUMN custom_amount DECIMAL(10,2) NULL AFTER service_id");
            }
        }

        $conn->query("
            CREATE TABLE IF NOT EXISTS user_module_permissions (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                module_key VARCHAR(50) NOT NULL,
                is_allowed TINYINT(1) NOT NULL DEFAULT 1,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uniq_user_module (user_id, module_key),
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            )
        ");

        $conn->query("
            CREATE TABLE IF NOT EXISTS staff_time_blocks (
                id INT AUTO_INCREMENT PRIMARY KEY,
                staff_id INT NOT NULL,
                block_start DATETIME NOT NULL,
                block_end DATETIME NOT NULL,
                is_full_day TINYINT(1) NOT NULL DEFAULT 0,
                reason VARCHAR(255) NULL,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_by INT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (staff_id) REFERENCES users(id),
                FOREIGN KEY (created_by) REFERENCES users(id)
            )
        ");

        if (dbTableExists($conn, 'appointment_payments')) {
            $hasReceiptPath = $conn->query("SHOW COLUMNS FROM appointment_payments LIKE 'receipt_path'");
            if ($hasReceiptPath && $hasReceiptPath->num_rows === 0) {
                $conn->query("ALTER TABLE appointment_payments ADD COLUMN receipt_path VARCHAR(255) NULL AFTER paid_at");
            }
        }

        if (dbTableExists($conn, 'appointments') && !dbColumnExists($conn, 'appointments', 'payment_dismissed')) {
            $conn->query('ALTER TABLE appointments ADD COLUMN payment_dismissed TINYINT(1) NOT NULL DEFAULT 0 AFTER status');
        }

        $conn->query("
            CREATE TABLE IF NOT EXISTS products (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(120) NOT NULL,
                sku VARCHAR(80) NULL,
                sale_price DECIMAL(10,2) NOT NULL,
                cost_price DECIMAL(10,2) NOT NULL DEFAULT 0,
                stock INT NOT NULL DEFAULT 0,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )
        ");

        $conn->query("
            CREATE TABLE IF NOT EXISTS product_sales (
                id INT AUTO_INCREMENT PRIMARY KEY,
                product_id INT NOT NULL,
                quantity INT NOT NULL,
                unit_price DECIMAL(10,2) NOT NULL,
                unit_cost DECIMAL(10,2) NOT NULL DEFAULT 0,
                total_amount DECIMAL(10,2) NOT NULL,
                sold_at DATETIME NOT NULL,
                notes VARCHAR(255) NULL,
                sold_by INT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (product_id) REFERENCES products(id),
                FOREIGN KEY (sold_by) REFERENCES users(id)
            )
        ");

        $conn->query("
            CREATE TABLE IF NOT EXISTS expenses (
                id INT AUTO_INCREMENT PRIMARY KEY,
                category VARCHAR(80) NOT NULL,
                description VARCHAR(255) NOT NULL,
                amount DECIMAL(10,2) NOT NULL,
                expense_date DATE NOT NULL,
                created_by INT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (created_by) REFERENCES users(id)
            )
        ");

        if (dbTableExists($conn, 'services')) {
            $nameLen = $conn->query("
                SELECT CHARACTER_MAXIMUM_LENGTH AS m
                FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE()
                  AND TABLE_NAME = 'services'
                  AND COLUMN_NAME = 'name'
            ");
            if ($nameLen && ($nr = $nameLen->fetch_assoc()) && isset($nr['m']) && (int) $nr['m'] < 220) {
                $conn->query('ALTER TABLE services MODIFY COLUMN name VARCHAR(220) NOT NULL');
            }
            if (!dbColumnExists($conn, 'services', 'category_key')) {
                $conn->query("
                    ALTER TABLE services
                    ADD COLUMN category_key VARCHAR(48) NOT NULL DEFAULT 'general' AFTER name,
                    ADD COLUMN vehicle_tier VARCHAR(24) NULL AFTER category_key
                ");
            }
            if (!dbColumnExists($conn, 'services', 'reference_price')) {
                $conn->query("
                    ALTER TABLE services
                    ADD COLUMN reference_price DECIMAL(10,2) NULL AFTER price,
                    ADD COLUMN sort_order INT NOT NULL DEFAULT 0 AFTER reference_price
                ");
            }
        }

        $conn->query("
            CREATE TABLE IF NOT EXISTS client_plates (
                id INT AUTO_INCREMENT PRIMARY KEY,
                plate_normalized VARCHAR(16) NOT NULL,
                plate_display VARCHAR(24) NOT NULL,
                client_id INT NULL,
                vehicle_label VARCHAR(120) NULL,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uniq_plate_normalized (plate_normalized),
                KEY idx_client_plates_client (client_id),
                FOREIGN KEY (client_id) REFERENCES users(id) ON DELETE SET NULL
            )
        ");

        $conn->query("
            CREATE TABLE IF NOT EXISTS plate_interactions (
                id INT AUTO_INCREMENT PRIMARY KEY,
                plate_id INT NOT NULL,
                kind ENUM('acercamiento','contacto','nota','redes_sociales') NOT NULL DEFAULT 'acercamiento',
                notes TEXT NULL,
                interaction_at DATETIME NOT NULL,
                appointment_id INT NULL,
                created_by INT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                KEY idx_plate_interactions_plate (plate_id),
                FOREIGN KEY (plate_id) REFERENCES client_plates(id) ON DELETE CASCADE,
                FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE SET NULL,
                FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
            )
        ");

        $kindCol = $conn->query("SHOW COLUMNS FROM plate_interactions LIKE 'kind'");
        $kindRow = $kindCol ? $kindCol->fetch_assoc() : null;
        if ($kindRow && !str_contains((string) ($kindRow['Type'] ?? ''), 'redes_sociales')) {
            $conn->query("
                ALTER TABLE plate_interactions
                MODIFY kind ENUM('acercamiento','contacto','nota','redes_sociales') NOT NULL DEFAULT 'acercamiento'
            ");
        }

        if (dbTableExists($conn, 'appointments') && !dbColumnExists($conn, 'appointments', 'plate_id')) {
            $conn->query('ALTER TABLE appointments ADD COLUMN plate_id INT NULL AFTER client_id');
        }
        
        require_once __DIR__ . '/includes/plate_notes_lib.php';
        ensurePlateNotesSchema($conn);

        require_once __DIR__ . '/includes/loyalty_lib.php';
        ensureLoyaltySchema($conn);

        require_once __DIR__ . '/includes/boleta_lib.php';
        ensureBoletaSchema($conn);

        require_once __DIR__ . '/includes/staff_attendance_lib.php';
        ensureStaffAttendanceSchema($conn);

        seedBeautyDefaults($conn);
    } catch (mysqli_sql_exception $e) {
        error_log('Beauty Secrets schema: ' . $e->getMessage());
    }
}

runSchemaMigrations($conn);

function getAllModules(): array
{
    return [
        'dashboard' => ['label' => 'Inicio', 'path' => 'dashboard.php'],
        'appointments' => ['label' => 'Reservas', 'path' => 'appointments.php'],
        'calendar' => ['label' => 'Calendario', 'path' => 'calendar.php'],
        'services' => ['label' => 'Servicios', 'path' => 'services.php'],
        'money' => ['label' => 'Caja', 'path' => 'money.php'],
        'products' => ['label' => 'Productos', 'path' => 'products.php'],
        'expenses' => ['label' => 'Costos', 'path' => 'expenses.php'],
        'reports' => ['label' => 'Reportes', 'path' => 'reports.php'],
        'whatsapp' => ['label' => 'WhatsApp', 'path' => 'whatsapp.php'],
        'staff_blocks' => ['label' => 'Bloqueos', 'path' => 'staff_blocks.php'],
        'boletas' => ['label' => 'Boletas', 'path' => 'boletas.php'],
        'clients' => ['label' => 'Clientes', 'path' => 'clients.php'],
        'plate_notes' => ['label' => 'Recordatorios', 'path' => 'plate_notes.php'],
        'staff_attendance' => ['label' => 'Personal', 'path' => 'staff_attendance.php'],
        'users' => ['label' => 'Usuarios', 'path' => 'users.php']
    ];
}

function getUserAllowedModules(mysqli $conn, int $userId, string $roleName): array
{
    $allModules = array_keys(getAllModules());

    if ($roleName === 'admin') {
        return $allModules;
    }

    if ($roleName === 'cliente') {
        return ['appointments', 'calendar'];
    }

    $stmt = $conn->prepare("SELECT module_key FROM user_module_permissions WHERE user_id = ? AND is_allowed = 1");
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    if (!empty($rows)) {
        $allowed = array_map(static fn($r) => $r['module_key'], $rows);
        return array_values(array_intersect($allowed, $allModules));
    }

    if ($roleName === 'admin' || $roleName === 'staff') {
        return $allModules;
    }

    return ['dashboard'];
}

function canAccessModule(string $moduleKey): bool
{
    if (!isset($_SESSION['user'])) {
        return false;
    }
    if (($_SESSION['user']['role_name'] ?? '') === 'admin') {
        return true;
    }
    $allowed = $_SESSION['user']['allowed_modules'] ?? [];
    return in_array($moduleKey, $allowed, true);
}

function requireModuleAccess(string $moduleKey): void
{
    if (!canAccessModule($moduleKey)) {
        flash('error', 'No tienes permiso para acceder a este modulo.');
        header('Location: dashboard.php');
        exit;
    }
}

function hasStaffBlockConflict(mysqli $conn, int $staffId, string $startSql, string $endSql): bool
{
    $stmt = $conn->prepare("
        SELECT id
        FROM staff_time_blocks
        WHERE staff_id = ?
          AND is_active = 1
          AND (? < block_end AND ? > block_start)
        LIMIT 1
    ");
    $stmt->bind_param('iss', $staffId, $startSql, $endSql);
    $stmt->execute();
    return (bool) $stmt->get_result()->fetch_assoc();
}

/** @return int[] IDs de staff activos, orden fijo para rotacion */
function getActiveStaffIdsOrdered(mysqli $conn): array
{
    $result = $conn->query("
        SELECT u.id
        FROM users u
        JOIN roles r ON r.id = u.role_id
        WHERE r.name = 'staff' AND u.is_active = 1
        ORDER BY u.id ASC
    ");
    if (!$result) {
        return [];
    }
    return array_map(static fn(array $row): int => (int) $row['id'], $result->fetch_all(MYSQLI_ASSOC));
}

/** Cantidades por servicio desde el formulario publico (permite repetir el mismo servicio). */
function parseServiceIdsFromBookingRequest(array $serviceQty): array
{
    $ids = [];
    foreach ($serviceQty as $rawId => $rawQty) {
        $id = (int) $rawId;
        $qty = max(0, (int) $rawQty);
        if ($id <= 0 || $qty === 0) {
            continue;
        }
        for ($i = 0; $i < $qty; $i++) {
            $ids[] = $id;
        }
    }
    return $ids;
}

/**
 * @return array{duration:int,total:float,lines:string[],names:string[],primary_service_id:int}|null
 */
function computeBookingFromServiceIds(mysqli $conn, array $serviceIds): ?array
{
    if ($serviceIds === []) {
        return null;
    }
    $uniqueIds = array_values(array_unique($serviceIds));
    $placeholders = implode(',', array_fill(0, count($uniqueIds), '?'));
    $types = str_repeat('i', count($uniqueIds));
    $stmt = $conn->prepare("
        SELECT id, name, duration_minutes, price
        FROM services
        WHERE id IN ({$placeholders}) AND is_active = 1
    ");
    $stmt->bind_param($types, ...$uniqueIds);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    if (count($rows) !== count($uniqueIds)) {
        return null;
    }
    $map = [];
    foreach ($rows as $row) {
        $map[(int) $row['id']] = $row;
    }

    $duration = 0;
    $total = 0.0;
    $counts = array_count_values($serviceIds);
    $lines = [];
    $names = [];
    foreach ($counts as $id => $qty) {
        $svc = $map[$id];
        $duration += (int) $svc['duration_minutes'] * $qty;
        $lineTotal = (float) $svc['price'] * $qty;
        $total += $lineTotal;
        $label = $svc['name'];
        if ($qty > 1) {
            $label .= ' x' . $qty;
        }
        $lines[] = $label . ' (₡' . number_format($lineTotal, 0, ',', '.') . ')';
        for ($i = 0; $i < $qty; $i++) {
            $names[] = $svc['name'];
        }
    }

    return [
        'duration' => $duration,
        'total' => $total,
        'lines' => $lines,
        'names' => $names,
        'primary_service_id' => (int) $serviceIds[0],
    ];
}

/** Cupos simultaneos por franja (ej. 2 vehiculos a la misma hora). */
function bookingParallelCapacity(): int
{
    return 2;
}

function bookingActiveStatusesSql(): string
{
    return "'pendiente','confirmada','completada'";
}

/** Reservas con la misma hora de inicio (minuto), p. ej. dos a las 09:00. */
function countAppointmentsAtStartMinute(
    mysqli $conn,
    string $startSql,
    int $excludeAppointmentId = 0
): int {
    $minuteKey = (new DateTime($startSql))->format('Y-m-d H:i');
    $sql = "
        SELECT COUNT(*) AS total
        FROM appointments
        WHERE status IN (" . bookingActiveStatusesSql() . ")
          AND DATE_FORMAT(start_datetime, '%Y-%m-%d %H:%i') = ?
    ";
    if ($excludeAppointmentId > 0) {
        $sql .= ' AND id <> ?';
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('si', $minuteKey, $excludeAppointmentId);
    } else {
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('s', $minuteKey);
    }
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    return (int) ($row['total'] ?? 0);
}

function countOverlappingAppointmentsGlobal(
    mysqli $conn,
    string $startSql,
    string $endSql,
    int $excludeAppointmentId = 0
): int {
    $sql = "
        SELECT COUNT(*) AS total
        FROM appointments
        WHERE status IN (" . bookingActiveStatusesSql() . ")
          AND (? < end_datetime AND ? > start_datetime)
    ";
    if ($excludeAppointmentId > 0) {
        $sql .= ' AND id <> ?';
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('ssi', $startSql, $endSql, $excludeAppointmentId);
    } else {
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('ss', $startSql, $endSql);
    }
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    return (int) ($row['total'] ?? 0);
}

function bookingSlotUsageCount(
    mysqli $conn,
    string $startSql,
    string $endSql,
    int $excludeAppointmentId = 0
): int {
    return max(
        countAppointmentsAtStartMinute($conn, $startSql, $excludeAppointmentId),
        countOverlappingAppointmentsGlobal($conn, $startSql, $endSql, $excludeAppointmentId)
    );
}

function lockAppointmentsForBookingSlot(mysqli $conn, string $startSql, string $endSql): void
{
    $stmt = $conn->prepare("
        SELECT id
        FROM appointments
        WHERE status IN (" . bookingActiveStatusesSql() . ")
          AND start_datetime < ?
          AND end_datetime > ?
        FOR UPDATE
    ");
    $stmt->bind_param('ss', $endSql, $startSql);
    $stmt->execute();
    $stmt->store_result();
}

function isBookingSlotAvailable(
    mysqli $conn,
    string $startSql,
    string $endSql,
    int $excludeAppointmentId = 0
): bool {
    if (bookingSlotUsageCount($conn, $startSql, $endSql, $excludeAppointmentId) >= bookingParallelCapacity()) {
        return false;
    }

    return assignStaffInOrder($conn, $startSql, $endSql, $excludeAppointmentId) !== null;
}

/**
 * Bloquea cupo, asigna tecnico e inserta la cita en una sola transaccion.
 *
 * @param callable(int): bool $insertFn Recibe staff_id; debe ejecutar el INSERT y devolver true si tuvo exito.
 */
function createAppointmentInBookingSlot(
    mysqli $conn,
    string $startSql,
    string $endSql,
    callable $insertFn,
    int $excludeAppointmentId = 0
): bool {
    $conn->begin_transaction();

    try {
        lockAppointmentsForBookingSlot($conn, $startSql, $endSql);

        if (bookingSlotUsageCount($conn, $startSql, $endSql, $excludeAppointmentId) >= bookingParallelCapacity()) {
            $conn->rollback();

            return false;
        }

        $staffId = assignStaffInOrder($conn, $startSql, $endSql, $excludeAppointmentId);
        if ($staffId === null) {
            $conn->rollback();

            return false;
        }

        if (!$insertFn($staffId)) {
            $conn->rollback();

            return false;
        }

        $conn->commit();

        return true;
    } catch (Throwable $e) {
        $conn->rollback();
        throw $e;
    }
}

function hasAppointmentOverlap(
    mysqli $conn,
    int $staffId,
    string $startSql,
    string $endSql,
    int $excludeAppointmentId = 0
): bool {
    $sql = "
        SELECT id FROM appointments
        WHERE staff_id = ?
          AND status IN ('pendiente','confirmada','completada')
          AND (? < end_datetime AND ? > start_datetime)
    ";
    if ($excludeAppointmentId > 0) {
        $sql .= ' AND id <> ? LIMIT 1';
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('issi', $staffId, $startSql, $endSql, $excludeAppointmentId);
    } else {
        $sql .= ' LIMIT 1';
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('iss', $staffId, $startSql, $endSql);
    }
    $stmt->execute();
    return (bool) $stmt->get_result()->fetch_assoc();
}

function isStaffFreeForSlot(
    mysqli $conn,
    int $staffId,
    string $startSql,
    string $endSql,
    int $excludeAppointmentId = 0
): bool {
    if (hasAppointmentOverlap($conn, $staffId, $startSql, $endSql, $excludeAppointmentId)) {
        return false;
    }

    return !hasStaffBlockConflict($conn, $staffId, $startSql, $endSql);
}

/** Asigna el siguiente staff disponible segun orden de ID (rotacion). */
function normalizePhoneDigits(string $phone): string
{
    return preg_replace('/\D+/', '', $phone);
}

function phonesMatch(string $phoneA, string $phoneB): bool
{
    $a = normalizePhoneDigits($phoneA);
    $b = normalizePhoneDigits($phoneB);
    if ($a === '' || $b === '') {
        return false;
    }
    if ($a === $b) {
        return true;
    }
    if (strlen($a) >= 8 && strlen($b) >= 8) {
        return substr($a, -8) === substr($b, -8);
    }
    return false;
}

/**
 * Busca cliente por email, celular o nombre; si no existe, lo crea.
 */
function findOrCreateClient(mysqli $conn, string $fullName, string $email, string $phone): ?int
{
    $fullName = trim($fullName);
    $email = trim(mb_strtolower($email));
    $phone = trim($phone);

    if ($fullName === '' || ($email === '' && $phone === '')) {
        return null;
    }

    $roleRow = $conn->query("SELECT id FROM roles WHERE name = 'cliente' LIMIT 1");
    $role = $roleRow ? $roleRow->fetch_assoc() : null;
    if (!$role) {
        return null;
    }
    $clientRoleId = (int) $role['id'];

    $foundId = null;

    if ($email !== '') {
        $stmt = $conn->prepare("
            SELECT u.id
            FROM users u
            JOIN roles r ON r.id = u.role_id
            WHERE u.email = ? AND r.name = 'cliente' AND u.is_active = 1
            LIMIT 1
        ");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        if ($row) {
            $foundId = (int) $row['id'];
        }
    }

    if ($foundId === null && $phone !== '') {
        $list = $conn->query("
            SELECT u.id, u.phone
            FROM users u
            JOIN roles r ON r.id = u.role_id
            WHERE r.name = 'cliente' AND u.is_active = 1
        ");
        if ($list) {
            while ($row = $list->fetch_assoc()) {
                if (phonesMatch($phone, (string) ($row['phone'] ?? ''))) {
                    $foundId = (int) $row['id'];
                    break;
                }
            }
        }
    }

    if ($foundId === null) {
        $stmt = $conn->prepare("
            SELECT u.id
            FROM users u
            JOIN roles r ON r.id = u.role_id
            WHERE LOWER(u.full_name) = LOWER(?) AND r.name = 'cliente' AND u.is_active = 1
            LIMIT 1
        ");
        $stmt->bind_param('s', $fullName);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        if ($row) {
            $foundId = (int) $row['id'];
        }
    }

    if ($foundId !== null) {
        $upd = $conn->prepare('UPDATE users SET full_name = ?, email = ?, phone = ? WHERE id = ? LIMIT 1');
        $updEmail = $email !== '' ? $email : null;
        $updPhone = $phone !== '' ? $phone : null;
        $cur = $conn->prepare('SELECT email, phone FROM users WHERE id = ? LIMIT 1');
        $cur->bind_param('i', $foundId);
        $cur->execute();
        $curRow = $cur->get_result()->fetch_assoc();
        $finalEmail = $updEmail ?? ($curRow['email'] ?? '');
        $finalPhone = $updPhone ?? ($curRow['phone'] ?? '');
        $upd->bind_param('sssi', $fullName, $finalEmail, $finalPhone, $foundId);
        $upd->execute();
        return $foundId;
    }

    if ($email === '') {
        $digits = normalizePhoneDigits($phone);
        $email = 'cliente' . ($digits !== '' ? $digits : (string) time()) . '@reservas.beautysecrets.local';
    }

    $checkEmail = $conn->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
    $checkEmail->bind_param('s', $email);
    $checkEmail->execute();
    if ($checkEmail->get_result()->fetch_assoc()) {
        $email = 'cliente' . time() . '_' . bin2hex(random_bytes(3)) . '@reservas.beautysecrets.local';
    }

    $tempPassword = password_hash(bin2hex(random_bytes(6)), PASSWORD_DEFAULT);
    $ins = $conn->prepare('
        INSERT INTO users (full_name, email, phone, password_hash, role_id, is_active)
        VALUES (?, ?, ?, ?, ?, 1)
    ');
    $ins->bind_param('ssssi', $fullName, $email, $phone, $tempPassword, $clientRoleId);
    if (!$ins->execute()) {
        return null;
    }
    return (int) $ins->insert_id;
}

function normalizePlate(string $plate): string
{
    $plate = strtoupper(trim($plate));
    return (string) preg_replace('/[^A-Z0-9]/', '', $plate);
}

function formatPlateDisplay(string $plate): string
{
    $n = normalizePlate($plate);
    return $n !== '' ? $n : trim($plate);
}

/** @return array<string, mixed>|null */
function findPlateByNormalized(mysqli $conn, string $plate): ?array
{
    $normalized = normalizePlate($plate);
    if ($normalized === '') {
        return null;
    }
    $stmt = $conn->prepare('
        SELECT p.*, u.full_name AS client_name, u.email AS client_email, u.phone AS client_phone
        FROM client_plates p
        LEFT JOIN users u ON u.id = p.client_id
        WHERE p.plate_normalized = ? AND p.is_active = 1
        LIMIT 1
    ');
    $stmt->bind_param('s', $normalized);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    return $row ?: null;
}

function findOrCreatePlate(mysqli $conn, string $plate, ?int $clientId = null, ?string $vehicleLabel = null): ?int
{
    $normalized = normalizePlate($plate);
    if ($normalized === '') {
        return null;
    }
    $display = formatPlateDisplay($plate);
    $existing = findPlateByNormalized($conn, $normalized);
    if ($existing) {
        $plateId = (int) $existing['id'];
        if ($clientId !== null && (int) ($existing['client_id'] ?? 0) !== $clientId) {
            $upd = $conn->prepare('UPDATE client_plates SET client_id = ?, vehicle_label = COALESCE(?, vehicle_label) WHERE id = ?');
            $upd->bind_param('isi', $clientId, $vehicleLabel, $plateId);
            $upd->execute();
        }
        return $plateId;
    }
    $stmt = $conn->prepare('
        INSERT INTO client_plates (plate_normalized, plate_display, client_id, vehicle_label)
        VALUES (?, ?, ?, ?)
    ');
    $stmt->bind_param('ssis', $normalized, $display, $clientId, $vehicleLabel);
    if (!$stmt->execute()) {
        return null;
    }
    return (int) $stmt->insert_id;
}

/** @return array<int, array<string, mixed>> */
function getPlatesForClient(mysqli $conn, int $clientId): array
{
    $stmt = $conn->prepare('
        SELECT id, plate_display, plate_normalized, vehicle_label, created_at
        FROM client_plates
        WHERE client_id = ? AND is_active = 1
        ORDER BY plate_display ASC
    ');
    $stmt->bind_param('i', $clientId);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/**
 * Historial unificado: lavados (citas) + interacciones manuales.
 *
 * @return array{
 *   plate: array,
 *   client: array|null,
 *   stats: array,
 *   timeline: array<int, array>
 * }
 */
function buildPlateHistory(mysqli $conn, string $plate): ?array
{
    $plateRow = findPlateByNormalized($conn, $plate);
    if (!$plateRow) {
        return null;
    }

    $plateId = (int) $plateRow['id'];
    $clientId = $plateRow['client_id'] !== null ? (int) $plateRow['client_id'] : null;

    $timeline = [];

    $apptSql = '
        SELECT a.id, a.start_datetime, a.end_datetime, a.status, a.notes, a.custom_amount,
               sv.name AS service_name, sv.price AS service_price,
               st.full_name AS staff_name
        FROM appointments a
        JOIN services sv ON sv.id = a.service_id
        JOIN users st ON st.id = a.staff_id
        WHERE a.status IN (\'pendiente\',\'confirmada\',\'completada\')
    ';
    if ($clientId !== null) {
        $apptSql .= ' AND (a.plate_id = ? OR a.client_id = ?)';
        $apptStmt = $conn->prepare($apptSql . ' ORDER BY a.start_datetime DESC');
        $apptStmt->bind_param('ii', $plateId, $clientId);
    } else {
        $apptSql .= ' AND a.plate_id = ?';
        $apptStmt = $conn->prepare($apptSql . ' ORDER BY a.start_datetime DESC');
        $apptStmt->bind_param('i', $plateId);
    }
    $apptStmt->execute();
    foreach ($apptStmt->get_result()->fetch_all(MYSQLI_ASSOC) as $appt) {
        $amount = appointmentDisplayAmount(
            $appt['custom_amount'] !== null ? (float) $appt['custom_amount'] : null,
            (float) $appt['service_price']
        );
        $timeline[] = [
            'type' => 'servicio',
            'at' => $appt['start_datetime'],
            'title' => 'Lavado / servicio',
            'detail' => appointmentServicesSummary($appt['notes'] ?? null, $appt['service_name']),
            'meta' => ucfirst($appt['status']) . ' · ' . ($appt['staff_name'] ?? ''),
            'amount' => $amount,
            'appointment_id' => (int) $appt['id'],
        ];
    }

    $intStmt = $conn->prepare('
        SELECT id, kind, notes, interaction_at, created_by
        FROM plate_interactions
        WHERE plate_id = ?
        ORDER BY interaction_at DESC
    ');
    $intStmt->bind_param('i', $plateId);
    $intStmt->execute();
    $kindLabels = [
        'acercamiento' => 'Acercamiento (oferta de servicio)',
        'contacto' => 'Contacto',
        'nota' => 'Nota',
        'redes_sociales' => 'Redes sociales',
    ];
    foreach ($intStmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
        $timeline[] = [
            'type' => 'interaccion',
            'at' => $row['interaction_at'],
            'title' => $kindLabels[$row['kind']] ?? 'Interacción',
            'detail' => trim((string) ($row['notes'] ?? '')),
            'meta' => '',
            'interaction_id' => (int) $row['id'],
            'kind' => $row['kind'],
        ];
    }

    if (dbTableExists($conn, 'vehicle_intake_tickets')) {
        $bolStmt = $conn->prepare('
            SELECT id, ticket_number, intake_datetime, agreed_price, payment_method, status, services_json
            FROM vehicle_intake_tickets
            WHERE plate_id = ?
            ORDER BY intake_datetime DESC
        ');
        $bolStmt->bind_param('i', $plateId);
        $bolStmt->execute();
        foreach ($bolStmt->get_result()->fetch_all(MYSQLI_ASSOC) as $bol) {
            $svc = json_decode((string) ($bol['services_json'] ?? '[]'), true) ?: [];
            $svcLabels = [];
            foreach ($svc as $s) {
                if (!empty($s['checked'])) {
                    $svcLabels[] = (string) ($s['label'] ?? '');
                }
            }
            $timeline[] = [
                'type' => 'boleta',
                'at' => $bol['intake_datetime'],
                'title' => 'Boleta ' . $bol['ticket_number'],
                'detail' => implode(', ', array_filter($svcLabels)),
                'meta' => boletaStatusLabel((string) $bol['status']) . ' · ' . strtoupper((string) $bol['payment_method']),
                'amount' => (float) $bol['agreed_price'],
                'ticket_id' => (int) $bol['id'],
                'ticket_number' => $bol['ticket_number'],
                'ticket_status' => $bol['status'],
            ];
        }
    }

    usort($timeline, static function (array $a, array $b): int {
        return strtotime($b['at']) <=> strtotime($a['at']);
    });

    $lastService = null;
    $lastInteraction = null;
    $washCount = 0;
    $approachCount = 0;
    $washDates = [];
    foreach ($timeline as $item) {
        if ($item['type'] === 'servicio') {
            $washCount++;
            $washDates[] = (string) $item['at'];
            if ($lastService === null) {
                $lastService = $item['at'];
            }
        }
        if ($item['type'] === 'interaccion') {
            if (($item['kind'] ?? '') === 'acercamiento') {
                $approachCount++;
            }
            if ($lastInteraction === null) {
                $lastInteraction = $item['at'];
            }
        }
    }

    $client = null;
    if ($clientId !== null) {
        $client = [
            'id' => $clientId,
            'full_name' => $plateRow['client_name'] ?? '',
            'email' => $plateRow['client_email'] ?? '',
            'phone' => $plateRow['client_phone'] ?? '',
        ];
    }

    return [
        'plate' => [
            'id' => $plateId,
            'display' => $plateRow['plate_display'],
            'normalized' => $plateRow['plate_normalized'],
            'vehicle_label' => $plateRow['vehicle_label'] ?? '',
        ],
        'vehicle' => boletaVehicleFromPlate($conn, $plateId, $plateRow['vehicle_label'] ?? ''),
        'client' => $client,
        'stats' => [
            'wash_count' => $washCount,
            'approach_count' => $approachCount,
            'last_service_at' => $lastService,
            'last_interaction_at' => $lastInteraction,
        ],
        'timeline' => $timeline,
        'notes' => plateNotesForPlate($conn, $plateId),
        'loyalty' => loyaltyStatus($conn, $plateId, $washCount, $washDates),
    ];
}

/**
 * @return array{system: string, client: string}
 */
function appointmentNotesParts(?string $notes): array
{
    if ($notes === null || trim($notes) === '') {
        return ['system' => '', 'client' => ''];
    }
    $notes = trim($notes);
    if (str_contains($notes, "\n")) {
        $parts = preg_split("/\r\n|\n|\r/", $notes, 2);
        return [
            'system' => trim($parts[0] ?? ''),
            'client' => trim($parts[1] ?? ''),
        ];
    }
    if (preg_match('/^Servicios:/u', $notes)) {
        return ['system' => $notes, 'client' => ''];
    }
    return ['system' => '', 'client' => $notes];
}

function appointmentServicesSummary(?string $notes, string $fallbackServiceName): string
{
    if ($notes !== null && $notes !== '' && preg_match('/Servicios:\s*(.+?)(?:\s*\|\s*Total:|$)/u', $notes, $m)) {
        return trim($m[1]);
    }
    return $fallbackServiceName;
}

function appointmentDisplayAmount(?float $customAmount, float $servicePrice): float
{
    if ($customAmount !== null && $customAmount > 0) {
        return $customAmount;
    }
    return $servicePrice;
}

function appointmentStatusClass(string $status): string
{
    return match ($status) {
        'confirmada' => 'status-confirmada',
        'completada' => 'status-completada',
        'cancelada' => 'status-cancelada',
        default => 'status-pendiente',
    };
}

function appointmentDurationMinutes(string $startSql, string $endSql): int
{
    $start = strtotime($startSql);
    $end = strtotime($endSql);
    if ($start === false || $end === false || $end <= $start) {
        return 60;
    }
    return max(15, (int) round(($end - $start) / 60));
}

/** True si la cita conserva la misma franja (fecha/hora inicio y fin). */
function appointmentScheduleUnchanged(array $appointment, string $startSql, string $endSql): bool
{
    $origStart = date('Y-m-d H:i', strtotime((string) $appointment['start_datetime']));
    $origEnd = date('Y-m-d H:i', strtotime((string) $appointment['end_datetime']));
    $newStart = date('Y-m-d H:i', strtotime($startSql));
    $newEnd = date('Y-m-d H:i', strtotime($endSql));

    return $origStart === $newStart && $origEnd === $newEnd;
}

function assignStaffInOrder(mysqli $conn, string $startSql, string $endSql, int $excludeAppointmentId = 0): ?int
{
    $staffIds = getActiveStaffIdsOrdered($conn);
    if ($staffIds === []) {
        return null;
    }

    $capacity = bookingParallelCapacity();
    if (bookingSlotUsageCount($conn, $startSql, $endSql, $excludeAppointmentId) >= $capacity) {
        return null;
    }

    $lastStaffId = 0;
    $lastRow = $conn->query('SELECT staff_id FROM appointments ORDER BY id DESC LIMIT 1');
    if ($lastRow && ($row = $lastRow->fetch_assoc())) {
        $lastStaffId = (int) $row['staff_id'];
    }

    $startIndex = 0;
    if ($lastStaffId > 0) {
        $pos = array_search($lastStaffId, $staffIds, true);
        if ($pos !== false) {
            $startIndex = ($pos + 1) % count($staffIds);
        }
    }

    $count = count($staffIds);
    for ($i = 0; $i < $count; $i++) {
        $staffId = $staffIds[($startIndex + $i) % $count];
        if (isStaffFreeForSlot($conn, $staffId, $startSql, $endSql, $excludeAppointmentId)) {
            return $staffId;
        }
    }

    // Un solo tecnico activo: segundo vehiculo a la misma hora de inicio si aun hay cupo.
    if (count($staffIds) === 1
        && countAppointmentsAtStartMinute($conn, $startSql, $excludeAppointmentId) < $capacity
    ) {
        $staffId = $staffIds[0];
        if (!hasStaffBlockConflict($conn, $staffId, $startSql, $endSql)) {
            return $staffId;
        }
    }

    return null;
}

function isLoggedIn(): bool
{
    return isset($_SESSION['user']);
}

function requireLogin(): void
{
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

function hasRole(string $roleName): bool
{
    if (!isset($_SESSION['user']['role_name'])) {
        return false;
    }
    return $_SESSION['user']['role_name'] === $roleName;
}

function isAdmin(): bool
{
    return hasRole('admin');
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function assetUrl(string $path): string
{
    $path = ltrim(str_replace('\\', '/', $path), '/');
    $full = __DIR__ . '/' . $path;
    $stamp = is_file($full) ? (string) filemtime($full) : APP_ASSET_VERSION;
    return appUrl($path) . '?v=' . rawurlencode(APP_ASSET_VERSION . '-' . $stamp);
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

require_once __DIR__ . '/includes/payments_lib.php';
require_once __DIR__ . '/includes/plate_notes_lib.php';
require_once __DIR__ . '/includes/loyalty_lib.php';
