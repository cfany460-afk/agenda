
<?php
require_once "auth.php";
require_role(["empleado", "administrador"]);
require_once "db.php";

/* FUNCIÓN PARA MOSTRAR TEXTO DE FORMA SEGURA */
function limpiar($texto) {
    return htmlspecialchars((string)$texto, ENT_QUOTES, 'UTF-8');
}

/* ----------------- CAMBIAR ESTADO DEL PEDIDO ----------------- */
if (isset($_POST['cambiar_estado'])) {

    $id = intval($_POST['cita_id'] ?? 0);
    $estado = $_POST['estado'] ?? '';

    $estadosPermitidos = [
        'Pendiente',
        'En proceso',
        'Listo para recoger'
    ];

    if ($id > 0 && in_array($estado, $estadosPermitidos, true)) {

        $stmt = $conn->prepare(
            "UPDATE citas SET estado = ? WHERE id = ?"
        );

        $stmt->bind_param("si", $estado, $id);
        $stmt->execute();
        $stmt->close();

        header("Location: agenda_empleado.php?msg=Estado actualizado correctamente");
        exit;
    }

    header("Location: agenda_empleado.php?msg=No se pudo actualizar el estado");
    exit;
}

/* ----------------- MOVER A HISTORIAL ----------------- */
if (isset($_GET['eliminar'])) {

    $id = intval($_GET['eliminar']);

    $stmtDatos = $conn->prepare(
        "SELECT cl.nombre, cl.telefono, cl.correo,
                p.nombre AS servicio, cl.descripcion,
                c.fecha, c.hora
         FROM citas c
         JOIN clientes cl ON c.cliente_id = cl.id
         JOIN servicios p ON c.servicio_id = p.id
         WHERE c.id = ?"
    );

    $stmtDatos->bind_param("i", $id);
    $stmtDatos->execute();
    $datos = $stmtDatos->get_result()->fetch_assoc();
    $stmtDatos->close();

    if ($datos) {

        $stmt = $conn->prepare(
            "INSERT INTO historial
            (nombre, telefono, correo, servicio, descripcion,
             fecha, hora, fecha_realizado)
            VALUES (?, ?, ?, ?, ?, ?, ?, NOW())"
        );

        $stmt->bind_param(
            "sssssss",
            $datos['nombre'],
            $datos['telefono'],
            $datos['correo'],
            $datos['servicio'],
            $datos['descripcion'],
            $datos['fecha'],
            $datos['hora']
        );

        $stmt->execute();
        $stmt->close();

        $stmtBorrar = $conn->prepare(
            "DELETE FROM citas WHERE id = ?"
        );

        $stmtBorrar->bind_param("i", $id);
        $stmtBorrar->execute();
        $stmtBorrar->close();
    }

    header("Location: agenda_empleado.php?msg=Cita realizada y movida a historial");
    exit;
}

/* ----------------- ELIMINAR DEL HISTORIAL ----------------- */
if (isset($_GET['delH'])) {

    $idH = intval($_GET['delH']);

    $stmt = $conn->prepare(
        "SELECT nombre, telefono FROM historial WHERE id = ?"
    );

    $stmt->bind_param("i", $idH);
    $stmt->execute();
    $datos = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($datos) {

        $stmt = $conn->prepare(
            "DELETE FROM historial WHERE id = ?"
        );

        $stmt->bind_param("i", $idH);
        $stmt->execute();
        $stmt->close();

        $stmt = $conn->prepare(
            "DELETE FROM clientes WHERE nombre = ? AND telefono = ?"
        );

        $stmt->bind_param(
            "ss",
            $datos['nombre'],
            $datos['telefono']
        );

        $stmt->execute();
        $stmt->close();
    }

    header("Location: agenda_empleado.php?verHistorial=1&msg=Eliminado del historial y cliente");
    exit;
}

/* ----------------- RECUPERAR ----------------- */
if (isset($_GET['recuperar'])) {

    $idH = intval($_GET['recuperar']);

    $stmt = $conn->prepare(
        "SELECT * FROM historial WHERE id = ?"
    );

    $stmt->bind_param("i", $idH);
    $stmt->execute();
    $datos = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($datos) {

        $stmt = $conn->prepare(
            "INSERT INTO citas (cliente_id, servicio_id, fecha, hora)
             VALUES (
                (SELECT id FROM clientes WHERE nombre = ? LIMIT 1),
                (SELECT id FROM servicios WHERE nombre = ? LIMIT 1),
                ?, ?
             )"
        );

        $stmt->bind_param(
            "ssss",
            $datos['nombre'],
            $datos['servicio'],
            $datos['fecha'],
            $datos['hora']
        );

        $stmt->execute();
        $stmt->close();

        $stmt = $conn->prepare(
            "DELETE FROM historial WHERE id = ?"
        );

        $stmt->bind_param("i", $idH);
        $stmt->execute();
        $stmt->close();
    }

    header("Location: agenda_empleado.php?msg=Cita recuperada");
    exit;
}

