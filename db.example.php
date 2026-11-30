<?php
// Plantilla de conexión. Copia este archivo como "db.php" y coloca tus datos.
// Datos de conexión a la base de datos
$DB_HOST = "localhost";   // Servidor de la base de datos, normalmente localhost
$DB_USER = "root";        // Usuario de MySQL, por defecto es "root"
$DB_PASS = "";            // Contraseña de MySQL, por defecto vacía en XAMPP
$DB_NAME = "agenda_db";   // Nombre de la base de datos que creaste

// Crear la conexión
$conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);

// Revisar si hay error de conexión
if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}
?>
