<?php
// Ejecutar UNA SOLA VEZ desde el navegador y luego eliminar este archivo.
require_once 'db.php';

$sql = "CREATE TABLE IF NOT EXISTS usuarios (
 id INT AUTO_INCREMENT PRIMARY KEY,
 nombre VARCHAR(100) NOT NULL,
 correo VARCHAR(150) NOT NULL UNIQUE,
 password VARCHAR(255) NOT NULL,
 rol ENUM('administrador','empleado') NOT NULL,
 activo TINYINT(1) NOT NULL DEFAULT 1,
 ultimo_acceso DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
if (!$conn->query($sql)) { die('Error al crear la tabla: '.$conn->error); }

$check = $conn->query('SELECT COUNT(*) AS total FROM usuarios')->fetch_assoc();

if ((int)$check['total'] === 0) {

    // Contraseñas aleatorias: cada instalación tiene credenciales distintas.
    $adminPass = bin2hex(random_bytes(9));
    $empleadoPass = bin2hex(random_bytes(9));

    $stmt = $conn->prepare('INSERT INTO usuarios (nombre, correo, password, rol) VALUES (?, ?, ?, ?)');

    $nombre = 'Administrador'; $correo = 'admin@agenda.local';
    $hash = password_hash($adminPass, PASSWORD_DEFAULT); $rol = 'administrador';
    $stmt->bind_param('ssss', $nombre, $correo, $hash, $rol); $stmt->execute();

    $nombre = 'Empleado'; $correo = 'empleado@agenda.local';
    $hash = password_hash($empleadoPass, PASSWORD_DEFAULT); $rol = 'empleado';
    $stmt->bind_param('ssss', $nombre, $correo, $hash, $rol); $stmt->execute();

    echo '<h2>Usuarios creados correctamente.</h2>';
    echo '<p>Administrador: admin@agenda.local / <strong>' . htmlspecialchars($adminPass) . '</strong></p>';
    echo '<p>Empleado: empleado@agenda.local / <strong>' . htmlspecialchars($empleadoPass) . '</strong></p>';
    echo '<p>Guarda estas contraseñas ahora: no se volverán a mostrar. Cámbialas al iniciar sesión.</p>';

} else {
    echo '<h2>La tabla usuarios ya contiene registros. No se crearon usuarios nuevos.</h2>';
}

echo '<p><strong>Por seguridad, elimina ahora el archivo configurar_usuarios.php de la carpeta del proyecto.</strong></p>';
?>
