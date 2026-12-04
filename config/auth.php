<?php
require_once __DIR__ . '/app.php';
require_once __DIR__ . '/roles.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    // If the caller expects JSON (API request), return 401 JSON instead of redirecting
    $isApiRequest = (
        isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false
    ) || (
        // Detect API path — any file under /api/ directory
        isset($_SERVER['SCRIPT_FILENAME']) && strpos(str_replace('\\', '/', $_SERVER['SCRIPT_FILENAME']), '/api/') !== false
    );

    if ($isApiRequest) {
        header('Content-Type: application/json');
        http_response_code(401);
        echo json_encode(['status' => 'error', 'message' => 'Not authenticated.']);
        exit();
    }

    header("Location: " . BASE_URL . "/login.php");
    exit();
}

/**
 * Redirect if the current user's role is not in $allowed_roles.
 */
function checkRole($allowed_roles) {
    if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], $allowed_roles)) {
        header("Location: " . BASE_URL . "/dashboard.php?error=unauthorized");
        exit();
    }
}

/**
 * Enforce a specific permission string (e.g. 'emergency.add').
 * Returns 403 JSON if the current user's role does not have the permission.
 */
function enforcePermission($permission) {
    $role = $_SESSION['role'] ?? '';
    $roles = defined('ROLES') ? ROLES : [];

    if (!$role || !isset($roles[$role])) {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'Access denied: not authenticated.']);
        exit();
    }

    $permissions = $roles[$role]['permissions'] ?? [];
    if (!in_array($permission, $permissions)) {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => "Access denied: missing permission '{$permission}'."]);
        exit();
    }
}

/**
 * Write an entry to the audit_log table.
 * Call after any significant action (create, update, dispense, pay, etc.)
 */
function auditLog($conn, $action, $target = null) {
    try {
        $stmt = $conn->prepare(
            "INSERT INTO audit_log (user_id, username, role, action, target, ip_address)
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $_SESSION['user_id']  ?? null,
            $_SESSION['username'] ?? 'unknown',
            $_SESSION['role']     ?? 'unknown',
            $action,
            $target,
            $_SERVER['REMOTE_ADDR'] ?? null
        ]);
    } catch (Exception $e) {
        // Audit failure must never break the main request
    }
}
