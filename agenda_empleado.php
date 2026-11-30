<?php require_once "auth.php"; require_role(["empleado", "administrador"]); require_once "db.php"; ?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <title>Agenda Empleado</title>
  <style>
    body { font-family: 'Arial', sans-serif; background: #fff3e0; color: #333; padding: 20px; }
    h2 { color: #fb8c00; margin-top: 60px; }
    input[type=text], select { padding: 8px; margin-right: 5px; border-radius: 5px; border: 1px solid #ccc; font-size: 14px; }
    button { padding: 6px 10px; border-radius: 5px; border: none; cursor: pointer; background: #ffa726; color: white; font-size: 14px; }
    table { border-collapse: collapse; width: 100%; margin-top: 10px; background: #fff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 6px rgba(0,0,0,0.15); }
    th, td { padding: 10px; text-align: center; border-bottom: 1px solid #eee; }
    th { background: #fb8c00; color: white; }
    tr:nth-child(even) { background: #ffe0b2; }
    tr:hover { background: #ffcc80; }
    p { font-weight: bold; margin-top: 5px; }
    .busqueda-container { margin-bottom: 10px; }
    .busqueda-container button { margin-left: 5px; }
    #mensaje { margin-top: 5px; font-weight: bold; }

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
    .menu-fijo button:hover { background: #ffe0b2; }

    .contenido { margin-top: 60px; }
  </style>
</head>
<body>

<!-- MENÚ FIJO -->
<div class="menu-fijo">
  <?php if (($_SESSION['rol'] ?? '') === 'administrador'): ?>
    <button onclick="location.href='inicio.php'">Panel administrador</button>
    <button onclick="location.href='agenda_cliente.php'">Agenda Cliente</button>
    <button onclick="location.href='inventario.php'">Servicios</button>
  <?php endif; ?>
  <button onclick="location.href='logout.php'">Cerrar sesión</button>
</div>

<div class="contenido">
<h2>Agenda de Citas</h2>

<?php
/* ----------------- MOVER A HISTORIAL ----------------- */
if (isset($_GET['eliminar'])) {
    $id = intval($_GET['eliminar']);

    $datos = $conn->query("SELECT cl.nombre, cl.telefono, cl.correo, p.nombre AS servicio, cl.descripcion, c.fecha, c.hora, c.cliente_id
                           FROM citas c
                           JOIN clientes cl ON c.cliente_id = cl.id
                           JOIN servicios p ON c.servicio_id = p.id
                           WHERE c.id = $id")->fetch_assoc();

    if ($datos) {
        $stmt = $conn->prepare("INSERT INTO historial (nombre, telefono, correo, servicio, descripcion, fecha, hora, fecha_realizado)
                                VALUES (?,?,?,?,?,?,?, NOW())");
        $stmt->bind_param("sssssss",
            $datos['nombre'],
            $datos['telefono'],
            $datos['correo'],
            $datos['servicio'],
            $datos['descripcion'],
            $datos['fecha'],
            $datos['hora']
        );
        $stmt->execute();
    }

    $conn->query("DELETE FROM citas WHERE id = $id");
    header("Location: agenda_empleado.php?msg=Cita realizada y movida a historial");
    exit;
}

/* ----------------- ELIMINAR DEL HISTORIAL ----------------- */
if (isset($_GET['delH'])) {
    $idH = intval($_GET['delH']);
    $datos = $conn->query("SELECT * FROM historial WHERE id = $idH")->fetch_assoc();

    if ($datos) {
        $conn->query("DELETE FROM historial WHERE id = $idH");
        $conn->query("DELETE FROM clientes WHERE nombre = '".$datos['nombre']."' AND telefono = '".$datos['telefono']."'");
    }

    header("Location: agenda_empleado.php?verHistorial=1&msg=Eliminado del historial y cliente");
    exit;
}

/* ----------------- RECUPERAR ----------------- */
if (isset($_GET['recuperar'])) {
    $idH = intval($_GET['recuperar']);
    $datos = $conn->query("SELECT * FROM historial WHERE id = $idH")->fetch_assoc();

    if ($datos) {
        $stmt = $conn->prepare("INSERT INTO citas (cliente_id, servicio_id, fecha, hora)
                                VALUES (
                                  (SELECT id FROM clientes WHERE nombre=? LIMIT 1),
                                  (SELECT id FROM servicios WHERE nombre=? LIMIT 1),
                                  ?, ?
                                )");
        $stmt->bind_param("ssss", $datos['nombre'], $datos['servicio'], $datos['fecha'], $datos['hora']);
        $stmt->execute();

        $conn->query("DELETE FROM historial WHERE id = $idH");
    }

    header("Location: agenda_empleado.php?msg=Cita recuperada");
    exit;
}

/* ----------------- LIMPIEZA AUTOMÁTICA ----------------- */
$conn->query("DELETE FROM historial WHERE fecha_realizado < NOW() - INTERVAL 3 DAY");

/* ----------------- VER HISTORIAL ----------------- */
if (isset($_GET['verHistorial'])) {

    if (isset($_GET['msg'])) echo "<p id='mensaje' style='color:green'>{$_GET['msg']}</p>";

    echo "<h2>Historial de Citas</h2>";
    echo "<button onclick=\"location.href='agenda_empleado.php'\">Regresar</button>";

    $resH = $conn->query("SELECT * FROM historial ORDER BY fecha_realizado DESC");

    echo "<table>
            <tr>
              <th>Cliente</th><th>Teléfono</th><th>Correo</th>
              <th>Servicio</th><th>Descripción</th><th>Fecha</th><th>Hora</th><th>Acción</th>
            </tr>";

    while ($h = $resH->fetch_assoc()) {
        echo "<tr>
                <td>{$h['nombre']}</td>
                <td>{$h['telefono']}</td>
                <td>{$h['correo']}</td>
                <td>{$h['servicio']}</td>
                <td>{$h['descripcion']}</td>
                <td>{$h['fecha']}</td>
                <td>{$h['hora']}</td>
                <td>
                    <a href='?recuperar={$h['id']}'><button>Recuperar</button></a>
                    <a href='?delH={$h['id']}'><button style='background:#e53935;'>Eliminar</button></a>
                </td>
              </tr>";
    }

    echo "</table></div></body></html>";
    exit;
}

?>

<?php if(isset($_GET['msg'])) echo "<p id='mensaje' style='color:green'>{$_GET['msg']}</p>"; ?>

<!-- BUSCADOR -->
<div class="busqueda-container">
      <form method="POST" style="display:inline;">
        <input type="text" name="nombre" placeholder="Nombre">
        <input type="text" name="telefono" placeholder="Teléfono">
        <input type="text" name="servicio" placeholder="Servicio">

        <button type="submit" name="buscar">Buscar</button>
        <button type="submit" name="borrar">Borrar</button>

        <button type="button" onclick="location.href='agenda_empleado.php'" 
        style="background:#42a5f5;">Actualizar</button>

        <button type="button" onclick="location.href='agenda_empleado.php?verHistorial=1'" 
        style="background:#8e24aa;">Historial</button>
      </form>
</div>

<?php
$cond = [];
if(isset($_POST['buscar'])){
    if($_POST['nombre']) $cond[] = "cl.nombre LIKE '%".$_POST['nombre']."%'";
    if($_POST['telefono']) $cond[] = "cl.telefono LIKE '%".$_POST['telefono']."%'";
    if($_POST['servicio']) $cond[] = "p.nombre LIKE '%".$_POST['servicio']."%'";
}

$where = $cond ? "WHERE ".implode(" OR ", $cond) : "";

$sql = "SELECT c.id, cl.nombre, cl.telefono, cl.correo, p.nombre AS producto, cl.descripcion, c.fecha, c.hora
        FROM citas c
        JOIN clientes cl ON c.cliente_id = cl.id
        JOIN servicios p ON c.servicio_id = p.id
        $where
        ORDER BY c.fecha ASC, c.hora ASC";

$res = $conn->query($sql);
?>

<table>
  <tr>
    <th>Cliente</th><th>Teléfono</th><th>Correo</th>
    <th>Servicio</th><th>Especificaciones</th><th>Fecha</th><th>Hora</th><th>Acción</th>
  </tr>

<?php
while($row = $res->fetch_assoc()){

    $fechaCita = strtotime($row["fecha"]);
    $hoy = strtotime(date("Y-m-d"));

    $extraColor = "";
    if ($fechaCita < $hoy) {
        $extraColor = "background:#ff8a80;"; // rojo
    } else if ($fechaCita == $hoy) {
        $extraColor = "background:#fff59d;"; // amarillo
    }

    echo "<tr style='$extraColor'>
            <td>{$row['nombre']}</td>
            <td>{$row['telefono']}</td>
            <td>{$row['correo']}</td>
            <td>{$row['producto']}</td>
            <td>{$row['descripcion']}</td>
            <td>{$row['fecha']}</td>
            <td>".date("h:i A", strtotime($row['hora']))."</td>
            <td>
                <a href='?eliminar={$row['id']}'><button>Realizado</button></a>
            </td>
          </tr>";
}
?>
</table>

</div>

<script>
// Ocultar mensajes
const msg = document.getElementById('mensaje');
if(msg){
    setTimeout(() => { msg.style.display = 'none'; }, 2500);
}
</script>

</body>
</html>