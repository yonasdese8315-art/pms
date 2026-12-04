<?php
header('Content-Type: application/json');
require_once '../../config/db.php';

if (session_status() === PHP_SESSION_NONE) session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed.']);
    exit();
}

$identifier = trim($_POST['username'] ?? ''); // username or email
$password   = $_POST['password'] ?? '';       // do NOT trim — must match exactly what was hashed

if (empty($identifier) || empty($password)) {
    echo json_encode(['status' => 'error', 'message' => 'Username and password are required.']);
    exit();
}

try {
    // Look up in users table (role='patient') by username OR email
    $stmt = $conn->prepare(
        "SELECT u.*, p.name AS patient_name
         FROM users u
         JOIN patients p ON p.id = u.patient_id
         WHERE u.role = 'patient'
           AND u.is_active = 1
           AND (BINARY u.username = ? OR u.email = ?)"
    );
    $stmt->execute([$identifier, $identifier]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($row && password_verify($password, $row['password'])) {
        // Regenerate session ID after login to prevent session fixation
        session_regenerate_id(true);

        $_SESSION['patient_id']   = $row['patient_id'];
        $_SESSION['patient_name'] = $row['patient_name'];
        $_SESSION['patient_user'] = $row['username'];

        // Record last login
        $conn->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")
             ->execute([$row['id']]);

        echo json_encode([
            'status'   => 'success',
            'name'     => $row['patient_name'],
            'username' => $row['username']
        ]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Invalid username or password.']);
    }
} catch (PDOException $e) {
    error_log('Patient login error: ' . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Login failed. Please try again.']);
}
