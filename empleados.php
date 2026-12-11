
<?php
require_once 'auth.php';
require_role(['administrador']);

require_once 'db.php';

/* Token de seguridad */
if (empty($_SESSION['token_empleados'])) {
    $_SESSION['token_empleados'] = bin2hex(random_bytes(32));
}

$mensaje = '';
$tipo_mensaje = '';

/* Proteger los textos mostrados en pantalla */
function h($valor) {
    return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
}

/* Generar un correo automático a partir del nombre */
function generarCorreoEmpleado($conn, $nombre, $idExcluir = 0) {

    $nombreNormalizado = iconv(
        'UTF-8',
        'ASCII//TRANSLIT//IGNORE',
        $nombre
    );

    if ($nombreNormalizado === false) {
        $nombreNormalizado = $nombre;
    }

    $base = strtolower($nombreNormalizado);
    $base = preg_replace('/[^a-z0-9]+/', '.', $base);
    $base = trim($base, '.');

    if ($base === '') {
        $base = 'empleado';
    }

    $dominio = '@papelerialety.local';
    $correo = $base . $dominio;
    $numero = 2;

    while (true) {

        $buscar = $conn->prepare(
            'SELECT id FROM usuarios
             WHERE correo = ? AND id <> ?
             LIMIT 1'
        );

        $buscar->bind_param('si', $correo, $idExcluir);
        $buscar->execute();

        $existe = $buscar->get_result()->fetch_assoc();
        $buscar->close();

        if (!$existe) {
            return $correo;
        }

        $correo = $base . $numero . $dominio;
        $numero++;
    }
}

