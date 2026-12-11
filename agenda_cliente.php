
<?php
// La agenda de clientes es pública.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!empty($_SESSION['usuario_id']) && ($_SESSION['rol'] ?? '') === 'empleado') {
    header('Location: agenda_empleado.php');
    exit;
}

require_once 'db.php';

// Protección del formulario
if (empty($_SESSION['token_cita'])) {
    $_SESSION['token_cita'] = bin2hex(random_bytes(32));
}

// Función para proteger los textos mostrados
function h($valor) {
    return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
}

// Eliminar citas con más de 7 días de antigüedad
$conn->query(
    "DELETE FROM citas
     WHERE fecha < DATE_SUB(CURDATE(), INTERVAL 7 DAY)"
);

// Eliminar clientes que ya no tengan citas
$conn->query(
    "DELETE FROM clientes
     WHERE id NOT IN (SELECT cliente_id FROM citas)"
);

$errorMsg = '';
$successMsg = '';

$mostrarRevision = false;

$nombre = '';
$tel = '';
$correo = '';
$servicio_id = '';
$fecha = '';
$hora = '';
$descripcion = '';

// Mensaje después de guardar correctamente
if (isset($_GET['guardada']) && $_GET['guardada'] === '1') {
    $successMsg = '¡Tu cita se guardó correctamente!';
}

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['token'] ?? '';

    if (!hash_equals($_SESSION['token_cita'], $token)) {

        $errorMsg = 'La solicitud no es válida. Actualiza la página e intenta nuevamente.';

    } else {

        $accion = $_POST['accion'] ?? '';

        // CONTINUAR A LA REVISIÓN
        if ($accion === 'revisar') {

            $nombre = trim($_POST['nombre'] ?? '');
            $tel = trim($_POST['telefono'] ?? '');
            $correo = trim($_POST['correo'] ?? '');
            $servicio_id = (int)($_POST['servicio_id'] ?? 0);
            $fecha = $_POST['fecha'] ?? '';
            $hora = $_POST['hora'] ?? '';
            $descripcion = trim($_POST['descripcion'] ?? '');

            if ($nombre === '' || strlen($nombre) > 150) {

                $errorMsg = 'Escribe un nombre válido.';

            } elseif ($tel === '' || strlen($tel) > 30) {

                $errorMsg = 'Escribe un teléfono válido.';

            } elseif ($correo !== '' && !filter_var($correo, FILTER_VALIDATE_EMAIL)) {

                $errorMsg = 'Escribe un correo electrónico válido.';

            } elseif ($servicio_id <= 0) {

                $errorMsg = 'Selecciona un servicio.';

            } elseif (
                !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha) ||
                !preg_match('/^\d{2}:\d{2}$/', $hora)
            ) {

                $errorMsg = 'Selecciona una fecha y hora válidas.';

            } elseif (
                $hora < '07:30' ||
                $hora > '22:00'
            ) {

                $errorMsg = 'El horario permitido es de 07:30 AM a 10:00 PM.';

            } else {

                $fechaObjeto = DateTime::createFromFormat('!Y-m-d', $fecha);

                if (
                    !$fechaObjeto ||
                    $fechaObjeto->format('Y-m-d') !== $fecha ||
                    $fecha < date('Y-m-d')
                ) {

                    $errorMsg = 'Selecciona una fecha válida que no haya pasado.';

                } else {

                    // Comprobar que el servicio exista
                    $buscarServicio = $conn->prepare(
                        'SELECT id FROM servicios WHERE id = ? LIMIT 1'
                    );

                    $buscarServicio->bind_param('i', $servicio_id);
                    $buscarServicio->execute();

                    $servicioExiste = $buscarServicio->get_result()->fetch_assoc();
                    $buscarServicio->close();

                    if (!$servicioExiste) {

                        $errorMsg = 'El servicio seleccionado ya no está disponible.';

                    } else {

                        // Guardar temporalmente los datos en la sesión.
                        // Todavía NO se registra la cita.
                        $_SESSION['cita_pendiente'] = [
                            'nombre' => $nombre,
                            'telefono' => $tel,
                            'correo' => $correo,
                            'servicio_id' => $servicio_id,
                            'fecha' => $fecha,
                            'hora' => $hora,
                            'descripcion' => $descripcion
                        ];

                        $mostrarRevision = true;
                    }
                }
            }
        }

        // REGRESAR A EDITAR LOS DATOS
        elseif ($accion === 'editar') {

            if (!empty($_SESSION['cita_pendiente'])) {

                $nombre = $_SESSION['cita_pendiente']['nombre'];
                $tel = $_SESSION['cita_pendiente']['telefono'];
                $correo = $_SESSION['cita_pendiente']['correo'];
                $servicio_id = $_SESSION['cita_pendiente']['servicio_id'];
                $fecha = $_SESSION['cita_pendiente']['fecha'];
                $hora = $_SESSION['cita_pendiente']['hora'];
                $descripcion = $_SESSION['cita_pendiente']['descripcion'];

            } else {

                $errorMsg = 'No se encontraron los datos de la cita.';

            }
        }

        // CONFIRMAR Y GUARDAR CITA
        elseif ($accion === 'confirmar') {

            if (empty($_SESSION['cita_pendiente'])) {

                $errorMsg = 'No hay una cita pendiente de confirmación.';

            } elseif (empty($_POST['confirmacion'])) {

                $mostrarRevision = true;
                $errorMsg = 'Debes confirmar que has revisado la información.';

            } else {

                $datos = $_SESSION['cita_pendiente'];

                $nombre = $datos['nombre'];
                $tel = $datos['telefono'];
                $correo = $datos['correo'];
                $servicio_id = (int)$datos['servicio_id'];
                $fecha = $datos['fecha'];
                $hora = $datos['hora'];
                $descripcion = $datos['descripcion'];

                try {

                    // Volver a comprobar la fecha
                    if ($fecha < date('Y-m-d') || $hora < '07:30' || $hora > '22:00') {

                        throw new Exception('La fecha u hora seleccionada ya no es válida.');

                    }

                    // Comprobar que el servicio siga existiendo
                    $buscarServicio = $conn->prepare(
                        'SELECT id FROM servicios WHERE id = ? LIMIT 1'
                    );

                    $buscarServicio->bind_param('i', $servicio_id);
                    $buscarServicio->execute();

                    $servicioExiste = $buscarServicio->get_result()->fetch_assoc();
                    $buscarServicio->close();

                    if (!$servicioExiste) {
                        throw new Exception('El servicio seleccionado ya no está disponible.');
                    }

                    // Comprobar nuevamente que el horario esté libre
                    $check = $conn->prepare(
                        'SELECT id FROM citas
                         WHERE fecha = ? AND hora = ?
                         LIMIT 1'
                    );

                    $check->bind_param('ss', $fecha, $hora);
                    $check->execute();

                    $ocupada = $check->get_result()->fetch_assoc();
                    $check->close();

                    if ($ocupada) {

                        throw new Exception(
                            'Esa fecha y hora ya están ocupadas. Regresa y selecciona otro horario.'
                        );

                    }

                    // Guardar cliente y cita en una transacción
                    $conn->begin_transaction();

                    $correoGuardar = ($correo !== '') ? $correo : null;

                    $insertarCliente = $conn->prepare(
                        'INSERT INTO clientes
                         (nombre, telefono, correo, descripcion)
                         VALUES (?, ?, ?, ?)'
                    );

                    $insertarCliente->bind_param(
                        'ssss',
                        $nombre,
                        $tel,
                        $correoGuardar,
                        $descripcion
                    );

                    $insertarCliente->execute();

                    $cliente_id = $conn->insert_id;
                    $insertarCliente->close();

                    $insertarCita = $conn->prepare(
                        'INSERT INTO citas
                         (cliente_id, servicio_id, fecha, hora)
                         VALUES (?, ?, ?, ?)'
                    );

                    $insertarCita->bind_param(
                        'iiss',
                        $cliente_id,
                        $servicio_id,
                        $fecha,
                        $hora
                    );

                    $insertarCita->execute();
                    $insertarCita->close();

                    $conn->commit();

                    // Limpiar datos pendientes
                    unset($_SESSION['cita_pendiente']);

                    // Evitar que se repita el registro al actualizar
                    $_SESSION['token_cita'] = bin2hex(random_bytes(32));

                    header('Location: agenda_cliente.php?guardada=1');
                    exit;

                } catch (Throwable $e) {

                    if ($conn->errno || $conn->error) {
                        try {
                            $conn->rollback();
                        } catch (Throwable $rollbackError) {
                            // No realizar otra acción.
                        }
                    }

                    $errorMsg = $e->getMessage();

                    // Mantener la pantalla de revisión para corregir o intentar nuevamente
                    $mostrarRevision = true;
                }
            }
        }
    }
}