/* ----------------- LIMPIEZA AUTOMÁTICA ----------------- */
$conn->query(
    "DELETE FROM historial
     WHERE fecha_realizado < NOW() - INTERVAL 3 DAY"
);

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Agenda Empleado</title>

    <style>
        body {
            font-family: 'Arial', sans-serif;
            background: #fff3e0;
            color: #333;
            padding: 20px;
        }

        h2 {
            color: #fb8c00;
            margin-top: 60px;
        }

        input[type=text], select {
            padding: 8px;
            margin-right: 5px;
            border-radius: 5px;
            border: 1px solid #ccc;
            font-size: 14px;
        }

        button {
            padding: 6px 10px;
            border-radius: 5px;
            border: none;
            cursor: pointer;
            background: #ffa726;
            color: white;
            font-size: 14px;
        }

        table {
            border-collapse: collapse;
            width: 100%;
            margin-top: 10px;
            background: #fff;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 6px rgba(0,0,0,0.15);
        }

        th, td {
            padding: 10px;
            text-align: center;
            border-bottom: 1px solid #eee;
        }

        th {
            background: #fb8c00;
            color: white;
        }

        tr:nth-child(even) {
            background: #ffe0b2;
        }

        tr:hover {
            background: #ffcc80;
        }

        p {
            font-weight: bold;
            margin-top: 5px;
        }

        .busqueda-container {
            margin-bottom: 10px;
        }

        .busqueda-container button {
            margin-left: 5px;
        }

        #mensaje {
            margin-top: 5px;
            font-weight: bold;
            color: green;
        }

        /* MENÚ SUPERIOR */
        .menu-fijo {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            background: #fb8c00;
            display: flex;
            justify-content: center;
            gap: 15px;
            padding: 10px 0;
            z-index: 1000;
            box-shadow: 0 2px 4px rgba(0,0,0,0.2);
        }

        .menu-fijo button {
            background: white;
            color: #fb8c00;
            font-weight: bold;
            border-radius: 6px;
            padding: 10px 15px;
            font-size: 16px;
            transition: 0.3s;
        }

        .menu-fijo button:hover {
            background: #ffe0b2;
        }

        .contenido {
            margin-top: 60px;
        }

        /* ESTADOS */
        .estado-form {
            display: flex;
            flex-direction: column;
            gap: 6px;
            align-items: center;
        }

        .estado-form select {
            width: 155px;
            margin: 0;
        }

        .estado-form button {
            background: #fb8c00;
        }

        .estado-pendiente {
            color: #e65100;
            font-weight: bold;
        }

        .estado-proceso {
            color: #1565c0;
            font-weight: bold;
        }

        .estado-listo {
            color: #2e7d32;
            font-weight: bold;
        }

        .whatsapp-btn {
            display: inline-block;
            background: #25D366;
            color: white;
            padding: 8px 10px;
            border-radius: 5px;
            text-decoration: none;
            font-size: 13px;
            margin-top: 6px;
        }

        .whatsapp-btn:hover {
            background: #1da851;
        }

        .realizado-btn {
            display: inline-block;
            background: #8e24aa;
            color: white;
            padding: 7px 10px;
            border-radius: 5px;
            text-decoration: none;
            margin-top: 6px;
        }

        .acciones {
            min-width: 180px;
        }

        @media (max-width: 800px) {
            body {
                padding: 10px;
            }

            .contenido {
                overflow-x: auto;
            }

            table {
                min-width: 1000px;
            }

            .menu-fijo {
                gap: 5px;
                flex-wrap: wrap;
            }

            .menu-fijo button {
                font-size: 13px;
                padding: 8px;
            }
        }
    </style>
</head>

<body>

