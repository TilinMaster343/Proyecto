<?php
session_start();
// ESTA LÍNEA ES LA MAGIA QUE ARREGLA LOS ROMBOS NEGROS Y LOS EMOJIS ()
header('Content-Type: text/html; charset=utf-8'); 

if (!isset($_SESSION['IdUsuario'])) {
    header("Location: Login.php");
    exit();
}

include("Config/FitNotesDB.php");
$db = conectarDB();
$idUsuario = $_SESSION['IdUsuario'];

// Obtener datos del usuario
$queryUsr = $db->query("SELECT NombreUsuario, ApellidoUsuario, FechaNacimiento FROM usuario WHERE IdUsuario = $idUsuario");
$usuario = $queryUsr ? $queryUsr->fetch_assoc() : null;

$nombreCompleto = $usuario ? $usuario['NombreUsuario'] . " " . $usuario['ApellidoUsuario'] : "Usuario";
$edad = "Edad no definida";
if ($usuario && !empty($usuario['FechaNacimiento'])) {
    $nacimiento = new DateTime($usuario['FechaNacimiento']);
    $hoy = new DateTime();
    $edad = $hoy->diff($nacimiento)->y . " años";
}

// Obtener últimas medidas corporales
$queryMedidas = $db->query("SELECT Altura, Peso, Pecho, Cintura, Brazo, Piernas FROM medidascorporales WHERE IdUsuario = $idUsuario ORDER BY FechaMedicion DESC LIMIT 1");
$medidas = $queryMedidas && $queryMedidas->num_rows > 0 ? $queryMedidas->fetch_assoc() : [
    'Altura' => 0, 'Peso' => 0, 'Pecho' => 0, 'Cintura' => 0, 'Brazo' => 0, 'Piernas' => 0
];

