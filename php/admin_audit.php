<?php
// ============================================================
// PHP BACKEND: NHẬT KÝ HOẠT ĐỘNG HỆ THỐNG (admin_audit.php)
// Theo dõi các thao tác quản trị, đổi giá, phân quyền, thanh toán
// ============================================================

require_once __DIR__ . '/config.php';
$db = getDB();

$user = currentUser();
if (!$user || !in_array($user['role'], ['admin', 'owner'])) {
    jsonResponse(['success' => false, 'error' => 'Bạn không có quyền truy cập nhật ký hoạt động.'], 403);
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $sql = "
        SELECT 
            a.id,
            a.actor_id,
            a.action,
            a.target_id,
            a.created_at,
            u.name AS actor_name,
            u.role AS actor_role
        FROM audit_logs a
        LEFT JOIN users u ON u.id = a.actor_id
        ORDER BY a.created_at DESC
        LIMIT 200
    ";

    $rows = $db->query($sql)->fetchAll();

    jsonResponse([
        'success' => true,
        'logs' => $rows
    ]);
}

jsonResponse(['success' => false, 'error' => 'Phương thức không được hỗ trợ.'], 405);
