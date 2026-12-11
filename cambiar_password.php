<?php
require_once 'auth.php';
require_login();
require_once 'db.php';

$esAdmin = (($_SESSION['rol'] ?? '') === 'administrador');

/* Token de seguridad */
if (empty($_SESSION['token_password'])) {
    $_SESSION['token_password'] = bin2hex(random_bytes(32));
}

$mensaje = '';
$tipo_mensaje = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['token'] ?? '';

    if (!hash_equals($_SESSION['token_password'], $token)) {

        $mensaje = 'La solicitud no es válida. Actualiza la página e intenta nuevamente.';
        $tipo_mensaje = 'error';

    } else {

        $actual = $_POST['actual'] ?? '';
        $nueva = $_POST['nueva'] ?? '';
        $confirmar = $_POST['confirmar'] ?? '';

        $consulta = $conn->prepare(
            'SELECT password FROM usuarios WHERE id = ? LIMIT 1'
        );
        $consulta->bind_param('i', $_SESSION['usuario_id']);
        $consulta->execute();
        $usuario = $consulta->get_result()->fetch_assoc();
        $consulta->close();

        if (!$usuario || !password_verify($actual, $usuario['password'])) {

            $mensaje = 'La contraseña actual no es correcta.';
            $tipo_mensaje = 'error';

        } elseif (strlen($nueva) < 8) {

            $mensaje = 'La nueva contraseña debe tener al menos 8 caracteres.';
            $tipo_mensaje = 'error';

        } elseif ($nueva !== $confirmar) {

            $mensaje = 'Las contraseñas nuevas no coinciden.';
            $tipo_mensaje = 'error';

        } elseif (password_verify($nueva, $usuario['password'])) {

            $mensaje = 'La nueva contraseña debe ser diferente a la actual.';
            $tipo_mensaje = 'error';

        } else {

            $hash = password_hash($nueva, PASSWORD_DEFAULT);

            $actualizar = $conn->prepare(
                'UPDATE usuarios SET password = ? WHERE id = ?'
            );
            $actualizar->bind_param('si', $hash, $_SESSION['usuario_id']);

            if ($actualizar->execute()) {

                $actualizar->close();

                session_regenerate_id(true);

                $_SESSION['token_password'] = bin2hex(random_bytes(32));

                $mensaje = 'Contraseña actualizada correctamente.';
                $tipo_mensaje = 'exito';

            } else {

                $actualizar->close();
                $mensaje = 'No se pudo actualizar la contraseña. Intenta de nuevo.';
                $tipo_mensaje = 'error';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Cambiar mi contraseña</title>
<style>
* { box-sizing: border-box; }

body {
    font-family: Arial, sans-serif;
    background: #fce4ec;
    margin: 0;
    padding: 25px;
    color: #333;
}

.panel {
    max-width: 520px;
    margin: 35px auto;
    background: white;
    padding: 30px;
    border-radius: 15px;
    box-shadow: 0 4px 15px #0002;
}

h2 {
    text-align: center;
    color: #d81b60;
    margin-top: 0;
}

.nota {
    color: #666;
    font-size: 14px;
    text-align: center;
    line-height: 1.5;
}

label {
    display: block;
    margin: 15px 0 6px;
    font-weight: bold;
}

input {
    width: 100%;
    padding: 12px;
    border: 1px solid #ddd;
    border-radius: 7px;
    font-size: 15px;
}

button {
    width: 100%;
    padding: 12px;
    margin-top: 20px;
    border: none;
    border-radius: 7px;
    background: #ec407a;
    color: white;
    font-size: 15px;
    cursor: pointer;
}

button:hover { background: #d81b60; }

.mensaje {
    text-align: center;
    padding: 12px;
    border-radius: 7px;
    margin: 15px 0;
}

.exito { background: #e8f5e9; color: #2e7d32; }
.error { background: #ffebee; color: #c62828; }

.volver {
    display: block;
    text-align: center;
    margin-top: 20px;
    color: #ad1457;
    text-decoration: none;
}
</style>
</head>
<body>

<main class="panel">

<h2>Cambiar mi contraseña</h2>

<p class="nota">
Usa una contraseña de al menos 8 caracteres que no compartas con nadie.
</p>

<?php if ($mensaje !== ''): ?>
    <div class="mensaje <?= htmlspecialchars($tipo_mensaje) ?>">
        <?= htmlspecialchars($mensaje) ?>
    </div>
<?php endif; ?>

<form method="POST" autocomplete="off">

<input type="hidden" name="token"
value="<?= htmlspecialchars($_SESSION['token_password']) ?>">

<label>Contraseña actual</label>
<input type="password" name="actual" autocomplete="current-password" required>

<label>Nueva contraseña</label>
<input type="password" name="nueva" minlength="8"
autocomplete="new-password" required>

<label>Confirmar nueva contraseña</label>
<input type="password" name="confirmar" minlength="8"
autocomplete="new-password" required>

<button type="submit">Guardar nueva contraseña</button>

</form>

<a class="volver" href="<?= $esAdmin ? 'inicio.php' : 'agenda_empleado.php' ?>">
← Volver al panel
</a>

</main>

</body>
</html>