<!-- MENÚ FIJO -->
<div class="menu-fijo">

    <?php if (($_SESSION['rol'] ?? '') === 'administrador'): ?>

        <button onclick="location.href='inicio.php'">
            Panel administrador
        </button>

        <button onclick="location.href='agenda_cliente.php'">
            Agenda Cliente
        </button>

        <button onclick="location.href='inventario.php'">
            Servicios
        </button>

    <?php endif; ?>

    <button onclick="location.href='cambiar_password.php'">
        Mi contraseña
    </button>

    <button onclick="location.href='logout.php'">
        Cerrar sesión
    </button>

</div>

<div class="contenido">

<h2>Agenda de Citas</h2>

<?php
/* ----------------- VER HISTORIAL ----------------- */
if (isset($_GET['verHistorial'])) {

    if (isset($_GET['msg'])) {
        echo "<p id='mensaje'>" . limpiar($_GET['msg']) . "</p>";
    }

    echo "<h2>Historial de Citas</h2>";

    echo "<button onclick=\"location.href='agenda_empleado.php'\">
            Regresar
          </button>";

    $resH = $conn->query(
        "SELECT * FROM historial ORDER BY fecha_realizado DESC"
    );

    echo "<table>
            <tr>
              <th>Cliente</th>
              <th>Teléfono</th>
              <th>Correo</th>
              <th>Servicio</th>
              <th>Descripción</th>
              <th>Fecha</th>
              <th>Hora</th>
              <th>Acción</th>
            </tr>";

    while ($h = $resH->fetch_assoc()) {

        echo "<tr>
                <td>" . limpiar($h['nombre']) . "</td>
                <td>" . limpiar($h['telefono']) . "</td>
                <td>" . limpiar($h['correo']) . "</td>
                <td>" . limpiar($h['servicio']) . "</td>
                <td>" . limpiar($h['descripcion']) . "</td>
                <td>" . limpiar($h['fecha']) . "</td>
                <td>" . limpiar($h['hora']) . "</td>

                <td>
                    <a href='?recuperar=" . intval($h['id']) . "'>
                        <button>Recuperar</button>
                    </a>

                    <a href='?delH=" . intval($h['id']) . "'
                       onclick=\"return confirm('¿Eliminar este registro del historial?')\">
                        <button style='background:#e53935;'>Eliminar</button>
                    </a>
                </td>
              </tr>";
    }

    echo "</table></div></body></html>";
    exit;
}
?>

<?php
if (isset($_GET['msg'])) {
    echo "<p id='mensaje'>" . limpiar($_GET['msg']) . "</p>";
}
?>

<!-- BUSCADOR -->
<div class="busqueda-container">

    <form method="POST" style="display:inline;">

        <input type="text" name="nombre" placeholder="Nombre"
               value="<?php echo limpiar($_POST['nombre'] ?? ''); ?>">

        <input type="text" name="telefono" placeholder="Teléfono"
               value="<?php echo limpiar($_POST['telefono'] ?? ''); ?>">

        <input type="text" name="servicio" placeholder="Servicio"
               value="<?php echo limpiar($_POST['servicio'] ?? ''); ?>">

        <button type="submit" name="buscar">Buscar</button>

        <button type="button"
                onclick="location.href='agenda_empleado.php'"
                style="background:#42a5f5;">
            Borrar / Actualizar
        </button>

        <button type="button"
                onclick="location.href='agenda_empleado.php?verHistorial=1'"
                style="background:#8e24aa;">
            Historial
        </button>

    </form>

</div>

<?php
/* ----------------- BÚSQUEDA ----------------- */
$cond = [];

if (isset($_POST['buscar'])) {

    if (!empty($_POST['nombre'])) {
        $nombre = $conn->real_escape_string($_POST['nombre']);
        $cond[] = "cl.nombre LIKE '%$nombre%'";
    }

    if (!empty($_POST['telefono'])) {
        $telefono = $conn->real_escape_string($_POST['telefono']);
        $cond[] = "cl.telefono LIKE '%$telefono%'";
    }

    if (!empty($_POST['servicio'])) {
        $servicio = $conn->real_escape_string($_POST['servicio']);
        $cond[] = "p.nombre LIKE '%$servicio%'";
    }
}

$where = $cond ? "WHERE " . implode(" OR ", $cond) : "";

$sql = "
    SELECT
        c.id,
        cl.nombre,
        cl.telefono,
        cl.correo,
        p.nombre AS producto,
        cl.descripcion,
        c.fecha,
        c.hora,
        c.estado
    FROM citas c
    JOIN clientes cl ON c.cliente_id = cl.id
    JOIN servicios p ON c.servicio_id = p.id
    $where
    ORDER BY c.fecha ASC, c.hora ASC
";