// Recuperar datos pendientes si el cliente vuelve a la página
if (
    !$mostrarRevision &&
    $_SERVER['REQUEST_METHOD'] !== 'POST' &&
    !empty($_SESSION['cita_pendiente'])
) {
    $mostrarRevision = true;
}

// Consultar servicio para mostrarlo en la revisión
$nombreServicio = '';

if ($mostrarRevision && !empty($_SESSION['cita_pendiente'])) {

    $idServicio = (int)$_SESSION['cita_pendiente']['servicio_id'];

    $consultaServicio = $conn->prepare(
        'SELECT nombre FROM servicios WHERE id = ? LIMIT 1'
    );

    $consultaServicio->bind_param('i', $idServicio);
    $consultaServicio->execute();

    $resultadoServicio = $consultaServicio->get_result()->fetch_assoc();

    if ($resultadoServicio) {
        $nombreServicio = $resultadoServicio['nombre'];
    }

    $consultaServicio->close();
}

// Recuperar datos de la revisión para mostrarlos
if ($mostrarRevision && !empty($_SESSION['cita_pendiente'])) {

    $datosRevision = $_SESSION['cita_pendiente'];

    $nombre = $datosRevision['nombre'];
    $tel = $datosRevision['telefono'];
    $correo = $datosRevision['correo'];
    $servicio_id = $datosRevision['servicio_id'];
    $fecha = $datosRevision['fecha'];
    $hora = $datosRevision['hora'];
    $descripcion = $datosRevision['descripcion'];
}