/* Procesar acciones */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['token'] ?? '';

    if (
        !hash_equals(
            $_SESSION['token_empleados'],
            $token
        )
    ) {

        $mensaje = 'La solicitud no es válida. Intenta nuevamente.';
        $tipo_mensaje = 'error';

    } else {

        $accion = $_POST['accion'] ?? '';

        try {

            /* REGISTRAR EMPLEADO */
            if ($accion === 'registrar') {

                $nombre = trim($_POST['nombre'] ?? '');
                $password = $_POST['password'] ?? '';
                $confirmar = $_POST['confirmar_password'] ?? '';

                if ($nombre === '' || strlen($nombre) > 100) {

                    throw new Exception('Escribe un nombre válido.');

                } elseif (strlen($password) < 8) {

                    throw new Exception(
                        'La contraseña debe tener al menos 8 caracteres.'
                    );

                } elseif ($password !== $confirmar) {

                    throw new Exception(
                        'Las contraseñas no coinciden.'
                    );

                } else {

                    $correo = generarCorreoEmpleado($conn, $nombre);

                    $passwordHash = password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );

                    $insertar = $conn->prepare(
                        'INSERT INTO usuarios
                         (nombre, correo, password, rol, activo)
                         VALUES (?, ?, ?, "empleado", 1)'
                    );

                    $insertar->bind_param(
                        'sss',
                        $nombre,
                        $correo,
                        $passwordHash
                    );

                    $insertar->execute();
                    $insertar->close();

                    $mensaje = 'Empleado registrado correctamente. Correo generado: ' . $correo;
                    $tipo_mensaje = 'exito';
                }
            }

            /* EDITAR NOMBRE */
            elseif ($accion === 'editar') {

                $id = (int)($_POST['id'] ?? 0);
                $nombre = trim($_POST['nombre'] ?? '');

                if ($id <= 0 || $nombre === '' || strlen($nombre) > 100) {

                    throw new Exception('Los datos del empleado no son válidos.');

                }

                $correo = generarCorreoEmpleado(
                    $conn,
                    $nombre,
                    $id
                );

                $actualizar = $conn->prepare(
                    'UPDATE usuarios
                     SET nombre = ?, correo = ?
                     WHERE id = ? AND rol = "empleado"'
                );

                $actualizar->bind_param(
                    'ssi',
                    $nombre,
                    $correo,
                    $id
                );

                $actualizar->execute();

                if ($actualizar->affected_rows >= 0) {
                    $mensaje = 'Datos del empleado actualizados. Nuevo correo: ' . $correo;
                    $tipo_mensaje = 'exito';
                }

                $actualizar->close();
            }

            /* RESTABLECER CONTRASEÑA */
            elseif ($accion === 'password') {

                $id = (int)($_POST['id'] ?? 0);
                $password = $_POST['password'] ?? '';
                $confirmar = $_POST['confirmar_password'] ?? '';

                if ($id <= 0) {

                    throw new Exception('Empleado no válido.');

                } elseif (strlen($password) < 8) {

                    throw new Exception(
                        'La contraseña debe tener al menos 8 caracteres.'
                    );

                } elseif ($password !== $confirmar) {

                    throw new Exception(
                        'Las contraseñas no coinciden.'
                    );

                } else {

                    $passwordHash = password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );

                    $actualizar = $conn->prepare(
                        'UPDATE usuarios
                         SET password = ?
                         WHERE id = ? AND rol = "empleado"'
                    );

                    $actualizar->bind_param(
                        'si',
                        $passwordHash,
                        $id
                    );

                    $actualizar->execute();

                    if ($actualizar->affected_rows >= 0) {
                        $mensaje = 'Contraseña restablecida correctamente.';
                        $tipo_mensaje = 'exito';
                    }

                    $actualizar->close();
                }
            }

            /* DESACTIVAR O REACTIVAR */
            elseif ($accion === 'estado') {

                $id = (int)($_POST['id'] ?? 0);
                $nuevoEstado = (int)($_POST['activo'] ?? -1);

                if (
                    $id <= 0 ||
                    !in_array($nuevoEstado, [0, 1], true)
                ) {

                    throw new Exception('La solicitud no es válida.');

                }

                $actualizar = $conn->prepare(
                    'UPDATE usuarios
                     SET activo = ?
                     WHERE id = ? AND rol = "empleado"'
                );

                $actualizar->bind_param(
                    'ii',
                    $nuevoEstado,
                    $id
                );

                $actualizar->execute();
                $actualizar->close();

                if ($nuevoEstado === 1) {
                    $mensaje = 'Empleado reactivado correctamente.';
                } else {
                    $mensaje = 'Empleado desactivado. Ya no podrá iniciar sesión.';
                }

                $tipo_mensaje = 'exito';
            }

            /* ELIMINAR DEFINITIVAMENTE */
            elseif ($accion === 'eliminar') {

                $id = (int)($_POST['id'] ?? 0);

                if ($id <= 0) {
                    throw new Exception('Empleado no válido.');
                }

                $eliminar = $conn->prepare(
                    'DELETE FROM usuarios
                     WHERE id = ? AND rol = "empleado"'
                );

                $eliminar->bind_param('i', $id);
                $eliminar->execute();

                if ($eliminar->affected_rows > 0) {
                    $mensaje = 'Empleado eliminado definitivamente.';
                    $tipo_mensaje = 'exito';
                } else {
                    $mensaje = 'No se encontró el empleado.';
                    $tipo_mensaje = 'error';
                }

                $eliminar->close();
            }

            else {
                throw new Exception('Acción no reconocida.');
            }

        } catch (Throwable $e) {

            if ($e instanceof mysqli_sql_exception) {

                $mensaje = 'No se pudo completar la operación. Puede haber información relacionada con este empleado. Desactívalo si deseas conservar sus registros.';

            } else {

                $mensaje = $e->getMessage();

            }

            $tipo_mensaje = 'error';
        }

        $_SESSION['token_empleados'] = bin2hex(random_bytes(32));
    }
}

/* Consultar empleados sin obtener contraseñas */
$consulta = $conn->prepare(
    'SELECT id, nombre, correo, ultimo_acceso, activo
     FROM usuarios
     WHERE rol = "empleado"
     ORDER BY activo DESC, nombre ASC'
);

$consulta->execute();
$empleados = $consulta->get_result();
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Gestión de empleados</title>

<style>
* {
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #fce4ec;
    margin: 0;
    padding: 25px;
    color: #333;
}