$res = $conn->query($sql);
?>

<table>

    <tr>
        <th>Cliente</th>
        <th>Teléfono</th>
        <th>Correo</th>
        <th>Servicio</th>
        <th>Especificaciones</th>
        <th>Fecha</th>
        <th>Hora</th>
        <th>Estado</th>
        <th>Acciones</th>
    </tr>

    <?php while ($row = $res->fetch_assoc()): ?>

        <?php
        $fechaCita = strtotime($row['fecha']);
        $hoy = strtotime(date("Y-m-d"));

        $extraColor = "";

        if ($fechaCita < $hoy) {
            $extraColor = "background:#ff8a80;";
        } elseif ($fechaCita == $hoy) {
            $extraColor = "background:#fff59d;";
        }

        $estado = $row['estado'] ?: 'Pendiente';

        $claseEstado = 'estado-pendiente';

        if ($estado === 'En proceso') {
            $claseEstado = 'estado-proceso';
        } elseif ($estado === 'Listo para recoger') {
            $claseEstado = 'estado-listo';
        }

        /* PREPARAR NÚMERO DE WHATSAPP */
        $telefonoWhatsApp = preg_replace(
            '/\D/',
            '',
            $row['telefono']
        );

        if (strlen($telefonoWhatsApp) === 10) {
            $telefonoWhatsApp = '52' . $telefonoWhatsApp;
        }

        $mensajeWhatsApp =
            "¡Hola, " . $row['nombre'] . "! 😊\n\n" .
            "Te avisamos que tu pedido de " . $row['producto'] .
            " ya está listo para recoger en Papelería y Mercería LETY.\n\n" .
            "¡Muchas gracias por tu preferencia! 💗";

        $urlWhatsApp = "https://wa.me/" .
            $telefonoWhatsApp .
            "?text=" .
            rawurlencode($mensajeWhatsApp);
        ?>

        <tr style="<?php echo $extraColor; ?>">

            <td><?php echo limpiar($row['nombre']); ?></td>

            <td><?php echo limpiar($row['telefono']); ?></td>

            <td><?php echo limpiar($row['correo']); ?></td>

            <td><?php echo limpiar($row['producto']); ?></td>

            <td><?php echo limpiar($row['descripcion']); ?></td>

            <td><?php echo limpiar($row['fecha']); ?></td>

            <td>
                <?php echo date("h:i A", strtotime($row['hora'])); ?>
            </td>

            <!-- ESTADO -->
            <td>

                <span class="<?php echo $claseEstado; ?>">
                    <?php echo limpiar($estado); ?>
                </span>

                <form method="POST" class="estado-form">

                    <input type="hidden" name="cita_id"
                           value="<?php echo intval($row['id']); ?>">

                    <select name="estado">

                        <option value="Pendiente"
                            <?php echo $estado === 'Pendiente' ? 'selected' : ''; ?>>
                            Pendiente
                        </option>

                        <option value="En proceso"
                            <?php echo $estado === 'En proceso' ? 'selected' : ''; ?>>
                            En proceso
                        </option>

                        <option value="Listo para recoger"
                            <?php echo $estado === 'Listo para recoger' ? 'selected' : ''; ?>>
                            Listo para recoger
                        </option>

                    </select>

                    <button type="submit" name="cambiar_estado">
                        Actualizar estado
                    </button>

                </form>

            </td>

            <!-- ACCIONES -->
            <td class="acciones">

                <?php if ($estado === 'Listo para recoger'): ?>

                    <?php if (strlen($telefonoWhatsApp) >= 12): ?>

                        <a class="whatsapp-btn"
                           href="<?php echo limpiar($urlWhatsApp); ?>"
                           target="_blank"
                           rel="noopener noreferrer">
                            Avisar por WhatsApp
                        </a>

                    <?php else: ?>

                        <p style="color:#c62828;">
                            Número no válido
                        </p>

                    <?php endif; ?>

                <?php endif; ?>

                <br>

                <a class="realizado-btn"
                   href="?eliminar=<?php echo intval($row['id']); ?>"
                   onclick="return confirm('¿Confirmas que el pedido ya fue entregado y deseas moverlo al historial?')">
                    Realizado
                </a>

            </td>

        </tr>

    <?php endwhile; ?>

</table>

</div>

<script>
    // Ocultar mensajes
    const msg = document.getElementById('mensaje');

    if (msg) {
        setTimeout(() => {
            msg.style.display = 'none';
        }, 2500);
    }
</script>

</body>
</html>
