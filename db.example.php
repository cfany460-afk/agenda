<?php
// Datos de conexión a la base de datos
// Copia este archivo como "db.php" y coloca tus datos reales.
$DB_HOST = "localhost";   // Servidor de la base de datos
$DB_USER = "root";        // Usuario de MySQL
$DB_PASS = "";            // Contraseña de MySQL
$DB_NAME = "agenda_db";   // Nombre de la base de datos

// Crear la conexión
$conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);

// Revisar si hay error de conexión
if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}
?>
