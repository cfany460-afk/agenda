CREATE DATABASE IF NOT EXISTS agenda_db;
USE agenda_db;

CREATE TABLE IF NOT EXISTS servicios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL
);

CREATE TABLE IF NOT EXISTS clientes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100),
    telefono VARCHAR(20),
    correo VARCHAR(100),
    descripcion TEXT
);

CREATE TABLE IF NOT EXISTS citas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cliente_id INT,
    servicio_id INT,
    fecha DATE,
    hora TIME,
    estado VARCHAR(30) NOT NULL DEFAULT 'Pendiente',
    FOREIGN KEY (cliente_id) REFERENCES clientes(id),
    FOREIGN KEY (servicio_id) REFERENCES servicios(id)
);
CREATE TABLE historial (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(255) NULL,
    telefono VARCHAR(255) NULL,
    correo VARCHAR(255) NULL,
    servicio VARCHAR(255) NULL,
    descripcion TEXT NULL,
    fecha DATE NULL,
    hora TIME NULL,
    fecha_realizado DATETIME NULL,
    fecha_eliminacion DATETIME NULL
);
-- Tabla para los usuarios que ingresan al sistema.
-- Las contraseñas se crean desde configurar_usuarios.php usando password_hash().
CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    correo VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    rol ENUM('administrador','empleado') NOT NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    ultimo_acceso DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
