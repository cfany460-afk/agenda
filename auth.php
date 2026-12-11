
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'db.php';

function cerrar_sesion_por_acceso() {
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();

        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();

    header('Location: login.php?acceso=desactivado');
    exit;
}

function require_login() {
    global $conn;

    if (empty($_SESSION['usuario_id'])) {
        header('Location: login.php');
        exit;
    }

    // Comprobar que la cuenta todavía existe y está activa.
    $stmt = $conn->prepare(
        'SELECT activo, rol
         FROM usuarios
         WHERE id = ?
         LIMIT 1'
    );

    $stmt->bind_param('i', $_SESSION['usuario_id']);
    $stmt->execute();

    $usuario = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$usuario) {
        cerrar_sesion_por_acceso();
    }

    if ($usuario['rol'] === 'empleado' && (int)$usuario['activo'] !== 1) {
        cerrar_sesion_por_acceso();
    }

    // Actualizar el rol de la sesión con el valor de la base de datos.
    $_SESSION['rol'] = $usuario['rol'];
}

function require_role($roles) {
    require_login();

    if (!in_array($_SESSION['rol'] ?? '', $roles, true)) {
        http_response_code(403);

        echo '<!DOCTYPE html>
        <html lang="es">
        <meta charset="UTF-8">
        <title>Acceso denegado</title>
        <body style="font-family:Arial;text-align:center;padding:50px">
        <h2>Acceso denegado</h2>
        <p>No tienes permiso para entrar a esta interfaz.</p>
        <a href="login.php">Volver al inicio de sesión</a>
        </body>
        </html>';

        exit;
    }
}
?>
