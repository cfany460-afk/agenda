<?php require_once "auth.php"; require_role(["administrador"]); require_once "db.php"; ?>
<!DOCTYPE html>
<html>
<head>
  <title>Inventario</title>
  <style>
    body { font-family: 'Arial', sans-serif; background: #fce4ec; color: #333; padding: 20px; }
    h2 { color: #d81b60; text-align:center; margin-bottom:20px; }

    input[type=text] {
      padding: 10px;
      margin-right: 5px;
      border-radius: 6px;
      border: 1px solid #ccc;
      width: 250px;
      font-size:16px;
    }

    button {
      padding: 10px 15px;
      border-radius: 6px;
      border: none;
      cursor: pointer;
      background: #f48fb1;
      color: white;
      font-size: 16px;
      transition: 0.2s;
    }
    button:hover { background: #ec407a; }

    table {
      border-collapse: collapse;
      width: 70%;
      margin: 0 auto;
      background: #fff;
      border-radius: 8px;
      overflow: hidden;
      box-shadow: 0 4px 10px rgba(0,0,0,0.1);
    }
    th, td {
      padding: 12px 15px;
      border-bottom: 1px solid #eee;
      text-align: center;
      font-size:16px;
    }
    tr:nth-child(even) { background: #fce4ec; }
    tr:hover { background: #f8bbd0; }

    form.inline { display: inline-block; }

    p { font-weight: bold; text-align: center; margin-top:10px; }

    /* Formulario agregar */
    #formAgregar { text-align:center; margin-bottom:30px; }

    /* MENÚ SUPERIOR FIJO */
    .menu-fijo {
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      background: #d81b60;
      display: flex;
      justify-content: center;
      gap: 15px;
      padding: 10px 0;
      z-index: 1000;
      box-shadow: 0 2px 4px rgba(0,0,0,0.2);
    }
    .menu-fijo button {
      background: white;
      color: #d81b60;
      font-weight: bold;
      border-radius: 6px;
      transition: 0.3s;
    }
    .menu-fijo button:hover {
      background: #f8bbd0;
    }

    /* Separación para que el contenido no quede debajo del menú */
    .contenido { margin-top: 60px; }
  </style>
</head>
<body>

  <!-- MENÚ SUPERIOR FIJO -->
  <div class="menu-fijo">
    <button onclick="location.href='inicio.php'">Panel administrador</button>
    <button onclick="location.href='agenda_empleado.php'">Agenda Empleado</button>
    <button onclick="location.href='agenda_cliente.php'">Agenda Cliente</button>
    <button onclick="location.href='logout.php'">Cerrar sesión</button>
  </div>

  <div class="contenido">
    <h2>Inventario de Servicios</h2>

    <?php
    // Mostrar mensaje si existe
    if (isset($_GET['msg'])) {
        echo "<p id='mensaje' style='color:blue'>{$_GET['msg']}</p>";
    }

    // Guardar producto
    if (isset($_POST['guardar'])) {
        $nombre = $conn->real_escape_string($_POST['nombre']);
        $conn->query("INSERT INTO servicios (nombre) VALUES ('$nombre')");
        header("Location: ".$_SERVER['PHP_SELF']."?msg=Servicio guardado correctamente");
        exit;
    }

    // Editar producto
    if (isset($_POST['editar'])) {
        $id = $conn->real_escape_string($_POST['id']);
        $nombre = $conn->real_escape_string($_POST['nombre']);
        $conn->query("UPDATE servicios SET nombre='$nombre' WHERE id=$id");
        header("Location: ".$_SERVER['PHP_SELF']."?msg=Servicio editado correctamente");
        exit;
    }

    // Eliminar producto con validación
    if (isset($_GET['eliminar'])) {
        $id = $conn->real_escape_string($_GET['eliminar']);
        $check = $conn->query("SELECT * FROM citas WHERE servicio_id=$id");
        if($check->num_rows > 0){
            header("Location: ".$_SERVER['PHP_SELF']."?msg=No se puede eliminar: El servicio tiene citas asociadas");
            exit;
        }
        $conn->query("DELETE FROM servicios WHERE id=$id");
        header("Location: ".$_SERVER['PHP_SELF']."?msg=Servicio eliminado correctamente");
        exit;
    }
    ?>

    <!-- Formulario para agregar producto -->
    <form method="POST" id="formAgregar">
      <input type="text" name="nombre" placeholder="Nombre del servicio" required>
      <button type="submit" name="guardar">Agregar Servicio</button>
    </form>

    <?php
    // Mostrar tabla de servicios
    $res = $conn->query("SELECT * FROM servicios");
    echo "<table border='0'>
            <tr style='background:#d81b60; color:white;'>
              <th>Nombre</th>
              <th>Editar</th>
              <th>Eliminar</th>
            </tr>";
    while ($row = $res->fetch_assoc()) {
        echo "<tr>
                <td>{$row['nombre']}</td>
                <td>
                  <form class='inline' method='POST'>
                    <input type='hidden' name='id' value='{$row['id']}'>
                    <input type='text' name='nombre' placeholder='Nuevo nombre' required>
                    <button type='submit' name='editar'>Editar</button>
                  </form>
                </td>
                <td>
                  <a href='?eliminar={$row['id']}' style='text-decoration:none'>
                    <button>Eliminar</button>
                  </a>
                </td>
              </tr>";
    }
    echo "</table>";
    ?>

    <script>
    // Ocultar mensaje automáticamente después de 3 segundos
    const msg = document.getElementById('mensaje');
    if(msg){
        setTimeout(() => { msg.style.display = 'none'; }, 3000);
    }

    // Limpiar la URL para que el mensaje no reaparezca al recargar
    if(window.history.replaceState){
        window.history.replaceState(null, null, window.location.pathname);
    }
    </script>

  </div>
</body>
</html>