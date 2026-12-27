<?php
declare(strict_types=1);

session_start();
header('Content-Type: application/json; charset=utf-8');

const DB_HOST = '127.0.0.1';
const DB_NAME = 'set_ems';
const DB_USER = 'root';
const DB_PASS = '';

const EQUIPMENT_STATUS_TO_DB = [
    'ready' => 'Sẵn sàng',
    'borrowed' => 'Đang mượn',
    'broken' => 'Báo hỏng',
];

const EQUIPMENT_STATUS_FROM_DB = [
    'Sẵn sàng' => 'ready',
    'Đang mượn' => 'borrowed',
    'Báo hỏng' => 'broken',
];

const BORROW_STATUS_FROM_DB = [
    'Đang mượn' => 'borrowing',
    'Đã hoàn trả' => 'returned',
];

const MAINT_STATUS_FROM_DB = [
    'Đang báo hỏng' => 'processing',
    'Đã khắc phục' => 'completed',
];

/**
 * Send a JSON response and terminate execution.
 */
function jsonResponse(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Create a PDO connection to the MySQL set_ems database.
 */
function getPdo(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_NAME);
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    return $pdo;
}

/**
 * Parse JSON request body.
 */
function getJsonInput(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        jsonResponse(['ok' => false, 'message' => 'Dữ liệu JSON không hợp lệ.'], 400);
    }
    return $decoded;
}

/**
 * Ensure the user has an active authenticated session.
 */
function requireAuth(): array
{
    if (empty($_SESSION['set_ems_user']) || !is_array($_SESSION['set_ems_user'])) {
        jsonResponse(['ok' => false, 'message' => 'Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.'], 401);
    }
    return $_SESSION['set_ems_user'];
}

/**
 * Generate a unique record ID such as PM-1002 or BH-2003.
 */
function generateUniqueTicketId(PDO $pdo, string $table, string $prefix): string
{
    $allowedTables = ['phieu_muon_tra', 'phieu_bao_hong'];
    if (!in_array($table, $allowedTables, true)) {
        throw new InvalidArgumentException('Bảng không hợp lệ.');
    }

    $stmt = $pdo->prepare("SELECT 1 FROM {$table} WHERE ma_phieu = ? LIMIT 1");
    for ($i = 0; $i < 30; $i++) {
        $candidate = $prefix . random_int(1000, 9999);
        $stmt->execute([$candidate]);
        if (!$stmt->fetchColumn()) {
            return $candidate;
        }
    }

    return $prefix . substr((string) time(), -6);
}

/**
 * Generate next sequential equipment ID like EQ9, EQ10...
 */
function generateEquipmentId(PDO $pdo): string
{
    $stmt = $pdo->query("SELECT id FROM thiet_bi WHERE id LIKE 'EQ%'");
    $maxNum = 0;
    while ($row = $stmt->fetch()) {
        $num = (int) substr((string) $row['id'], 2);
        if ($num > $maxNum) {
            $maxNum = $num;
        }
    }

    $check = $pdo->prepare('SELECT 1 FROM thiet_bi WHERE id = ? LIMIT 1');
    $next = $maxNum + 1;
    while (true) {
        $candidate = 'EQ' . $next;
        $check->execute([$candidate]);
        if (!$check->fetchColumn()) {
            return $candidate;
        }
        $next++;
    }
}

/**
 * Load all data needed by the frontend dashboard and tables.
 */
