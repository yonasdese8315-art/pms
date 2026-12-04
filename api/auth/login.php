<?php
ob_start();
require_once '../../config/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();
ob_end_clean();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["status" => "error", "message" => "Method not allowed"]);
    exit();
}

$user = trim($_POST['username'] ?? '');
$pass = $_POST['password'] ?? '';

if (empty($user) || empty($pass)) {
    echo json_encode(["status" => "error", "message" => "Please enter username and password."]);
    exit();
}

try {
    $stmt = $conn->prepare("SELECT * FROM users WHERE (BINARY username = ? OR email = ?) AND is_active = 1");
    $stmt->execute([$user, $user]);
    $row = $stmt->fetch();

    if ($row && password_verify($pass, $row['password'])) {
        // Regenerate session ID after login to prevent session fixation
        session_regenerate_id(true);

        $_SESSION['user_id']  = $row['id'];
        $_SESSION['role']     = $row['role'];
        $_SESSION['username'] = $row['username'] ?? 'User';

        // Record last login timestamp
        $conn->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")
             ->execute([$row['id']]);

        $redirects = [
            'admin'          => 'admin.php',
            'doctor'         => 'dashboard.php',
            'receptionist'   => 'dashboard.php',
            'pharmacist'     => 'pharmacy.html',
            'lab_technician' => 'lab_portal.php',
        ];
        $redirect = $redirects[$row['role']] ?? 'dashboard.php';

        echo json_encode([
            "status"   => "success",
            "role"     => $row['role'],
            "username" => $_SESSION['username'],
            "redirect" => $redirect
        ]);
    } else {
        echo json_encode(["status" => "error", "message" => "Invalid username or password."]);
    }
} catch (PDOException $e) {
    error_log('Login error: ' . $e->getMessage());
    echo json_encode(["status" => "error", "message" => "Login failed. Please try again."]);
}