.contenedor {
    max-width: 1100px;
    margin: 25px auto;
    background: white;
    padding: 30px;
    border-radius: 15px;
    box-shadow: 0 4px 15px #0002;
}

h2 {
    text-align: center;
    color: #d81b60;
}

h3 {
    color: #ad1457;
    margin-top: 30px;
}

.formulario {
    max-width: 550px;
    margin: auto;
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
    padding: 11px 15px;
    margin-top: 10px;
    border: none;
    border-radius: 7px;
    background: #ec407a;
    color: white;
    font-size: 14px;
    cursor: pointer;
}

button:hover {
    background: #d81b60;
}

.btn-secundario {
    background: #78909c;
}

.btn-secundario:hover {
    background: #546e7a;
}

.btn-verde {
    background: #43a047;
}

.btn-verde:hover {
    background: #2e7d32;
}

.btn-rojo {
    background: #e53935;
}

.btn-rojo:hover {
    background: #c62828;
}

.mensaje {
    text-align: center;
    padding: 12px;
    border-radius: 7px;
    margin: 15px 0;
    overflow-wrap: anywhere;
}

.exito {
    background: #e8f5e9;
    color: #2e7d32;
}

.error {
    background: #ffebee;
    color: #c62828;
}

.tabla-contenedor {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 15px;
}

th, td {
    padding: 12px;
    border-bottom: 1px solid #eee;
    text-align: left;
    vertical-align: top;
}

th {
    background: #f8bbd0;
    color: #880e4f;
}

.estado {
    font-weight: bold;
}

.activo {
    color: #2e7d32;
}

.inactivo {
    color: #c62828;
}

details {
    margin: 5px 0;
    min-width: 190px;
}

summary {
    color: #ad1457;
    cursor: pointer;
    font-weight: bold;
    padding: 7px;
}

.form-accion {
    min-width: 190px;
    padding: 10px;
    background: #fff7fa;
    border-radius: 8px;
    margin-top: 8px;
}

.form-accion input {
    margin-bottom: 5px;
}

.form-accion button {
    width: 100%;
}

.nota {
    color: #666;
    font-size: 13px;
    text-align: center;
    line-height: 1.5;
}

.volver {
    display: block;
    text-align: center;
    margin-top: 25px;
    color: #ad1457;
    text-decoration: none;
}

@media (max-width: 650px) {
    body {
        padding: 10px;
    }

    .contenedor {
        padding: 18px;
    }
}
</style>
</head>

<body>

<main class="contenedor">

<h2>Gestión de empleados</h2>

<p style="text-align:center;">
Desde aquí puedes registrar, editar, desactivar, reactivar o eliminar las cuentas de tus empleados.
</p>

<?php if ($mensaje !== ''): ?>
    <div class="mensaje <?= h($tipo_mensaje) ?>">
        <?= h($mensaje) ?>
    </div>
<?php endif; ?>

<h3>Registrar nuevo empleado</h3>

<form method="POST" class="formulario">

<input type="hidden" name="token"
value="<?= h($_SESSION['token_empleados']) ?>">

<input type="hidden" name="accion" value="registrar">

<label>Nombre del empleado</label>
<input type="text" name="nombre" maxlength="100" required>

<label>Contraseña inicial</label>
<input type="password" name="password" minlength="8"
autocomplete="new-password" required>

<label>Confirmar contraseña</label>
<input type="password" name="confirmar_password"
minlength="8" autocomplete="new-password" required>

<button type="submit">Registrar empleado</button>

<p class="nota">
El correo se generará automáticamente a partir del nombre.
La contraseña se guardará mediante un hash seguro.
</p>

</form>

<h3>Empleados registrados</h3>

<div class="tabla-contenedor">

<table>
<thead>
<tr>
<th>Nombre y correo</th>
<th>Estado</th>
<th>Último acceso</th>
<th>Administrar</th>
</tr>
</thead>

<tbody>