function getBootstrapData(PDO $pdo): array
{
    $departments = $pdo->query('SELECT ten_khoa FROM khoa_bo_mon ORDER BY ten_khoa ASC')->fetchAll(PDO::FETCH_COLUMN);

    $labs = $pdo->query(
        'SELECT ma_phong AS id, ten_phong AS name, ten_khoa AS dept, nguoi_phu_trach AS manager, vi_tri AS room
         FROM phong_xuong
         ORDER BY ma_phong ASC'
    )->fetchAll();

    $equipmentRows = $pdo->query(
        'SELECT tb.id, tb.ma_thiet_bi AS code, tb.ten_thiet_bi AS name, tb.so_serial AS serial,
                px.ten_khoa AS dept, px.ten_phong AS lab, tb.ma_phong AS labId,
                tb.trang_thai AS dbStatus, COALESCE(tb.thong_so_ghi_chu, "") AS specs
         FROM thiet_bi tb
         JOIN phong_xuong px ON tb.ma_phong = px.ma_phong
         ORDER BY tb.ngay_tao DESC, tb.id ASC'
    )->fetchAll();

    $equipment = array_map(static function (array $row): array {
        $row['status'] = EQUIPMENT_STATUS_FROM_DB[$row['dbStatus']] ?? 'ready';
        unset($row['dbStatus']);
        return $row;
    }, $equipmentRows);

    $borrowRows = $pdo->query(
        'SELECT pm.ma_phieu AS id, pm.id_thiet_bi AS eqId, tb.ma_thiet_bi AS eqCode, tb.ten_thiet_bi AS eqName,
                pm.ten_nguoi_muon AS borrowerName, pm.ma_nguoi_muon AS borrowerCode,
                pm.vai_tro AS role, pm.muc_dich AS purpose,
                pm.ngay_muon AS borrowDate, pm.han_tra AS dueDate, pm.trang_thai AS dbStatus
         FROM phieu_muon_tra pm
         JOIN thiet_bi tb ON pm.id_thiet_bi = tb.id
         ORDER BY pm.ngay_tao DESC, pm.ma_phieu DESC'
    )->fetchAll();

    $borrows = array_map(static function (array $row): array {
        $row['status'] = BORROW_STATUS_FROM_DB[$row['dbStatus']] ?? 'borrowing';
        unset($row['dbStatus']);
        return $row;
    }, $borrowRows);

    $maintRows = $pdo->query(
        'SELECT bh.ma_phieu AS id, bh.id_thiet_bi AS eqId, tb.ma_thiet_bi AS eqCode, tb.ten_thiet_bi AS eqName,
                bh.loai_su_co AS type, bh.mo_ta_loi AS issue, bh.ngay_bao_hong AS date, bh.trang_thai AS dbStatus
         FROM phieu_bao_hong bh
         JOIN thiet_bi tb ON bh.id_thiet_bi = tb.id
         ORDER BY bh.ngay_tao DESC, bh.ma_phieu DESC'
    )->fetchAll();

    $maintenances = array_map(static function (array $row): array {
        $row['status'] = MAINT_STATUS_FROM_DB[$row['dbStatus']] ?? 'processing';
        unset($row['dbStatus']);
        return $row;
    }, $maintRows);

    return [
        'departments' => $departments,
        'labs' => $labs,
        'equipment' => $equipment,
        'borrows' => $borrows,
        'maintenances' => $maintenances,
    ];
}

/**
 * Resolve ma_phong from either labId or lab name.
 */
function resolveLabId(PDO $pdo, array $input): string
{
    $labId = trim((string) ($input['labId'] ?? ''));
    if ($labId !== '') {
        $stmt = $pdo->prepare('SELECT ma_phong FROM phong_xuong WHERE ma_phong = ? LIMIT 1');
        $stmt->execute([$labId]);
        $found = $stmt->fetchColumn();
        if ($found) {
            return (string) $found;
        }
    }

    $labName = trim((string) ($input['lab'] ?? ''));
    if ($labName !== '') {
        $stmt = $pdo->prepare('SELECT ma_phong FROM phong_xuong WHERE ten_phong = ? LIMIT 1');
        $stmt->execute([$labName]);
        $found = $stmt->fetchColumn();
        if ($found) {
            return (string) $found;
        }
    }

    jsonResponse(['ok' => false, 'message' => 'Phòng học / Xưởng không hợp lệ.'], 400);
}

