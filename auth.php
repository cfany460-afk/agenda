<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
function require_login() {
    if (empty($_SESSION['usuario_id'])) {
        header('Location: login.php');
        exit;
    }
}
function require_role($roles) {
    require_login();
    if (!in_array($_SESSION['rol'] ?? '', $roles, true)) {
        http_response_code(403);
        echo '<!DOCTYPE html><html lang="es"><meta charset="UTF-8"><title>Acceso denegado</title><body style="font-family:Arial;text-align:center;padding:50px"><h2>Acceso denegado</h2><p>No tienes permiso para entrar a esta interfaz.</p><a href="login.php">Volver al inicio de sesión</a></body></html>';
        exit;
    }
}
?>
