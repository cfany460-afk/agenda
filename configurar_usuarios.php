<?php
// Ejecutar UNA SOLA VEZ desde el navegador y luego eliminar este archivo.
require_once 'db.php';
$sql = "CREATE TABLE IF NOT EXISTS usuarios (
 id INT AUTO_INCREMENT PRIMARY KEY,
 nombre VARCHAR(100) NOT NULL,
 correo VARCHAR(150) NOT NULL UNIQUE,
 password VARCHAR(255) NOT NULL,
 rol ENUM('administrador','empleado') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
if (!$conn->query($sql)) { die('Error al crear la tabla: '.$conn->error); }
$check = $conn->query('SELECT COUNT(*) AS total FROM usuarios')->fetch_assoc();
if ((int)$check['total'] === 0) {
    $adminHash = password_hash('Admin123!', PASSWORD_DEFAULT);
    $empleadoHash = password_hash('Empleado123!', PASSWORD_DEFAULT);
    $stmt = $conn->prepare('INSERT INTO usuarios (nombre, correo, password, rol) VALUES (?, ?, ?, ?)');
    $nombre='Administrador'; $correo='admin@agenda.local'; $hash=$adminHash; $rol='administrador';
    $stmt->bind_param('ssss',$nombre,$correo,$hash,$rol); $stmt->execute();
    $nombre='Empleado'; $correo='empleado@agenda.local'; $hash=$empleadoHash; $rol='empleado';
    $stmt->bind_param('ssss',$nombre,$correo,$hash,$rol); $stmt->execute();
    echo '<h2>Usuarios creados correctamente.</h2>';
} else {
    echo '<h2>La tabla usuarios ya contiene registros. No se crearon usuarios nuevos.</h2>';
}
echo '<p>Administrador: admin@agenda.local / Admin123!</p><p>Empleado: empleado@agenda.local / Empleado123!</p><p><strong>Por seguridad, elimina ahora el archivo configurar_usuarios.php de la carpeta del proyecto.</strong></p>';
?>
