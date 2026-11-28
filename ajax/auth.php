<?php
require_once __DIR__ . '/../includes/functions.php';

$action = isset($_REQUEST['action']) ? $_REQUEST['action'] : '';

// 1. Đăng xuất
if ($action === 'logout') {
    if (isLoggedIn()) {
        $u = currentUser();
        logAudit($u['id'], 'user.logout', $u['id']);
    }
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
    header('Location: ../index.php');
    exit;
}

// 2. Đăng nhập
if ($action === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = cleanInput(isset($_POST['email']) ? $_POST['email'] : '');
    $password = isset($_POST['password']) ? $_POST['password'] : '';

    if (empty($email) || empty($password)) {
        jsonResponse(['success' => false, 'error' => 'Vui lòng nhập đầy đủ email và mật khẩu.'], 400);
    }

    try {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user) {
            jsonResponse(['success' => false, 'error' => 'Email hoặc mật khẩu không chính xác.'], 401);
        }

        if (!$user['active']) {
            jsonResponse(['success' => false, 'error' => 'Tài khoản của bạn đã bị khóa. Vui lòng liên hệ quản trị viên.'], 403);
        }

        if (!password_verify($password, $user['password_hash'])) {
            jsonResponse(['success' => false, 'error' => 'Email hoặc mật khẩu không chính xác.'], 401);
        }

        // Lưu thông tin đăng nhập vào Session
        unset($user['password_hash']);
        $_SESSION['user'] = $user;
        logAudit($user['id'], 'user.login', $user['id']);

        jsonResponse([
            'success' => true,
            'message' => 'Đăng nhập thành công! Chào mừng ' . $user['name'],
            'user' => $user
        ]);
    } catch (Exception $e) {
        jsonResponse(['success' => false, 'error' => 'Lỗi hệ thống: ' . $e->getMessage()], 500);
    }
}

// 3. Đăng ký tài khoản khách hàng mới
if ($action === 'register' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = cleanInput(isset($_POST['name']) ? $_POST['name'] : '');
    $phone = cleanInput(isset($_POST['phone']) ? $_POST['phone'] : '');
    $email = cleanInput(isset($_POST['email']) ? $_POST['email'] : '');
    $password = isset($_POST['password']) ? $_POST['password'] : '';

    if (empty($name) || empty($email) || empty($password)) {
        jsonResponse(['success' => false, 'error' => 'Vui lòng điền đầy đủ họ tên, email và mật khẩu.'], 400);
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        jsonResponse(['success' => false, 'error' => 'Định dạng email không hợp lệ.'], 400);
    }

    if (strlen($password) < 6) {
        jsonResponse(['success' => false, 'error' => 'Mật khẩu phải có tối thiểu 6 ký tự.'], 400);
    }

    try {
        $db = getDB();
        // Kiểm tra trùng email
        $chk = $db->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
        $chk->execute([$email]);
        if ($chk->fetch()) {
            jsonResponse(['success' => false, 'error' => 'Email này đã được sử dụng. Vui lòng đăng nhập hoặc dùng email khác.'], 409);
        }

        $userId = generateId('usr');
        $hash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $db->prepare("INSERT INTO users (id, email, name, phone, password_hash, role, active, created_at) VALUES (?, ?, ?, ?, ?, 'customer', 1, NOW())");
        $stmt->execute([$userId, $email, $name, $phone, $hash]);

        $newUser = [
            'id' => $userId,
            'email' => $email,
            'name' => $name,
            'phone' => $phone,
            'role' => 'customer',
            'active' => 1
        ];

        $_SESSION['user'] = $newUser;
        logAudit($userId, 'user.register', $userId);

        jsonResponse([
            'success' => true,
            'message' => 'Đăng ký tài khoản thành công!',
            'user' => $newUser
        ], 201);
    } catch (Exception $e) {
        jsonResponse(['success' => false, 'error' => 'Lỗi khi tạo tài khoản: ' . $e->getMessage()], 500);
    }
}

jsonResponse(['success' => false, 'error' => 'Yêu cầu không hợp lệ.'], 400);
