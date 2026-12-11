
<?php
require_once 'auth.php';
require_login();
$rol = $_SESSION['rol'] ?? '';
if ($rol === 'empleado') { header('Location: agenda_empleado.php'); exit; }
if ($rol !== 'administrador') { session_destroy(); header('Location: login.php'); exit; }
?>
<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Panel administrador</title>
<style>body{font-family:Arial;background:#fce4ec;margin:0;padding:30px;color:#333}.panel{max-width:850px;margin:40px auto;background:white;padding:30px;border-radius:15px;box-shadow:0 4px 15px #0002}h2{text-align:center;color:#d81b60}.opciones{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:15px;margin-top:25px}.opciones a{display:block;text-decoration:none;text-align:center;padding:25px 12px;border-radius:10px;background:#f8bbd0;color:#880e4f;font-weight:bold}.salir{display:block;text-align:center;margin-top:25px;color:#ad1457}</style></head><body><main class="panel"><p style="text-align:center;"><a href="index.php" style="color:#ad1457;text-decoration:none;">← Página principal de Papelería LETY</a></p><h2>Panel de administrador</h2><p>Bienvenido, <?=htmlspecialchars($_SESSION['nombre'])?>. Desde aquí puedes acceder a las tres interfaces.</p><div class="opciones"><a href="agenda_cliente.php">Agenda Cliente</a><a href="agenda_empleado.php">Agenda Empleado</a><a href="inventario.php">Servicios</a><a href="empleados.php">Gestión de empleados</a></div><a class="salir" href="cambiar_password.php">Cambiar mi contraseña</a><a class="salir" href="logout.php">Cerrar sesión</a></main></body></html>