// Calcular cambio de peso este mes (opcional, reutilizando lógica de stats)
$pesoActual = $medidas['Peso'];
$pesoMesAnterior = $pesoActual;
$resPesoAnt = $db->query("SELECT Peso FROM medidascorporales WHERE IdUsuario = $idUsuario AND FechaMedicion <= DATE_SUB(CURDATE(), INTERVAL 30 DAY) ORDER BY FechaMedicion DESC LIMIT 1");
if ($resPesoAnt && $resPesoAnt->num_rows > 0) {
    $pesoMesAnterior = $resPesoAnt->fetch_assoc()['Peso'];
} else {
    $resPesoAnt = $db->query("SELECT Peso FROM medidascorporales WHERE IdUsuario = $idUsuario ORDER BY FechaMedicion ASC LIMIT 1");
    if ($resPesoAnt && $resPesoAnt->num_rows > 0) {
        $pesoMesAnterior = $resPesoAnt->fetch_assoc()['Peso'];
    }
}
$cambioPeso = $pesoActual - $pesoMesAnterior;
$textoCambioPeso = "";
if ($cambioPeso != 0) {
    $signo = $cambioPeso > 0 ? "+" : "";
    $textoCambioPeso = $signo . $cambioPeso . "kg este mes";
} else {
    $textoCambioPeso = "Sin cambios";
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <title>FITNOTES - Mi Perfil</title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <link rel="stylesheet" type="text/css" href="style/style.css">
</head>
<body style="padding-bottom: 80px;">
    <style>
        .input-stepper-row { display:flex; justify-content:space-between; align-items:center; background:rgba(255,255,255,0.05); padding:10px 15px; border-radius:12px; margin-bottom:10px; }
        .input-stepper-row label { font-size:14px; font-weight:500; color:var(--text-white); }
        .stepper-group { display:flex; align-items:center; gap:10px; }
        .stepper-group button { background:var(--blue); color:white; border:none; border-radius:8px; width:36px; height:36px; font-size:20px; display:flex; align-items:center; justify-content:center; cursor:pointer; }
        .stepper-group input { width:60px; text-align:center; background:transparent; border:none; color:white; font-size:18px; font-weight:600; padding:0; -moz-appearance: textfield; }
        .stepper-group input::-webkit-outer-spin-button, .stepper-group input::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }
    </style>

    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
        <div class="bienvenida" style="margin-bottom:0;">
            <h1 style="font-size: 24px;">Mi Perfil</h1>
            Datos Personales y Métricas
        </div>
        <div style="display:flex; gap:10px; align-items:center;">
            <button class="btn-blue-sm" style="width:auto; padding:8px 15px; border-radius:12px; font-size:13px;" onclick="abrirModalMedidas()">✏️ Editar Medidas</button>
            <a href="logout.php" style="color:#ef4444; font-size:13px; text-decoration:none; margin-left:5px; background:rgba(239,68,68,0.1); padding:8px 12px; border-radius:12px;" title="Cerrar Sesión">
                Cerrar Sesión
            </a>
        </div>
    </div>

    <!-- TARJETA PERFIL AZUL -->
    <div class="perfil-card-blue">
        <div class="perfil-avatar">👤</div>
        <div class="perfil-nombre"><?php echo htmlspecialchars($nombreCompleto); ?></div>
        <div class="perfil-edad"><?php echo $edad; ?></div>
    </div>

    <!-- TARJETA LOCKER VERDE -->
    <div class="perfil-card-locker">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;">
            <span style="font-weight:600; font-size:16px;">🔐 Locker de Hoy</span>
            <button class="btn-blue-sm" style="width:auto; padding:6px 12px; border-radius:8px; font-size:13px;" onclick="abrirModalLocker()">Cambiar</button>
        </div>
        <div class="locker-box-green">
            <div style="font-size:13px; margin-bottom:5px;">Número de Locker</div>
            <div id="lockerDisplay" style="font-size:42px; font-weight:800; margin-bottom:5px;">#--</div>
            <div style="font-size:12px; opacity:0.9;">Toca "Cambiar" si está ocupado</div>
        </div>
    </div>

    <!-- MÉTRICAS BÁSICAS -->
    <div class="perfil-section">
        <div style="display:flex; align-items:center; gap:8px; margin-bottom:15px; font-weight:600; font-size:16px;">
            <span>📈</span> Métricas Corporales
        </div>
        <div style="display:flex; gap:10px;">
            <div class="metrica-box">
                <div style="font-size:12px; color:var(--text-gray); margin-bottom:5px;">⚖️ Peso</div>
                <div style="font-size:22px; font-weight:600; margin-bottom:5px;"><?php echo $medidas['Peso']; ?> kg</div>
                <div class="txt-verde" style="font-size:11px;"><?php echo $textoCambioPeso; ?></div>
            </div>
            <div class="metrica-box">
                <div style="font-size:12px; color:var(--text-gray); margin-bottom:5px;">📏 Altura</div>
                <div style="font-size:22px; font-weight:600; margin-bottom:5px;"><?php echo $medidas['Altura']; ?> cm</div>
                <div style="font-size:11px; color:var(--text-gray);">Fijo</div>
            </div>
        </div>
    </div>

    <!-- MEDIDAS DETALLADAS -->
    <div class="perfil-section">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;">
            <span style="font-weight:600; font-size:16px;">Medidas Corporales</span>
            <span style="font-size:12px; color:var(--text-gray);">En cm</span>
        </div>
        
        <div style="display:grid; grid-template-columns: 1fr 1fr; gap:10px;">
            <div class="metrica-box" style="text-align:center; padding:15px;">
                <div style="font-size:24px; margin-bottom:5px;">💪</div>
                <div style="font-size:12px; color:var(--text-gray); margin-bottom:5px;">Pecho</div>
                <div style="font-size:18px; font-weight:600;"><?php echo $medidas['Pecho']; ?></div>
            </div>
            <div class="metrica-box" style="text-align:center; padding:15px;">
                <div style="font-size:24px; margin-bottom:5px;">⚡</div>
                <div style="font-size:12px; color:var(--text-gray); margin-bottom:5px;">Cintura</div>
                <div style="font-size:18px; font-weight:600;"><?php echo $medidas['Cintura']; ?></div>
            </div>
            <div class="metrica-box" style="text-align:center; padding:15px;">
                <div style="font-size:24px; margin-bottom:5px;">🦾</div>
                <div style="font-size:12px; color:var(--text-gray); margin-bottom:5px;">Brazos</div>
                <div style="font-size:18px; font-weight:600;"><?php echo $medidas['Brazo']; ?></div>
            </div>
            <div class="metrica-box" style="text-align:center; padding:15px;">
                <div style="font-size:24px; margin-bottom:5px;">🦿</div>
                <div style="font-size:12px; color:var(--text-gray); margin-bottom:5px;">Piernas</div>
                <div style="font-size:18px; font-weight:600;"><?php echo $medidas['Piernas']; ?></div>
            </div>
        </div>
    </div>

    <!-- AGUA CUADRÍCULA -->
    <div class="perfil-section">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;">
            <div style="font-weight:600; font-size:16px; display:flex; align-items:center; gap:8px;">
                <span style="color:var(--blue);">💧</span> Consumo de Agua Hoy
            </div>
            <span style="font-size:12px; color:var(--blue);">+250ml</span>
        </div>

        <div style="display:flex; justify-content:space-between; margin-bottom:5px; font-size:12px;">
            <span id="aguaTexto">0L / 3L</span>
            <span id="aguaPctTexto" style="font-weight:600;">0%</span>
        </div>
        <div class="barra-bg" style="margin-bottom:15px;"><div id="aguaBarraPerfil" class="barra-fill fill-blue" style="width: 0%;"></div></div>

        <div class="agua-grid">
            <div class="gota-box" onclick="toggleGota(1)" id="gota-1">💧</div>
            <div class="gota-box" onclick="toggleGota(2)" id="gota-2">💧</div>
            <div class="gota-box" onclick="toggleGota(3)" id="gota-3">💧</div>
            <div class="gota-box" onclick="toggleGota(4)" id="gota-4">💧</div>
            <div class="gota-box" onclick="toggleGota(5)" id="gota-5">💧</div>
            <div class="gota-box" onclick="toggleGota(6)" id="gota-6">💧</div>
            <div class="gota-box" onclick="toggleGota(7)" id="gota-7">💧</div>
            <div class="gota-box" onclick="toggleGota(8)" id="gota-8">💧</div>
            <div class="gota-box" onclick="toggleGota(9)" id="gota-9">💧</div>
            <div class="gota-box" onclick="toggleGota(10)" id="gota-10">💧</div>
            <div class="gota-box" onclick="toggleGota(11)" id="gota-11">💧</div>
            <div class="gota-box" onclick="toggleGota(12)" id="gota-12">💧</div>
        </div>
    </div>

    <!-- BOTTOM NAV -->
    <nav class="bottom-nav">
        <a href="index.php" class="nav-item"><span class="icon">🏠</span><span class="text">Inicio</span></a>
        <a href="entrenamiento.php" class="nav-item"><span class="icon">🏋️</span><span class="text">Entreno</span></a>
        <a href="horario.php" class="nav-item"><span class="icon">📅</span><span class="text">Horario</span></a>
        <a href="stats.php" class="nav-item"><span class="icon">📈</span><span class="text">Stats</span></a>
        <a href="perfil.php" class="nav-item active"><span class="icon">👤</span><span class="text">Perfil</span></a>
    </nav>

    <!-- MODAL LOCKER -->
    <div id="modalOverlay" class="modal-overlay" style="display:none;" onclick="cerrarModales()"></div>
    <div id="modalLockerPerfil" class="modal-box" style="display:none; padding:30px 20px;">
        <div style="text-align:center; margin-bottom:20px;">
            <div style="width:60px; height:60px; border-radius:50%; background-color:rgba(22, 163, 74, 0.1); color:var(--green); font-size:24px; display:flex; align-items:center; justify-content:center; margin:0 auto 15px auto;">
                🔐
            </div>
            <h3 style="font-size:20px; margin-bottom:5px;">Cambiar Locker</h3>
            <p style="font-size:13px; color:var(--text-gray);">Ingresa el número del locker disponible</p>
        </div>
        
        <div style="text-align:center; margin-bottom:20px;">
            <p style="font-size:12px; color:var(--text-gray); margin-bottom:5px;">Número de Locker</p>
            <input type="number" id="inputLockerRapido" class="custom-input" style="text-align:center; font-size:24px; font-weight:600; padding:15px;" placeholder="42">
        </div>

        <div style="display:grid; grid-template-columns: repeat(3, 1fr); gap:10px; margin-bottom:20px;">
            <div class="grid-btn" style="padding:10px; font-size:14px; font-weight:normal;" onclick="setLockerInput(15)">#15</div>
            <div class="grid-btn" style="padding:10px; font-size:14px; font-weight:normal;" onclick="setLockerInput(23)">#23</div>
            <div class="grid-btn" style="padding:10px; font-size:14px; font-weight:normal;" onclick="setLockerInput(34)">#34</div>
            <div class="grid-btn" style="padding:10px; font-size:14px; font-weight:normal;" onclick="setLockerInput(42)">#42</div>
            <div class="grid-btn" style="padding:10px; font-size:14px; font-weight:normal;" onclick="setLockerInput(56)">#56</div>
            <div class="grid-btn" style="padding:10px; font-size:14px; font-weight:normal;" onclick="setLockerInput(67)">#67</div>
        </div>

        <div style="display:flex; gap:10px;">
            <button class="btn-agregar-serie" style="margin-top:0; border-radius:12px;" onclick="cerrarModales()">Cancelar</button>
            <button class="btn-finalizar-verde" style="padding:15px;" onclick="guardarLockerPerfil()">✓ Confirmar</button>
        </div>
    </div>

    <!-- MODAL MEDIDAS CORPORALES -->
    <div id="modalMedidas" class="modal-box modal-bottom" style="display:none; padding:30px 20px;">
        <div style="display:flex; justify-content:space-between; margin-bottom: 20px;">
            <div>
                <h3 style="font-size:20px; margin-bottom:5px;">⚖️ Actualizar Medidas</h3>
                <p style="font-size:13px; color:var(--text-gray);">Ingresa tus medidas en kg y cm</p>
            </div>
            <span style="font-size: 20px; cursor: pointer; color: var(--text-gray);" onclick="cerrarModales()">✕</span>
        </div>
        
        <form action="api_perfil.php" method="POST" id="formMedidas">
            <input type="hidden" name="action" value="save_medidas">
            <div style="margin-bottom:20px;">
                <div class="input-stepper-row">
                    <label>Peso (kg)</label>
                    <div class="stepper-group">
                        <button type="button" onclick="stepVal('peso', -0.5)">-</button>
                        <input type="number" step="any" name="peso" id="val_peso" value="<?php echo $medidas['Peso']; ?>" required min="0" max="999">
                        <button type="button" onclick="stepVal('peso', 0.5)">+</button>
                    </div>
                </div>
                <div class="input-stepper-row">
                    <label>Altura (cm)</label>
                    <div class="stepper-group">
                        <button type="button" onclick="stepVal('altura', -1)">-</button>
                        <input type="number" step="any" name="altura" id="val_altura" value="<?php echo $medidas['Altura']; ?>" required min="0" max="300">
                        <button type="button" onclick="stepVal('altura', 1)">+</button>
                    </div>
                </div>
                <div class="input-stepper-row">
                    <label>Pecho (cm)</label>
                    <div class="stepper-group">
                        <button type="button" onclick="stepVal('pecho', -0.5)">-</button>
                        <input type="number" step="any" name="pecho" id="val_pecho" value="<?php echo $medidas['Pecho']; ?>" min="0" max="999">
                        <button type="button" onclick="stepVal('pecho', 0.5)">+</button>
                    </div>
                </div>
                <div class="input-stepper-row">
                    <label>Cintura (cm)</label>
                    <div class="stepper-group">
                        <button type="button" onclick="stepVal('cintura', -0.5)">-</button>
                        <input type="number" step="any" name="cintura" id="val_cintura" value="<?php echo $medidas['Cintura']; ?>" min="0" max="999">
                        <button type="button" onclick="stepVal('cintura', 0.5)">+</button>
                    </div>
                </div>
                <div class="input-stepper-row">
                    <label>Brazo (cm)</label>
                    <div class="stepper-group">
                        <button type="button" onclick="stepVal('brazo', -0.5)">-</button>
                        <input type="number" step="any" name="brazo" id="val_brazo" value="<?php echo $medidas['Brazo']; ?>" min="0" max="999">
                        <button type="button" onclick="stepVal('brazo', 0.5)">+</button>
                    </div>
                </div>
                <div class="input-stepper-row">
                    <label>Piernas (cm)</label>
                    <div class="stepper-group">
                        <button type="button" onclick="stepVal('piernas', -0.5)">-</button>
                        <input type="number" step="any" name="piernas" id="val_piernas" value="<?php echo $medidas['Piernas']; ?>" min="0" max="999">
                        <button type="button" onclick="stepVal('piernas', 0.5)">+</button>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn-finalizar-verde" style="padding:15px; width:100%; border:none;">✓ Guardar Medidas</button>
        </form>
    </div>

    <script>
        const userId = "<?php echo $idUsuario; ?>";
        const fechaHoy = "<?php echo date('Y-m-d'); ?>";

        document.addEventListener("DOMContentLoaded", function() {
            // Check fecha
            let fechaAgua = localStorage.getItem("fechaAgua_" + userId);
            if (fechaAgua !== fechaHoy) {
                localStorage.setItem("fechaAgua_" + userId, fechaHoy);
                localStorage.setItem("litrosAgua_" + userId, "0");
            }

            actualizarUILocker();
            actualizarUIAgua();
        });

        // --- LOCKER ---
        function actualizarUILocker() {
            let locker = localStorage.getItem("numeroLocker_" + userId);
            if (locker && locker.trim() !== "") {
                document.getElementById("lockerDisplay").innerText = "#" + locker;
            } else {
                document.getElementById("lockerDisplay").innerText = "---";
            }
        }

        function abrirModalLocker() {
            document.getElementById('modalOverlay').style.display = 'block';
            document.getElementById('modalLockerPerfil').style.display = 'block';
            document.getElementById('inputLockerRapido').value = localStorage.getItem("numeroLocker_" + userId) || "";
        }

        function abrirModalMedidas() {
            document.getElementById('modalOverlay').style.display = 'block';
            document.getElementById('modalMedidas').style.display = 'block';
        }

        function cerrarModales() {
            document.getElementById('modalOverlay').style.display = 'none';
            document.getElementById('modalLockerPerfil').style.display = 'none';
            document.getElementById('modalMedidas').style.display = 'none';
        }

        function setLockerInput(num) {
            document.getElementById('inputLockerRapido').value = num;
        }

        function guardarLockerPerfil() {
            let val = document.getElementById('inputLockerRapido').value;
            localStorage.setItem("numeroLocker_" + userId, val);
            actualizarUILocker();
            cerrarModales();
        }

        // --- AGUA ---
        function actualizarUIAgua() {
            let litros = parseFloat(localStorage.getItem("litrosAgua_" + userId) || 0);
            document.getElementById("aguaTexto").innerText = litros.toFixed(1) + "L / 3L";
            
            let pct = Math.min(100, (litros / 3) * 100);
            document.getElementById("aguaPctTexto").innerText = Math.round(pct) + "%";
            document.getElementById("aguaBarraPerfil").style.width = pct + "%";

            // Actualizar gotas
            let numGotas = Math.floor(litros / 0.25);
            for(let i = 1; i <= 12; i++) {
                let gota = document.getElementById("gota-" + i);
                if (i <= numGotas) {
                    gota.classList.add("activa");
                } else {
                    gota.classList.remove("activa");
                }
            }
        }

        function toggleGota(i) {
            // Si hace click en la gota 'i', fijamos el total de agua a i * 0.25
            let nuevosLitros = i * 0.25;
            
            // Si vuelve a hacer click en la misma gota que representa el máximo actual, se desmarca
            let litrosActuales = parseFloat(localStorage.getItem("litrosAgua_" + userId) || 0);
            if (litrosActuales === nuevosLitros) {
                nuevosLitros = (i - 1) * 0.25;
            }
            
            localStorage.setItem("litrosAgua_" + userId, nuevosLitros);
            actualizarUIAgua();
        }

        function stepVal(id, amount) {
            let input = document.getElementById('val_' + id);
            if (input) {
                let current = parseFloat(input.value) || 0;
                let next = current + amount;
                if (next < 0) next = 0;
                input.value = Number.isInteger(amount) ? Math.round(next) : next.toFixed(1);
            }
        }

    </script>
</body>
</html>