// Consultar citas ocupadas para el calendario
$ocupadas = [];

$q = $conn->query('SELECT fecha, hora FROM citas');

while ($r = $q->fetch_assoc()) {
    $ocupadas[] = $r;
}

$jsonOcupadas = json_encode(
    $ocupadas,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
);
?>

<!DOCTYPE html>
<html lang="es">

<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Agenda Cliente</title>

<style>

* {
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #e0f7fa;
    color: #333;
    padding: 20px;
    display: flex;
    justify-content: center;
}

.card {
    background: white;
    width: 450px;
    max-width: 100%;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 4px 14px rgba(0,0,0,0.18);
    margin-top: 40px;
    margin-bottom: 30px;
}

h2 {
    color: #00796b;
    text-align: center;
    margin-bottom: 20px;
}

h3 {
    color: #00796b;
    text-align: center;
}

input, select, textarea {
    padding: 9px;
    margin: 8px 0;
    border-radius: 6px;
    border: 1px solid #ccc;
    width: 100%;
    font-size: 16px;
}

textarea {
    resize: vertical;
    font-family: Arial, sans-serif;
}

button {
    padding: 10px 12px;
    border-radius: 6px;
    border: none;
    cursor: pointer;
    background: #4db6ac;
    color: white;
    font-size: 16px;
    width: 100%;
    margin-top: 10px;
}

button:hover {
    background: #00897b;
}

p {
    font-weight: bold;
    margin-top: 5px;
    text-align: center;
}

.error {
    color: #c62828;
    background: #ffebee;
    padding: 10px;
    border-radius: 7px;
}

.exito {
    color: #2e7d32;
    background: #e8f5e9;
    padding: 10px;
    border-radius: 7px;
}

#calModal {
    display: none;
    position: fixed;
    left: 50%;
    top: 50%;
    transform: translate(-50%,-50%);
    z-index: 9999;
    background: white;
    border-radius: 12px;
    box-shadow: 0 6px 24px rgba(0,0,0,0.25);
    padding: 15px;
    width: 360px;
    max-width: 95%;
}

#calHeader {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 10px;
}

