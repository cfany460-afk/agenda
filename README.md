# Agenda — Papelería y Mercería LETY

Sistema web en **PHP + MySQL** con una página de presentación (landing page) y acceso de personal para gestionar la agenda de citas, clientes, empleados e inventario.

## 🌐 Sitio en línea

**Página principal:** http://agendamiento-digital.rf.gd

| Página | Enlace |
|--------|--------|
| Inicio (landing) | http://agendamiento-digital.rf.gd/ |
| Iniciar sesión | http://agendamiento-digital.rf.gd/login.php |
| Panel del sistema | http://agendamiento-digital.rf.gd/inicio.php |
| Cliente | http://agendamiento-digital.rf.gd/agenda_cliente.php |
| Empleado | http://agendamiento-digital.rf.gd/agenda_empleado.php |
| Inventario | http://agendamiento-digital.rf.gd/inventario.php |

### Usuarios de prueba

| Rol | Correo | Contraseña |
|-----|--------|-----------|
| Administrador | `admin@agenda.local` | `Admin123!` |
| Empleado | `empleado@agenda.local` | `Empleado123!` |

> ⚠️ Por seguridad, cambia estas contraseñas en producción.

## Funcionalidades

- Landing page de presentación de la papelería.
- Inicio de sesión con contraseñas cifradas (`password_hash` / `password_verify`).
- Control de acceso por rol (administrador / empleado).
- Registro de clientes y citas, con limpieza automática de registros antiguos.
- Panel de empleados con búsqueda.
- Gestión de inventario.

## Estructura

```
index.php                 → Página de inicio (landing)
login.php                 → Inicio de sesión
auth.php                  → Funciones de sesión y roles
inicio.php                → Panel principal tras iniciar sesión
logout.php                → Cierre de sesión
configurar_usuarios.php   → Crea la tabla usuarios y los usuarios iniciales (usar UNA vez y eliminar)
agenda_cliente.php        → Registro de clientes y citas
agenda_empleado.php       → Panel del empleado
inventario.php            → Gestión de inventario
db.example.php            → Plantilla de conexión a la base de datos
estructura_actualizada.sql→ Estructura de la base de datos
estilos.css / script.js   → Estilos y scripts de la landing
```

## Requisitos

- PHP 7.4 o superior (con MySQLi)
- MySQL / MariaDB
- XAMPP, WAMP o similar

## Instalación local

1. Copia la carpeta del proyecto dentro de `htdocs` de XAMPP.
2. Importa `estructura_actualizada.sql` en phpMyAdmin
   (crea las tablas `servicios`, `clientes`, `citas`, `historial` y `usuarios`).
3. Copia `db.example.php` como `db.php` y ajusta tus credenciales si hace falta.
4. Abre `configurar_usuarios.php` **una sola vez** desde el navegador para crear los usuarios.
5. **Elimina `configurar_usuarios.php`** después de usarlo.
6. Entra a http://localhost/Agenda/ y pulsa "Acceso de personal".

## Base de datos

Tablas: `servicios`, `clientes`, `citas`, `historial` y `usuarios`.
