
<?php
session_start();

require_once 'db.php';

if (!empty($_SESSION['usuario_id'])) {
    if (($_SESSION['rol'] ?? '') === 'empleado') {
        header('Location: agenda_empleado.php');
    } else {
        header('Location: inicio.php');
    }
    exit;
}

$error = '';

if (isset($_GET['acceso']) && $_GET['acceso'] === 'desactivado') {
    $error = 'Tu cuenta está desactivada. Comunícate con el administrador.';
}

$correo = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $correo = trim($_POST['correo'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $conn->prepare(
        'SELECT id, nombre, correo, password, rol, activo
         FROM usuarios
         WHERE correo = ?
         LIMIT 1'
    );

    $stmt->bind_param('s', $correo);
    $stmt->execute();

    $usuario = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($usuario && password_verify($password, $usuario['password'])) {

        if ($usuario['rol'] === 'empleado' && (int)$usuario['activo'] !== 1) {
            $error = 'Tu cuenta está desactivada. Comunícate con el administrador.';

        } else {

            session_regenerate_id(true);

            $_SESSION['usuario_id'] = (int)$usuario['id'];
            $_SESSION['nombre'] = $usuario['nombre'];
            $_SESSION['correo'] = $usuario['correo'];
            $_SESSION['rol'] = $usuario['rol'];

            if ($usuario['rol'] === 'empleado') {

                $actualizar = $conn->prepare(
                    'UPDATE usuarios
                     SET ultimo_acceso = NOW()
                     WHERE id = ? AND rol = "empleado"'
                );

                $actualizar->bind_param('i', $usuario['id']);
                $actualizar->execute();
                $actualizar->close();

                header('Location: agenda_empleado.php');

            } else {

                header('Location: inicio.php');

            }

            exit;
        }

    } else {
        $error = 'Correo o contraseña incorrectos.';
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Iniciar sesión</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #e0f7fa;
    font-family: Arial, sans-serif;
    color: #333;
    padding: 20px;
}

.login {
    background: white;
    width: 100%;
    max-width: 390px;
    padding: 30px;
    border-radius: 15px;
    box-shadow: 0 5px 18px #0002;
}

h2 {
    text-align: center;
    color: #00796b;
    margin-top: 0;
}

label {
    display: block;
    margin: 14px 0 6px;
}

input {
    width: 100%;
    padding: 12px;
    border: 1px solid #ccc;
    border-radius: 7px;
    font-size: 16px;
}

button {
    width: 100%;
    padding: 12px;
    margin-top: 20px;
    border: 0;
    border-radius: 7px;
    background: #4db6ac;
    color: white;
    font-size: 16px;
    cursor: pointer;
}

button:hover {
    background: #00897b;
}

.error {
    color: #c62828;
    text-align: center;
    font-weight: bold;
}
</style>
</head>

<body>

<div class="login">

<p style="text-align:center;margin-bottom:15px;">
<a href="index.php" style="color:#00796b;text-decoration:none;">
← Volver a Papelería LETY
</a>
</p>

<h2>Acceso al sistema</h2>

<form method="POST">

<label>Correo electrónico</label>
<input
    type="email"
    name="correo"
    value="<?= htmlspecialchars($correo, ENT_QUOTES, 'UTF-8') ?>"
    required
    autocomplete="username"
>

<label>Contraseña</label>
<input type="password" name="password" required autocomplete="current-password">

<?php if ($error): ?>
<p class="error"><?= htmlspecialchars($error) ?></p>
<?php endif; ?>

<button type="submit">Iniciar sesión</button>

</form>
</div>

</body>
</html>