#calHeader button {
    background: #4db6ac;
    color: white;
    border: none;
    padding: 6px 12px;
    border-radius: 6px;
    cursor: pointer;
    width: auto;
}

.calendario table {
    width: 100%;
    text-align: center;
    border-collapse: collapse;
}

.calendario th {
    padding: 6px;
    background: #4db6ac;
    color: white;
    border-radius: 4px;
}

.calendario td {
    padding: 7px;
    cursor: pointer;
    border-radius: 6px;
}

.ocupado {
    background: #ff5252;
    color: white;
}

.disponible {
    background: #81c784;
    color: white;
}

#leyenda {
    display: flex;
    gap: 12px;
    align-items: center;
    margin-top: 10px;
    font-size: 14px;
}

.ley-item {
    display: flex;
    gap: 6px;
    align-items: center;
}

.sw {
    width: 16px;
    height: 16px;
    border-radius: 4px;
    display: inline-block;
}

#overlay {
    display: none;
    position: fixed;
    left: 0;
    top: 0;
    right: 0;
    bottom: 0;
    background: rgba(0,0,0,0.35);
    z-index: 9998;
}

.fecha-hora {
    display: flex;
    gap: 10px;
    align-items: center;
    margin-top: 10px;
}

.fecha-hora button {
    width: 55px;
    flex-shrink: 0;
}

.revision {
    background: #f1fbfa;
    border: 1px solid #b2dfdb;
    border-radius: 10px;
    padding: 16px;
    margin-top: 15px;
}

.dato {
    border-bottom: 1px solid #cce8e5;
    padding: 10px 0;
    overflow-wrap: anywhere;
}

.dato:last-child {
    border-bottom: none;
}

.dato strong {
    display: block;
    color: #00796b;
    margin-bottom: 5px;
}

.confirmacion {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    margin-top: 18px;
    font-size: 14px;
    line-height: 1.5;
    font-weight: normal;
    text-align: left;
}

.confirmacion input {
    width: 18px;
    height: 18px;
    margin: 2px 0 0;
    flex-shrink: 0;
}

.btn-editar {
    background: #78909c;
}

.btn-editar:hover {
    background: #546e7a;
}

@media(max-width: 480px) {
    body {
        padding: 10px;
    }

    .card {
        padding: 18px;
    }
}

</style>
</head>

<body>

<div style="position:fixed;top:12px;left:12px;z-index:10000;">

    <a href="index.php"
    style="display:inline-block;background:#ffffff;color:#00796b;text-decoration:none;padding:9px 13px;border-radius:7px;box-shadow:0 2px 8px #0002;font-weight:bold;">
        ← Inicio
    </a>

    <?php if (($_SESSION['rol'] ?? '') === 'administrador'): ?>

        <a href="inicio.php"
        style="display:inline-block;background:#ffffff;color:#00796b;text-decoration:none;padding:9px 13px;border-radius:7px;box-shadow:0 2px 8px #0002;font-weight:bold;">
            Panel administrador
        </a>

    <?php endif; ?>

</div>

<div class="card">

<h2>Papelería y Mercería Lety</h2>

<?php if ($successMsg): ?>

    <p class="exito mensaje">
        <?= h($successMsg) ?>
    </p>

<?php endif; ?>

<?php if ($errorMsg): ?>

    <p class="error mensaje">
        <?= h($errorMsg) ?>
    </p>

<?php endif; ?>