<?php if ($empleados->num_rows > 0): ?>

    <?php while ($empleado = $empleados->fetch_assoc()): ?>

    <tr>

        <td>
            <strong><?= h($empleado['nombre']) ?></strong>

            <br>

            <?= h($empleado['correo']) ?>
        </td>

        <td>
            <?php if ((int)$empleado['activo'] === 1): ?>
                <span class="estado activo">Activo</span>
            <?php else: ?>
                <span class="estado inactivo">Desactivado</span>
            <?php endif; ?>
        </td>

        <td>
            <?php
            if ($empleado['ultimo_acceso']) {
                echo h(
                    date(
                        'd/m/Y H:i',
                        strtotime($empleado['ultimo_acceso'])
                    )
                );
            } else {
                echo 'Aún no inicia sesión';
            }
            ?>
        </td>

        <td>

            <details>
                <summary>Editar nombre</summary>

                <form method="POST" class="form-accion">

                    <input type="hidden" name="token"
                    value="<?= h($_SESSION['token_empleados']) ?>">

                    <input type="hidden" name="accion" value="editar">

                    <input type="hidden" name="id"
                    value="<?= (int)$empleado['id'] ?>">

                    <label>Nuevo nombre</label>

                    <input type="text" name="nombre"
                    maxlength="100"
                    value="<?= h($empleado['nombre']) ?>" required>

                    <button type="submit">Guardar cambios</button>

                    <p class="nota">
                    El correo se actualizará automáticamente.
                    </p>

                </form>
            </details>

            <details>
                <summary>Cambiar contraseña</summary>

                <form method="POST" class="form-accion">

                    <input type="hidden" name="token"
                    value="<?= h($_SESSION['token_empleados']) ?>">

                    <input type="hidden" name="accion" value="password">

                    <input type="hidden" name="id"
                    value="<?= (int)$empleado['id'] ?>">

                    <label>Nueva contraseña</label>

                    <input type="password" name="password"
                    minlength="8" autocomplete="new-password" required>

                    <label>Confirmar contraseña</label>

                    <input type="password" name="confirmar_password"
                    minlength="8" autocomplete="new-password" required>

                    <button type="submit">Restablecer contraseña</button>

                </form>
            </details>

            <form method="POST"
            onsubmit="return confirm('¿Deseas <?= (int)$empleado['activo'] === 1 ? 'desactivar' : 'reactivar' ?> a este empleado?');">

                <input type="hidden" name="token"
                value="<?= h($_SESSION['token_empleados']) ?>">

                <input type="hidden" name="accion" value="estado">

                <input type="hidden" name="id"
                value="<?= (int)$empleado['id'] ?>">

                <?php if ((int)$empleado['activo'] === 1): ?>

                    <input type="hidden" name="activo" value="0">

                    <button type="submit" class="btn-secundario">
                        Desactivar
                    </button>

                <?php else: ?>

                    <input type="hidden" name="activo" value="1">

                    <button type="submit" class="btn-verde">
                        Reactivar
                    </button>

                <?php endif; ?>

            </form>

            <form method="POST"
            onsubmit="return confirm('ATENCIÓN: ¿Estás seguro de eliminar definitivamente esta cuenta? Esta acción no se puede deshacer.');">

                <input type="hidden" name="token"
                value="<?= h($_SESSION['token_empleados']) ?>">

                <input type="hidden" name="accion" value="eliminar">

                <input type="hidden" name="id"
                value="<?= (int)$empleado['id'] ?>">

                <button type="submit" class="btn-rojo">
                    Eliminar definitivamente
                </button>

            </form>

        </td>

    </tr>

    <?php endwhile; ?>

<?php else: ?>

    <tr>
        <td colspan="4" style="text-align:center;">
            Todavía no hay empleados registrados.
        </td>
    </tr>

<?php endif; ?>

</tbody>
</table>

</div>

<p class="nota">
Las contraseñas nunca se muestran. El administrador puede asignar una nueva cuando sea necesario.
</p>

<a class="volver" href="inicio.php">
← Volver al panel administrador
</a>

</main>

</body>
</html>

<?php
$consulta->close();
$conn->close();
?>
