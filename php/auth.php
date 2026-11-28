<?php
// ============================================================
// PHP BACKEND: XỬ LÝ ĐĂNG NHẬP, ĐĂNG KÝ, ĐĂNG XUẤT (auth.php)
// ============================================================
require_once __DIR__ . '/config.php';
$db = getDB();

$action = isset($_GET['action']) ? $_GET['action'] : '';

// 1. KIỂM TRA TRẠNG THÁI ĐĂNG NHẬP HIỆN TẠI
if ($action === 'me') {
    $u = currentUser();
    if ($u) {
        // Lấy thông tin mới nhất từ CSDL
        $stmt = $db->prepare("SELECT id, email, name, phone, role, active, created_at FROM users WHERE id = ?");
        $stmt->execute([$u['id']]);
        $fresh = $stmt->fetch();
        if ($fresh && $fresh['active']) {
            $_SESSION['user'] = $fresh;
            jsonResponse(['success' => true, 'user' => $fresh]);
        } else {
            unset($_SESSION['user']);
            jsonResponse(['success' => false, 'user' => null]);
        }
    }
    jsonResponse(['success' => false, 'user' => null]);
}

// 2. XỬ LÝ ĐĂNG NHẬP
if ($action === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) $input = $_POST;

    $email = trim($input['email'] ?? '');
    $password = trim($input['password'] ?? '');

    if (empty($email) || empty($password)) {
        jsonResponse(['success' => false, 'error' => 'Vui lòng nhập đầy đủ email và mật khẩu.'], 400);
    }

    $stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        jsonResponse(['success' => false, 'error' => 'Email hoặc mật khẩu không chính xác.'], 401);
    }

    if (!$user['active']) {
        jsonResponse(['success' => false, 'error' => 'Tài khoản của bạn đã bị tạm khóa. Vui lòng liên hệ quản trị viên.'], 403);
    }

    unset($user['password_hash']);
    $_SESSION['user'] = $user;

    // Ghi nhật ký
    try {
        $logStmt = $db->prepare("INSERT INTO audit_logs (id, actor_id, action, target_id, created_at) VALUES (?, ?, 'user.login', ?, NOW())");
        $logStmt->execute(['log-' . uniqid(), $user['id'], $user['id']]);
    } catch (Exception $e) {}

    jsonResponse(['success' => true, 'message' => 'Đăng nhập thành công!', 'user' => $user]);
}

// 3. XỬ LÝ ĐĂNG KÝ
if ($action === 'register' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) $input = $_POST;

    $name = trim($input['name'] ?? '');
    $email = trim($input['email'] ?? '');
    $phone = trim($input['phone'] ?? '');
    $password = trim($input['password'] ?? '');

    if (empty($name) || empty($email) || empty($password)) {
        jsonResponse(['success' => false, 'error' => 'Vui lòng điền đầy đủ họ tên, email và mật khẩu.'], 400);
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        jsonResponse(['success' => false, 'error' => 'Định dạng email không hợp lệ.'], 400);
    }

    if (strlen($password) < 6) {
        jsonResponse(['success' => false, 'error' => 'Mật khẩu phải có tối thiểu 6 ký tự.'], 400);
    }

    // Kiểm tra trùng email
    $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        jsonResponse(['success' => false, 'error' => 'Email này đã được sử dụng. Vui lòng chọn email khác.'], 400);
    }

    $id = 'customer-' . substr(uniqid(), -6);
    $pwHash = password_hash($password, PASSWORD_DEFAULT);

    $ins = $db->prepare("INSERT INTO users (id, email, name, phone, password_hash, role, active, created_at) VALUES (?, ?, ?, ?, ?, 'customer', 1, NOW())");
    $ins->execute([$id, $email, $name, $phone, $pwHash]);

    $newUser = [
        'id' => $id,
        'email' => $email,
        'name' => $name,
        'phone' => $phone,
        'role' => 'customer',
        'active' => 1
    ];
    $_SESSION['user'] = $newUser;

    jsonResponse(['success' => true, 'message' => 'Đăng ký tài khoản thành công!', 'user' => $newUser]);
}

// 4. XỬ LÝ ĐĂNG XUẤT
if ($action === 'logout') {
    unset($_SESSION['user']);
    session_destroy();
    jsonResponse(['success' => true, 'message' => 'Đã đăng xuất an toàn.']);
}

jsonResponse(['success' => false, 'error' => 'Yêu cầu không hợp lệ.'], 400);