<?php if ($mostrarRevision && !empty($_SESSION['cita_pendiente'])): ?>

    <!-- PANTALLA DE REVISIÓN -->

    <h3>Revisa tu información</h3>

    <p style="font-weight:normal;line-height:1.5;">
        Antes de confirmar tu cita, verifica que todos tus datos sean correctos.
    </p>

    <div class="revision">

        <div class="dato">
            <strong>Nombre completo</strong>
            <?= h($nombre) ?>
        </div>

        <div class="dato">
            <strong>Teléfono</strong>
            <?= h($tel) ?>
        </div>

        <div class="dato">
            <strong>Correo electrónico</strong>
            <?= $correo !== '' ? h($correo) : 'No proporcionado' ?>
        </div>

        <div class="dato">
            <strong>Servicio</strong>
            <?= h($nombreServicio ?: 'Servicio no disponible') ?>
        </div>

        <div class="dato">
            <strong>Fecha</strong>
            <?= h(date('d/m/Y', strtotime($fecha))) ?>
        </div>

        <div class="dato">
            <strong>Hora</strong>
            <?= h(date('h:i A', strtotime($hora))) ?>
        </div>

        <div class="dato">
            <strong>Especificaciones</strong>
            <?= $descripcion !== '' ? nl2br(h($descripcion)) : 'Sin especificaciones' ?>
        </div>

    </div>

    <form method="POST">

        <input type="hidden" name="token"
        value="<?= h($_SESSION['token_cita']) ?>">

        <label class="confirmacion">

            <input type="checkbox" name="confirmacion" value="1" required>

            <span>
                Confirmo que he leído y revisado la información de mi cita y que todos mis datos son correctos.
            </span>

        </label>

        <button type="submit" name="accion" value="confirmar">
            Confirmar cita
        </button>

    </form>

    <form method="POST">

        <input type="hidden" name="token"
        value="<?= h($_SESSION['token_cita']) ?>">

        <button type="submit" name="accion" value="editar" class="btn-editar">
            ← Regresar y corregir información
        </button>

    </form>


<?php else: ?>

    <!-- FORMULARIO ORIGINAL DEL CLIENTE -->

    <form method="POST" id="formCita">

        <input type="hidden" name="token"
        value="<?= h($_SESSION['token_cita']) ?>">

        <input
            type="text"
            id="nombre"
            name="nombre"
            placeholder="Nombre completo"
            maxlength="150"
            required
            value="<?= h($nombre) ?>"
        >

        <input
            type="text"
            name="telefono"
            placeholder="Teléfono"
            maxlength="30"
            required
            value="<?= h($tel) ?>"
        >

        <input
            type="email"
            name="correo"
            placeholder="Correo (opcional)"
            value="<?= h($correo) ?>"
        >

        <label>Servicios:</label>

        <select name="servicio_id" required>

            <option value="">Selecciona un servicio</option>

            <?php
            $prods = $conn->query("SELECT * FROM servicios ORDER BY nombre ASC");

            while ($p = $prods->fetch_assoc()) {

                $sel = ((int)$servicio_id === (int)$p['id']) ? 'selected' : '';

                echo '<option value="' . (int)$p['id'] . '" ' . $sel . '>'
                    . h($p['nombre'])
                    . '</option>';
            }
            ?>

        </select>

        <div class="fecha-hora">

            <input
                type="text"
                id="fecha"
                name="fecha"
                placeholder="Selecciona la fecha >"
                readonly
                required
                value="<?= h($fecha) ?>"
            >

            <button type="button" id="btnAbrir">📅</button>

        </div>

        <select id="hora" name="hora" required>

            <option value="">Selecciona una hora</option>

            <?php

            $inicio = strtotime("07:30");
            $fin = strtotime("22:00");

            for ($t = $inicio; $t <= $fin; $t += 1800) {

                $horaOpcion = date("H:i", $t);

                $seleccionada = ($hora === $horaOpcion) ? 'selected' : '';

                echo "<option value='" . h($horaOpcion) . "' $seleccionada>"
                    . date("h:i A", $t)
                    . "</option>";
            }

            ?>

        </select>

        <textarea
            name="descripcion"
            placeholder="Especificaciones"
            rows="3"
        ><?= h($descripcion) ?></textarea>

        <button type="submit" name="accion" value="revisar">
            Continuar y revisar cita
        </button>

    </form>

<?php endif; ?>

</div>


<!-- CALENDARIO -->

<div id="overlay"></div>

<div id="calModal">

    <div id="calHeader">

        <button type="button" id="prevMonth">&lt;</button>

        <div id="calTitle"></div>

        <button type="button" id="nextMonth">&gt;</button>

    </div>

    <div class="calendario" id="calBody"></div>

    <div id="leyenda">

        <div class="ley-item">
            <span class="sw" style="background:#81c784"></span>
            Disponible
        </div>

        <div class="ley-item">
            <span class="sw" style="background:#ff5252"></span>
            Ocupado
        </div>

    </div>

    <button type="button" id="btnCerrar"
    style="background:#f44336;margin-top:10px;">
        Cerrar
    </button>

