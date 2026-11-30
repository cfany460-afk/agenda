<?php
// La agenda de clientes es pública; si un empleado ya inició sesión,
// se mantiene dentro de su única interfaz permitida.
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!empty($_SESSION['usuario_id']) && ($_SESSION['rol'] ?? '') === 'empleado') {
    header('Location: agenda_empleado.php');
    exit;
}
?>
<?php include "db.php";
/* 1️⃣ BORRAR CITAS CON MÁS DE 7 DÍAS DE ANTIGÜEDAD */
mysqli_query($conn,
    "DELETE FROM citas 
     WHERE fecha < DATE_SUB(CURDATE(), INTERVAL 7 DAY)"
);

/* 2️⃣ BORRAR CLIENTES QUE YA NO TIENEN NINGUNA CITA */
mysqli_query($conn,
    "DELETE FROM clientes
     WHERE id NOT IN (SELECT cliente_id FROM citas)"
);
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Cliente</title>
<style>
body { font-family: 'Arial', sans-serif; background: #e0f7fa; color: #333; padding: 20px; display: flex; justify-content: center; }
.card { background: white; width: 450px; padding: 25px; border-radius: 12px; box-shadow: 0 4px 14px rgba(0,0,0,0.18); margin-top: 20px; }
h2 { color: #00796b; text-align: center; margin-bottom: 20px; }
input, select, textarea { padding: 9px; margin: 8px 0; border-radius: 6px; border: 1px solid #ccc; width: 100%; font-size: 16px; }
button { padding: 10px 12px; border-radius: 6px; border: none; cursor: pointer; background: #4db6ac; color: white; font-size: 16px; width: 100%; margin-top: 10px; }
p { font-weight: bold; margin-top: 5px; text-align: center; }

#calModal { display: none; position: fixed; left: 50%; top: 50%; transform: translate(-50%,-50%); z-index: 9999; background: white; border-radius: 12px; box-shadow: 0 6px 24px rgba(0,0,0,0.25); padding: 15px; width: 360px; }
#calHeader { display:flex; justify-content:space-between; align-items:center; margin-bottom:10px; }
#calHeader button { background:#4db6ac; color:white; border:none; padding:6px px; border-radius:6px; cursor:pointer; }
.calendario table { width: 100%; text-align: center; border-collapse: collapse; }
.calendario th { padding: 6px; background: #4db6ac; color: white; border-radius: 4px; }
.calendario td { padding: 7px; cursor: pointer; border-radius: 6px; }
.ocupado { background: #ff5252; color: white; }
.disponible { background: #81c784; color: white; }
.hoy { box-shadow: 0 0 0 2px rgba(77,182,172,0.25) inset; }
#leyenda { display:flex; gap:12px; align-items:center; margin-top:10px; font-size:14px; }
.ley-item { display:flex; gap:6px; align-items:center; }
.sw { width:16px; height:16px; border-radius:4px; display:inline-block; }
#overlay { display:none; position:fixed; left:0; top:0; right:0; bottom:0; background: rgba(0,0,0,0.35); z-index: 9998; }
.fecha-hora { display: flex; gap: 10px; align-items: center; margin-top: 10px; }
</style>
</head>
<body>

<div style="position:fixed;top:12px;left:12px;z-index:10000;">
  <a href="index.php" style="display:inline-block;background:#ffffff;color:#00796b;text-decoration:none;padding:9px 13px;border-radius:7px;box-shadow:0 2px 8px #0002;font-weight:bold;">← Inicio</a>
  <?php if (($_SESSION['rol'] ?? '') === 'administrador'): ?>
    <a href="inicio.php" style="display:inline-block;background:#ffffff;color:#00796b;text-decoration:none;padding:9px 13px;border-radius:7px;box-shadow:0 2px 8px #0002;font-weight:bold;">Panel administrador</a>
  <?php endif; ?>
</div>

<div class="card">

<h2>Papelería y Mercería Lety</h2>

<?php
$errorMsg = '';
$successMsg = '';
$nombre = $tel = $correo = $servicio_id = $fecha = $hora = $descripcion = '';

if (isset($_POST['agendar'])) {
    $nombre = $conn->real_escape_string($_POST['nombre']);
    $tel = $conn->real_escape_string($_POST['telefono']);
    $correo = !empty($_POST['correo']) ? $conn->real_escape_string($_POST['correo']) : NULL;
    $descripcion = $conn->real_escape_string($_POST['descripcion']);
    $servicio_id = intval($_POST['servicio_id']);
    $fecha = $conn->real_escape_string($_POST['fecha']);
    $hora = $conn->real_escape_string($_POST['hora']);

    if ($hora < '07:30' || $hora > '22:00' || $fecha < date('Y-m-d')) {
        $errorMsg = "Elija una fecha u hora válida (07:30 - 22:00, no pasados).";
    } else {
        $check = $conn->query("SELECT * FROM citas WHERE fecha='$fecha' AND hora='$hora'");
        if ($check->num_rows > 0) {
            $errorMsg = "Esa fecha y hora ya están ocupadas. Cambia la hora o el día.";
        } else {
            $conn->query("INSERT INTO clientes (nombre, telefono, correo, descripcion) VALUES ('$nombre','$tel',".($correo?"'$correo'":"NULL").",'$descripcion')");
            $cliente_id = $conn->insert_id;
            $conn->query("INSERT INTO citas (cliente_id,servicio_id,fecha,hora) VALUES ($cliente_id,$servicio_id,'$fecha','$hora')");
            $successMsg = "Cita guardada con éxito";
            $nombre = $tel = $correo = $servicio_id = $fecha = $hora = $descripcion = '';
        }
    }
}

// Traer todas las citas
$ocupadas = [];
$q = $conn->query("SELECT fecha, hora FROM citas");
while ($r = $q->fetch_assoc()) $ocupadas[] = $r;
$jsonOcupadas = json_encode($ocupadas);
?>

<form method="POST" id="formCita">
  <input type="text" id="nombre" name="nombre" placeholder="Nombre completo" required value="<?php echo htmlspecialchars($nombre); ?>">
  <input type="text" name="telefono" placeholder="Teléfono" required value="<?php echo htmlspecialchars($tel); ?>">
  <input type="email" name="correo" placeholder="Correo (opcional)" value="<?php echo htmlspecialchars($correo); ?>">

  <label>Servicios:</label>
  <select name="servicio_id" required>
    <?php
    $prods = $conn->query("SELECT * FROM servicios");
    while ($p = $prods->fetch_assoc()) {
        $sel = ($servicio_id == $p['id']) ? 'selected' : '';
        echo "<option value='{$p['id']}' $sel>{$p['nombre']}</option>";
    }
    ?>
  </select>

  <div class="fecha-hora">
    <input type="text" id="fecha" name="fecha" placeholder="Selecciona la fecha >" readonly required>
    <button type="button" id="btnAbrir">📅</button>
  </div>

  <select id="hora" name="hora" required>
    <?php
    $inicio = strtotime("07:30");
    $fin = strtotime("22:00");
    for($t=$inicio; $t <= $fin; $t += 1800){
        echo "<option value='".date("H:i",$t)."'>".date("h:i A",$t)."</option>";
    }
    ?>
  </select>

  <textarea name="descripcion" placeholder="Especificaciones" rows="3"></textarea>
  <button type="submit" name="agendar">Guardar Cita</button>

  <?php
  if ($errorMsg) echo "<p style='color:red'>$errorMsg</p>";
  if ($successMsg) echo "<p style='color:green'>$successMsg</p>";
  ?>
</form>
</div>

<div id="overlay"></div>
<div id="calModal">
  <div id="calHeader">
    <button id="prevMonth">&lt;</button>
    <div id="calTitle"></div>
    <button id="nextMonth">&gt;</button>
  </div>
  <div class="calendario" id="calBody"></div>

  <div id="leyenda">
    <div class="ley-item"><span class="sw" style="background:#81c784"></span> Disponible</div>
    <div class="ley-item"><span class="sw" style="background:#ff5252"></span> Ocupado</div>
  </div>

  <button id="btnCerrar" style="background:#f44336;margin-top:10px;">Cerrar</button>
</div>

<script>
const citasOcupadas = <?php echo $jsonOcupadas; ?>;
citasOcupadas.forEach(c => { if(c.hora) c.hora = c.hora.slice(0,5); });

let viewYear = new Date().getFullYear();
let viewMonth = new Date().getMonth();
const today = new Date();

const btnAbrir = document.getElementById('btnAbrir');
const overlay = document.getElementById('overlay');
const calModal = document.getElementById('calModal');
const calTitle = document.getElementById('calTitle');
const calBody = document.getElementById('calBody');
const prevBtn = document.getElementById('prevMonth');
const nextBtn = document.getElementById('nextMonth');
const inputFecha = document.getElementById('fecha');
const selectHora = document.getElementById('hora');

function renderCalendar(year,month){
  calTitle.textContent=new Date(year,month).toLocaleString('es-ES',{ month:'long', year:'numeric' });

  const firstDayWeek=new Date(year,month,1).getDay();
  const offset=(firstDayWeek===0)?6:firstDayWeek-1;
  const daysInMonth=new Date(year,month+1,0).getDate();

  let html='<table><thead><tr><th>L</th><th>M</th><th>Mi</th><th>J</th><th>V</th><th>S</th><th>D</th></tr></thead><tbody><tr>';
  for(let i=0;i<offset;i++) html+='<td></td>';

  const horaSel = selectHora.value;

  for(let d=1; d<=daysInMonth; d++){
    const fechaISO=`${year}-${String(month+1).padStart(2,'0')}-${String(d).padStart(2,'0')}`;
    const diaDate=new Date(year,month,d);
    const pasado = diaDate < new Date(today.getFullYear(), today.getMonth(), today.getDate());

    // Revisar si la fecha + hora exacta ya está ocupada
    const ocupado = citasOcupadas.some(c=>c.fecha===fechaISO && c.hora===horaSel);

    let clase = "";
    if(pasado) clase=""; 
    else clase = ocupado ? "ocupado" : "disponible";

    html += `<td class="${clase}" data-fecha="${fechaISO}">${d}</td>`;
    if((offset + d) % 7 === 0) html += "</tr><tr>";
  }

  html += "</tr></tbody></table>";
  calBody.innerHTML = html;

  calBody.querySelectorAll("td.disponible, td.ocupado").forEach(td=>{
    td.addEventListener("click", ()=>{
      if(!td.classList.contains('ocupado')){
        inputFecha.value = td.getAttribute("data-fecha");
        overlay.style.display='none';
        calModal.style.display='none';
      }
    });
  });
}

btnAbrir.addEventListener('click', ()=>{
    overlay.style.display='block';
    calModal.style.display='block';
    renderCalendar(viewYear,viewMonth);
});

overlay.addEventListener('click', ()=>{ overlay.style.display='none'; calModal.style.display='none'; });
document.getElementById('btnCerrar').addEventListener('click', ()=>{ overlay.style.display='none'; calModal.style.display='none'; });

prevBtn.addEventListener('click', ()=>{
  let y=viewYear, m=viewMonth-1;
  if(m<0){ m=11; y--; }
  if(y<today.getFullYear() || (y===today.getFullYear() && m<today.getMonth())) return;
  viewYear=y; viewMonth=m;
  renderCalendar(viewYear,viewMonth);
});

nextBtn.addEventListener('click', ()=>{
  let y=viewYear, m=viewMonth+1;
  if(m>11){ m=0; y++; }
  viewYear=y; viewMonth=m;
  renderCalendar(viewYear,viewMonth);
});

// Renderizar calendario al cambiar hora
selectHora.addEventListener('change', ()=>{ renderCalendar(viewYear,viewMonth); });

// Validación nombre
const inputNombre = document.getElementById('nombre');
inputNombre.addEventListener('keypress', function(e){
    if(/[0-9]/.test(String.fromCharCode(e.which))) e.preventDefault();
});
inputNombre.addEventListener('paste', function(e){
    if(/\d/.test((e.clipboardData || window.clipboardData).getData('text'))) e.preventDefault();
});
</script>
<script>
// Ocultar mensajes después de 3 segundos
setTimeout(() => {
    const mensajes = document.querySelectorAll("p[style]");
    mensajes.forEach(m => m.style.display = "none");
}, 3000);
</script>
</body>
</html>