try {
    $pdo = getPdo();
    $action = (string) ($_GET['action'] ?? '');

    if ($action === 'auth_check') {
        if (!empty($_SESSION['set_ems_user'])) {
            jsonResponse([
                'ok' => true,
                'loggedIn' => true,
                'user' => $_SESSION['set_ems_user'],
            ]);
        }
        jsonResponse(['ok' => true, 'loggedIn' => false]);
    }

    if ($action === 'login') {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            jsonResponse(['ok' => false, 'message' => 'Phương thức không hợp lệ.'], 405);
        }

        $input = getJsonInput();
        $username = strtolower(trim((string) ($input['username'] ?? '')));
        $password = trim((string) ($input['password'] ?? ''));

        if ($username === '' || $password === '') {
            jsonResponse(['ok' => false, 'message' => 'Vui lòng nhập đầy đủ tài khoản và mật khẩu.'], 400);
        }

        $stmt = $pdo->prepare(
            'SELECT id, ten_dang_nhap, mat_khau_hash, ho_ten, quyen
             FROM tai_khoan
             WHERE LOWER(ten_dang_nhap) = ?
             LIMIT 1'
        );
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        $validPassword = false;
        if ($user) {
            $storedHash = (string) $user['mat_khau_hash'];
            $sha256 = hash('sha256', $password);
            $validPassword = hash_equals(strtolower($storedHash), $sha256) || password_verify($password, $storedHash);
        }

        if (!$user || !$validPassword) {
            jsonResponse(['ok' => false, 'message' => 'Tên đăng nhập hoặc mật khẩu không chính xác!'], 401);
        }

        session_regenerate_id(true);
        $_SESSION['set_ems_user'] = [
            'id' => (int) $user['id'],
            'username' => $user['ten_dang_nhap'],
            'fullName' => $user['ho_ten'],
            'role' => $user['quyen'],
        ];

        jsonResponse([
            'ok' => true,
            'message' => 'Đăng nhập hệ thống thành công!',
            'user' => $_SESSION['set_ems_user'],
            'data' => getBootstrapData($pdo),
        ]);
    }

    if ($action === 'logout') {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        jsonResponse(['ok' => true, 'message' => 'Đã đăng xuất khỏi hệ thống!']);
    }

    requireAuth();

    if ($action === 'bootstrap') {
        jsonResponse(['ok' => true, 'data' => getBootstrapData($pdo)]);
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(['ok' => false, 'message' => 'Phương thức không hợp lệ.'], 405);
    }

    $input = getJsonInput();

    if ($action === 'save_equipment') {
        $editId = trim((string) ($input['id'] ?? ''));
        $code = trim((string) ($input['code'] ?? ''));
        $serial = trim((string) ($input['serial'] ?? ''));
        $name = trim((string) ($input['name'] ?? ''));
        $statusKey = trim((string) ($input['status'] ?? 'ready'));
        $specs = trim((string) ($input['specs'] ?? ''));
        $labId = resolveLabId($pdo, $input);

        if ($code === '' || $serial === '' || $name === '') {
            jsonResponse(['ok' => false, 'message' => 'Vui lòng nhập đầy đủ Mã TB, Serial và Tên thiết bị.'], 400);
        }
        if (!isset(EQUIPMENT_STATUS_TO_DB[$statusKey])) {
            jsonResponse(['ok' => false, 'message' => 'Trạng thái thiết bị không hợp lệ.'], 400);
        }
        $dbStatus = EQUIPMENT_STATUS_TO_DB[$statusKey];

        $dupCode = $pdo->prepare('SELECT id FROM thiet_bi WHERE LOWER(ma_thiet_bi) = LOWER(?) AND id <> ? LIMIT 1');
        $dupCode->execute([$code, $editId]);
        if ($dupCode->fetchColumn()) {
            jsonResponse(['ok' => false, 'message' => "Mã thiết bị \"{$code}\" đã tồn tại! Vui lòng nhập mã khác."], 409);
        }

        $dupSerial = $pdo->prepare('SELECT id FROM thiet_bi WHERE LOWER(so_serial) = LOWER(?) AND id <> ? LIMIT 1');
        $dupSerial->execute([$serial, $editId]);
        if ($dupSerial->fetchColumn()) {
            jsonResponse(['ok' => false, 'message' => "Số Serial \"{$serial}\" đã tồn tại! Vui lòng nhập số khác."], 409);
        }

        $pdo->beginTransaction();
        if ($editId !== '') {
            $upd = $pdo->prepare(
                'UPDATE thiet_bi
                 SET ma_thiet_bi = ?, ten_thiet_bi = ?, so_serial = ?, ma_phong = ?, trang_thai = ?, thong_so_ghi_chu = ?
                 WHERE id = ?'
            );
            $upd->execute([$code, $name, $serial, $labId, $dbStatus, $specs, $editId]);

            if ($statusKey !== 'borrowed') {
                $ret = $pdo->prepare("UPDATE phieu_muon_tra SET trang_thai = 'Đã hoàn trả' WHERE id_thiet_bi = ? AND trang_thai = 'Đang mượn'");
                $ret->execute([$editId]);
            }
            $message = 'Đã cập nhật thông tin thiết bị!';
        } else {
            $newId = generateEquipmentId($pdo);
            $ins = $pdo->prepare(
                'INSERT INTO thiet_bi (id, ma_thiet_bi, ten_thiet_bi, so_serial, ma_phong, trang_thai, thong_so_ghi_chu)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $ins->execute([$newId, $code, $name, $serial, $labId, $dbStatus, $specs]);
            $message = 'Đã thêm thiết bị mới vào MySQL!';
        }
        $pdo->commit();

        jsonResponse(['ok' => true, 'message' => $message, 'data' => getBootstrapData($pdo)]);
    }

    if ($action === 'delete_equipment') {
        $id = trim((string) ($input['id'] ?? ''));
        $stmt = $pdo->prepare('SELECT id, ma_thiet_bi, ten_thiet_bi, trang_thai FROM thiet_bi WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $eq = $stmt->fetch();

        if (!$eq) {
            jsonResponse(['ok' => false, 'message' => 'Không tìm thấy thiết bị cần xóa.'], 404);
        }
        if ($eq['trang_thai'] === 'Đang mượn') {
            jsonResponse([
                'ok' => false,
                'message' => "Thiết bị \"{$eq['ten_thiet_bi']}\" ({$eq['ma_thiet_bi']}) đang được cho mượn. Vui lòng nhận trả trước khi xóa!",
            ], 400);
        }

        $pdo->prepare('DELETE FROM thiet_bi WHERE id = ?')->execute([$id]);

        jsonResponse(['ok' => true, 'message' => 'Đã xóa thiết bị khỏi cơ sở dữ liệu.', 'data' => getBootstrapData($pdo)]);
    }

    if ($action === 'save_borrow') {
        $eqId = trim((string) ($input['eqId'] ?? ''));
        $borrowerName = trim((string) ($input['borrowerName'] ?? ''));
        $borrowerCode = trim((string) ($input['borrowerCode'] ?? ''));
        $role = trim((string) ($input['role'] ?? 'Sinh viên'));
        $purpose = trim((string) ($input['purpose'] ?? ''));
        $dueDate = trim((string) ($input['dueDate'] ?? ''));

        if ($eqId === '' || $borrowerName === '' || $borrowerCode === '' || $purpose === '' || $dueDate === '') {
            jsonResponse(['ok' => false, 'message' => 'Vui lòng điền đầy đủ thông tin phiếu mượn.'], 400);
        }
        if (!in_array($role, ['Sinh viên', 'Giảng viên'], true)) {
            jsonResponse(['ok' => false, 'message' => 'Vai trò người mượn không hợp lệ.'], 400);
        }

        $pdo->beginTransaction();
        $stmt = $pdo->prepare('SELECT id, trang_thai FROM thiet_bi WHERE id = ? FOR UPDATE');
        $stmt->execute([$eqId]);
        $eq = $stmt->fetch();

        if (!$eq || $eq['trang_thai'] !== 'Sẵn sàng') {
            $pdo->rollBack();
            jsonResponse(['ok' => false, 'message' => 'Thiết bị này hiện không sẵn sàng để cho mượn!'], 400);
        }

        $borrowId = generateUniqueTicketId($pdo, 'phieu_muon_tra', 'PM-');
        $ins = $pdo->prepare(
            "INSERT INTO phieu_muon_tra (ma_phieu, id_thiet_bi, ten_nguoi_muon, ma_nguoi_muon, vai_tro, muc_dich, ngay_muon, han_tra, trang_thai)
             VALUES (?, ?, ?, ?, ?, ?, CURDATE(), ?, 'Đang mượn')"
        );
        $ins->execute([$borrowId, $eqId, $borrowerName, $borrowerCode, $role, $purpose, $dueDate]);

        $pdo->prepare("UPDATE thiet_bi SET trang_thai = 'Đang mượn' WHERE id = ?")->execute([$eqId]);
        $pdo->commit();

        jsonResponse(['ok' => true, 'message' => 'Đã lập phiếu mượn thiết bị thành công!', 'data' => getBootstrapData($pdo)]);
    }

    if ($action === 'return_borrow') {
        $borrowId = trim((string) ($input['id'] ?? ''));

        $pdo->beginTransaction();
        $stmt = $pdo->prepare(
            'SELECT pm.ma_phieu, pm.id_thiet_bi, pm.trang_thai, tb.ten_thiet_bi AS eqName
             FROM phieu_muon_tra pm
             JOIN thiet_bi tb ON pm.id_thiet_bi = tb.id
             WHERE pm.ma_phieu = ? FOR UPDATE'
        );
        $stmt->execute([$borrowId]);
        $record = $stmt->fetch();

        if (!$record) {
            $pdo->rollBack();
            jsonResponse(['ok' => false, 'message' => 'Không tìm thấy phiếu mượn.'], 404);
        }
        if ($record['trang_thai'] === 'Đã hoàn trả') {
            $pdo->rollBack();
            jsonResponse(['ok' => true, 'message' => 'Phiếu mượn đã được hoàn trả trước đó.', 'data' => getBootstrapData($pdo)]);
        }

        $pdo->prepare("UPDATE phieu_muon_tra SET trang_thai = 'Đã hoàn trả' WHERE ma_phieu = ?")->execute([$borrowId]);
        $pdo->prepare("UPDATE thiet_bi SET trang_thai = 'Sẵn sàng' WHERE id = ? AND trang_thai <> 'Báo hỏng'")->execute([$record['id_thiet_bi']]);
        $pdo->commit();

        jsonResponse([
            'ok' => true,
            'message' => "Đã nhận trả thiết bị {$record['eqName']}!",
            'data' => getBootstrapData($pdo),
        ]);
    }

    if ($action === 'save_maintenance') {
        $eqId = trim((string) ($input['eqId'] ?? ''));
        $type = trim((string) ($input['type'] ?? ''));
        $issue = trim((string) ($input['issue'] ?? ''));

        $validTypes = [
            'Hỏng phần cứng / Liệt nút',
            'Hết pin / Chảy pin',
            'Mất tín hiệu / Rè âm thanh',
        ];
        if ($eqId === '' || $issue === '' || !in_array($type, $validTypes, true)) {
            jsonResponse(['ok' => false, 'message' => 'Thông tin phiếu báo hỏng không hợp lệ.'], 400);
        }

        $pdo->beginTransaction();
        $stmt = $pdo->prepare('SELECT id, trang_thai FROM thiet_bi WHERE id = ? FOR UPDATE');
        $stmt->execute([$eqId]);
        $eq = $stmt->fetch();

        if (!$eq) {
            $pdo->rollBack();
            jsonResponse(['ok' => false, 'message' => 'Không tìm thấy thiết bị.'], 404);
        }

        $maintId = generateUniqueTicketId($pdo, 'phieu_bao_hong', 'BH-');
        $ins = $pdo->prepare(
            "INSERT INTO phieu_bao_hong (ma_phieu, id_thiet_bi, loai_su_co, mo_ta_loi, ngay_bao_hong, trang_thai)
             VALUES (?, ?, ?, ?, CURDATE(), 'Đang báo hỏng')"
        );
        $ins->execute([$maintId, $eqId, $type, $issue]);

        if ($eq['trang_thai'] === 'Đang mượn') {
            $pdo->prepare("UPDATE phieu_muon_tra SET trang_thai = 'Đã hoàn trả' WHERE id_thiet_bi = ? AND trang_thai = 'Đang mượn'")->execute([$eqId]);
        }
        $pdo->prepare("UPDATE thiet_bi SET trang_thai = 'Báo hỏng' WHERE id = ?")->execute([$eqId]);
        $pdo->commit();

        jsonResponse(['ok' => true, 'message' => 'Đã ghi nhận báo hỏng thiết bị!', 'data' => getBootstrapData($pdo)]);
    }

    if ($action === 'complete_maintenance') {
        $maintId = trim((string) ($input['id'] ?? ''));

        $pdo->beginTransaction();
        $stmt = $pdo->prepare(
            'SELECT bh.ma_phieu, bh.id_thiet_bi, bh.trang_thai, tb.ten_thiet_bi AS eqName
             FROM phieu_bao_hong bh
             JOIN thiet_bi tb ON bh.id_thiet_bi = tb.id
             WHERE bh.ma_phieu = ? FOR UPDATE'
        );
        $stmt->execute([$maintId]);
        $record = $stmt->fetch();

        if (!$record) {
            $pdo->rollBack();
            jsonResponse(['ok' => false, 'message' => 'Không tìm thấy phiếu báo hỏng.'], 404);
        }

        $pdo->prepare("UPDATE phieu_bao_hong SET trang_thai = 'Đã khắc phục' WHERE ma_phieu = ?")->execute([$maintId]);
        $pdo->prepare("UPDATE thiet_bi SET trang_thai = 'Sẵn sàng' WHERE id = ?")->execute([$record['id_thiet_bi']]);
        $pdo->commit();

        jsonResponse([
            'ok' => true,
            'message' => "Đã khắc phục sự cố, thiết bị {$record['eqName']} sẵn sàng hoạt động!",
            'data' => getBootstrapData($pdo),
        ]);
    }

    if ($action === 'reset_sample') {
        $pdo->beginTransaction();
        $pdo->exec('DELETE FROM phieu_bao_hong');
        $pdo->exec('DELETE FROM phieu_muon_tra');
        $pdo->exec('DELETE FROM thiet_bi');
        $pdo->exec('DELETE FROM phong_xuong');
        $pdo->exec('DELETE FROM khoa_bo_mon');

        $pdo->exec(
            "INSERT INTO khoa_bo_mon (ten_khoa) VALUES
            ('Khoa Công nghệ Thông tin'),
            ('Khoa Điện - Điện tử'),
            ('Khoa Xây Dựng'),
            ('Khoa Cơ khí - Động Lực'),
            ('Khoa Môi Trường')"
        );

        $pdo->exec(
            "INSERT INTO phong_xuong (ma_phong, ten_phong, ten_khoa, nguoi_phu_trach, vi_tri) VALUES
            ('LAB-IT', 'Phòng Dạy học CNTT', 'Khoa Công nghệ Thông tin', 'TS. Đặng Thu Thảo', 'Khu A1 - P.201'),
            ('LAB-EE', 'Phòng Thực hành Điện - Điện tử', 'Khoa Điện - Điện tử', 'ThS. Lê Quốc Bảo', 'Khu B1 - P.102'),
            ('LAB-ME', 'Phòng Cơ khí - Động Lực', 'Khoa Cơ khí - Động Lực', 'TS. Trần Minh Hoàng', 'Khu C1 - P.101'),
            ('LAB-CE', 'Phòng Thực hành Xây Dựng', 'Khoa Xây Dựng', 'ThS. Phạm Gia Hưng', 'Khu D1 - P.202'),
            ('LAB-EN', 'Phòng Thí nghiệm Môi Trường', 'Khoa Môi Trường', 'TS. Võ Hoàng Yến', 'Khu E1 - P.105')"
        );

        $pdo->exec(
            "INSERT INTO thiet_bi (id, ma_thiet_bi, ten_thiet_bi, so_serial, ma_phong, trang_thai, thong_so_ghi_chu) VALUES
            ('EQ1', 'SET-RML-001', 'Remote Máy lạnh Daikin Inverter', 'SN-RML-1001', 'LAB-IT', 'Sẵn sàng', 'Điều khiển hồng ngoại, màn hình LCD, kèm 2 pin AAA'),
            ('EQ2', 'SET-RTV-002', 'Remote Smart TV Sony 65 inch', 'SN-RTV-2002', 'LAB-EE', 'Sẵn sàng', 'Hỗ trợ tìm kiếm giọng nói, kết nối Bluetooth'),
            ('EQ3', 'SET-RMC-003', 'Remote Máy chiếu Epson EB-X06', 'SN-RMC-3003', 'LAB-ME', 'Đang mượn', 'Khoảng cách thu phát 10m, tích hợp nút dừng hình Freeze'),
            ('EQ4', 'SET-MIC-004', 'Bộ Mic không dây & Loa trợ giảng JBL', 'SN-MIC-4004', 'LAB-CE', 'Sẵn sàng', 'Kèm 2 tay Mic không dây UHF, loa công suất 150W'),
            ('EQ5', 'SET-MIC-005', 'Mic Loa phóng thanh cầm tay Takstar', 'SN-MIC-5005', 'LAB-EN', 'Báo hỏng', 'Pin sạc Lithium dung lượng cao, kèm dây đeo'),
            ('EQ6', 'SET-RML-006', 'Remote Máy lạnh Panasonic 2HP', 'SN-RML-6006', 'LAB-IT', 'Báo hỏng', 'Điều khiển máy lạnh âm trần phòng máy'),
            ('EQ7', 'SET-RMC-007', 'Remote Máy chiếu Panasonic PT-LB305', 'SN-RMC-7007', 'LAB-EE', 'Sẵn sàng', 'Kèm bút trình chiếu laser, 2 pin AAA'),
            ('EQ8', 'SET-RTV-008', 'Remote TV Samsung QLED 75 inch', 'SN-RTV-8008', 'LAB-CE', 'Sẵn sàng', 'Sạc năng lượng mặt trời (SolarCell Remote)')"
        );

        $pdo->exec(
            "INSERT INTO phieu_muon_tra (ma_phieu, id_thiet_bi, ten_nguoi_muon, ma_nguoi_muon, vai_tro, muc_dich, ngay_muon, han_tra, trang_thai) VALUES
            ('PM-1001', 'EQ3', 'Lê Minh Tuấn', '110124088', 'Sinh viên', 'Báo cáo tiểu luận tại Phòng Cơ khí C1-101', '2026-11-02', '2026-11-05', 'Đang mượn')"
        );

        $pdo->exec(
            "INSERT INTO phieu_bao_hong (ma_phieu, id_thiet_bi, loai_su_co, mo_ta_loi, ngay_bao_hong, trang_thai) VALUES
            ('BH-2001', 'EQ5', 'Mất tín hiệu / Rè âm thanh', 'Mic bật lên nguồn nhưng không thu được tiếng, loa bị rè khi tăng âm lượng.', '2026-11-01', 'Đang báo hỏng'),
            ('BH-2002', 'EQ6', 'Hỏng phần cứng / Liệt nút', 'Liệt nút bật/tắt nguồn và màn hình LCD bị mờ không hiện nhiệt độ.', '2026-11-03', 'Đang báo hỏng')"
        );

        $pdo->commit();
        jsonResponse(['ok' => true, 'message' => 'Đã khôi phục dữ liệu mẫu trên MySQL thành công!', 'data' => getBootstrapData($pdo)]);
    }

    jsonResponse(['ok' => false, 'message' => 'Hành động API không hợp lệ.'], 404);
} catch (PDOException $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    jsonResponse(['ok' => false, 'message' => 'Lỗi cơ sở dữ liệu MySQL: ' . $e->getMessage()], 500);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    jsonResponse(['ok' => false, 'message' => 'Lỗi hệ thống: ' . $e->getMessage()], 500);
}