</div>


<script>

const citasOcupadas = <?= $jsonOcupadas ?: '[]' ?>;

citasOcupadas.forEach(c => {
    if (c.hora) c.hora = c.hora.slice(0,5);
});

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

function renderCalendar(year, month) {

    calTitle.textContent = new Date(year, month).toLocaleString(
        'es-ES',
        { month: 'long', year: 'numeric' }
    );

    const firstDayWeek = new Date(year, month, 1).getDay();

    const offset = (firstDayWeek === 0) ? 6 : firstDayWeek - 1;

    const daysInMonth = new Date(year, month + 1, 0).getDate();

    let html = '<table><thead><tr><th>L</th><th>M</th><th>Mi</th><th>J</th><th>V</th><th>S</th><th>D</th></tr></thead><tbody><tr>';

    for (let i = 0; i < offset; i++) {
        html += '<td></td>';
    }

    const horaSel = selectHora.value;

    for (let d = 1; d <= daysInMonth; d++) {

        const fechaISO =
            `${year}-${String(month + 1).padStart(2, '0')}-${String(d).padStart(2, '0')}`;

        const diaDate = new Date(year, month, d);

        const pasado = diaDate < new Date(
            today.getFullYear(),
            today.getMonth(),
            today.getDate()
        );

        const ocupado = citasOcupadas.some(c =>
            c.fecha === fechaISO && c.hora === horaSel
        );

        let clase = '';

        if (!pasado) {
            clase = ocupado ? 'ocupado' : 'disponible';
        }

        html += `<td class="${clase}" data-fecha="${fechaISO}">${d}</td>`;

        if ((offset + d) % 7 === 0) {
            html += '</tr><tr>';
        }
    }

    html += '</tr></tbody></table>';

    calBody.innerHTML = html;

    calBody.querySelectorAll('td.disponible, td.ocupado').forEach(td => {

        td.addEventListener('click', () => {

            if (!td.classList.contains('ocupado')) {

                inputFecha.value = td.getAttribute('data-fecha');

                overlay.style.display = 'none';
                calModal.style.display = 'none';

            }

        });

    });

}

if (btnAbrir) {

    btnAbrir.addEventListener('click', () => {

        overlay.style.display = 'block';
        calModal.style.display = 'block';

        renderCalendar(viewYear, viewMonth);

    });

}

overlay.addEventListener('click', () => {

    overlay.style.display = 'none';
    calModal.style.display = 'none';

});

document.getElementById('btnCerrar').addEventListener('click', () => {

    overlay.style.display = 'none';
    calModal.style.display = 'none';

});

prevBtn.addEventListener('click', () => {

    let y = viewYear;
    let m = viewMonth - 1;

    if (m < 0) {
        m = 11;
        y--;
    }

    if (y < today.getFullYear() || (y === today.getFullYear() && m < today.getMonth())) {
        return;
    }

    viewYear = y;
    viewMonth = m;

    renderCalendar(viewYear, viewMonth);

});

nextBtn.addEventListener('click', () => {

    let y = viewYear;
    let m = viewMonth + 1;

    if (m > 11) {
        m = 0;
        y++;
    }

    viewYear = y;
    viewMonth = m;

    renderCalendar(viewYear, viewMonth);

});

// Actualizar calendario al cambiar la hora
selectHora.addEventListener('change', () => {
    renderCalendar(viewYear, viewMonth);
});

// Validación del nombre: impedir números
const inputNombre = document.getElementById('nombre');

if (inputNombre) {

    inputNombre.addEventListener('keypress', function(e) {

        if (/[0-9]/.test(String.fromCharCode(e.which))) {
            e.preventDefault();
        }

    });

    inputNombre.addEventListener('paste', function(e) {

        if (/\d/.test((e.clipboardData || window.clipboardData).getData('text'))) {
            e.preventDefault();
        }

    });

}

// Ocultar mensajes después de 3 segundos
setTimeout(() => {

    document.querySelectorAll('.mensaje').forEach(m => {
        m.style.display = 'none';
    });

}, 3000);

</script>

</body>
</html>

<?php
$conn->close();
?>
