# Agenda — Sistema de Citas e Inventario

Aplicación web en **PHP + MySQL** para la gestión de una agenda de citas, con vistas para clientes, empleados e inventario.

## 🌐 Sitio en línea

**Agenda de clientes:** http://agendamiento-digital.rf.gd

| Página | Enlace |
|--------|--------|
| Cliente | http://agendamiento-digital.rf.gd/agenda_cliente.php |
| Empleado | http://agendamiento-digital.rf.gd/agenda_empleado.php |
| Inventario | http://agendamiento-digital.rf.gd/inventario.php |

> Nota: el sitio puede tardar unas horas en estar disponible desde todas las redes mientras el DNS se propaga.

## Funcionalidades

- **Agenda de cliente** (`agenda_cliente.php`): registro de clientes y solicitud de citas.
- **Agenda de empleado** (`agenda_empleado.php`): listado y administración de citas, con búsqueda.
- **Inventario** (`inventario.php`): alta y control de artículos.
- Limpieza automática de citas con más de 7 días de antigüedad y de clientes sin citas.

## Estructura

```
agenda_cliente.php    → Vista y registro del cliente
agenda_empleado.php   → Panel del empleado (citas)
inventario.php        → Gestión de inventario
db.php                → Conexión a la base de datos
estructura_actualizada.sql → Estructura de la base de datos
```

## Requisitos

- PHP 7.4 o superior
- MySQL / MariaDB
- XAMPP, WAMP o similar

## Instalación local

1. Copia la carpeta del proyecto dentro de `htdocs` de XAMPP.
2. Importa el archivo `estructura_actualizada.sql` en phpMyAdmin
   (crea la base de datos `agenda_db` y las tablas `servicios`, `clientes`, `citas` e `historial`).
3. Copia `db.example.php` como `db.php` y ajusta las credenciales
   (en XAMPP por defecto son las que ya trae la plantilla).
4. Abre en el navegador:
   - Cliente: `http://localhost/Agenda/agenda_cliente.php`
   - Empleado: `http://localhost/Agenda/agenda_empleado.php`
   - Inventario: `http://localhost/Agenda/inventario.php`

## Base de datos

Tablas principales: `servicios`, `clientes`, `citas` e `historial`.
