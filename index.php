<?php
session_start();
if (!isset($_SESSION['IdUsuario'])) {
    header("Location: Login.php");
    exit();
}

include("Config/FitNotesDB.php");
$db = conectarDB();
$idUsuario = $_SESSION['IdUsuario'];

// 1. Obtener Nombre del usuario
$stmtUsu = $db->prepare("SELECT NombreUsuario, PesoMeta FROM usuario WHERE IdUsuario = ?");
$stmtUsu->bind_param("i", $idUsuario);
$stmtUsu->execute();
$userData = $stmtUsu->get_result()->fetch_assoc();
$stmtUsu->close();

$nombreUsuario = $userData['NombreUsuario'] ?? 'Atleta';
$pesoMeta = $userData['PesoMeta'];

// Obtener rutinas de hoy
$dias_es = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
$meses_es = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
$fechaDisplay = $dias_es[date('w')] . ", " . date('d') . " de " . $meses_es[date('n') - 1];
$fechaHoyYMD = date('Y-m-d');

// 2. Obtener Duración de sesión de hoy y calcular calorías
$stmtSesHoy = $db->prepare("SELECT DuracionMinutos, CaloriasQuemadas FROM sesion WHERE IdUsuario = ? AND DATE(FechaSesion) = ?");
$stmtSesHoy->bind_param("is", $idUsuario, $fechaHoyYMD);
$stmtSesHoy->execute();
$querySesionHoy = $stmtSesHoy->get_result();

$tiempoSesionTotal = 0;
$caloriasQuemadas = 0;
if ($querySesionHoy && $querySesionHoy->num_rows > 0) {
    while($row = $querySesionHoy->fetch_assoc()) {
        $tiempoSesionTotal += (int)$row['DuracionMinutos'];
        $caloriasQuemadas += (float)($row['CaloriasQuemadas'] ?? 0);
    }
}
$stmtSesHoy->close();

// 2.5. Obtener si hay rutina para HOY
$diaSemanaHoy = date('N');
$stmtRut = $db->prepare("SELECT IdSesion, NombreSesion FROM sesion WHERE IdUsuario = ? AND (FechaSesion = ? OR (FechaSesion IS NULL AND DiaSemana = ?)) ORDER BY FechaSesion DESC LIMIT 1");
$stmtRut->bind_param("isi", $idUsuario, $fechaHoyYMD, $diaSemanaHoy);
$stmtRut->execute();
$queryRutina = $stmtRut->get_result();

$idSesionReciente = null;
$nombreRutinaReciente = null;

if ($queryRutina && $queryRutina->num_rows > 0) {
    $rutinaRow = $queryRutina->fetch_assoc();
    $idSesionReciente = $rutinaRow['IdSesion'];
    $nombreRutinaReciente = $rutinaRow['NombreSesion'];
}
$stmtRut->close();

// 3. Rutina (Ejercicios y Series)
$ejerciciosHoy = [];
if ($idSesionReciente) {
    $sqlEjercicios = "
        SELECT e.IdEjercicio, e.NombreEjercicio, MAX(s.PesoEjercicio) as MaxPeso, COUNT(s.IdSerie) as NumSeries
        FROM sesionejercicio se
        JOIN ejercicio e ON se.IdEjercicio = e.IdEjercicio
        LEFT JOIN serie s ON s.IdSesionEjercicio = se.IdSesionEjercicio
        WHERE se.IdSesion = ?
        GROUP BY e.IdEjercicio, e.NombreEjercicio
    ";
    $stmtEjHoy = $db->prepare($sqlEjercicios);
    $stmtEjHoy->bind_param("i", $idSesionReciente);
    $stmtEjHoy->execute();
    $resEjercicios = $stmtEjHoy->get_result();
    
    if ($resEjercicios) {
        $sqlAnterior = "
            SELECT MAX(s.PesoEjercicio) as MaxPesoAnt
            FROM sesionejercicio se
            JOIN serie s ON s.IdSesionEjercicio = se.IdSesionEjercicio
            JOIN sesion ses ON ses.IdSesion = se.IdSesion
            WHERE se.IdEjercicio = ? AND ses.IdUsuario = ? AND ses.IdSesion < ?
            GROUP BY ses.IdSesion
            ORDER BY ses.FechaSesion DESC, ses.IdSesion DESC
            LIMIT 1
        ";
        $stmtAnt = $db->prepare($sqlAnterior);
        
        while($ex = $resEjercicios->fetch_assoc()) {
            $idEj = $ex['IdEjercicio'];
            
            $stmtAnt->bind_param("iii", $idEj, $idUsuario, $idSesionReciente);
            $stmtAnt->execute();
            $resAnt = $stmtAnt->get_result();
            
            $maxAnt = 0;
            if ($resAnt && $resAnt->num_rows > 0) {
                $maxAnt = $resAnt->fetch_assoc()['MaxPesoAnt'];
            }
            $ex['MaxPesoAnterior'] = $maxAnt;
            $ejerciciosHoy[] = $ex;
        }
        $stmtAnt->close();
    }
    $stmtEjHoy->close();
}

// 4. Progreso Semanal
$inicioSemana = date('Y-m-d', strtotime('monday this week')) . ' 00:00:00';
$finSemana = date('Y-m-d', strtotime('sunday this week')) . ' 23:59:59';
$sqlDiasEntrenados = "SELECT COUNT(DISTINCT DATE(FechaSesion)) as Dias FROM sesion WHERE IdUsuario = ? AND FechaSesion BETWEEN ? AND ?";
$stmtDias = $db->prepare($sqlDiasEntrenados);
$stmtDias->bind_param("iss", $idUsuario, $inicioSemana, $finSemana);
$stmtDias->execute();
$resDias = $stmtDias->get_result();
$diasEntrenados = $resDias ? $resDias->fetch_assoc()['Dias'] : 0;
$stmtDias->close();

$metaDias = 5; 
$porcentajeDias = min(100, ($diasEntrenados / $metaDias) * 100);

// Meta de Peso
$porcentajePeso = 0;
$sqlPesos = "SELECT Peso FROM medidascorporales WHERE IdUsuario = ? ORDER BY FechaMedicion ASC";
$stmtPesos = $db->prepare($sqlPesos);
$stmtPesos->bind_param("i", $idUsuario);
$stmtPesos->execute();
$resPesos = $stmtPesos->get_result();

if ($resPesos && $resPesos->num_rows > 0 && $pesoMeta) {
    $pesosArray = [];
    while($row = $resPesos->fetch_assoc()) {
        $pesosArray[] = $row['Peso'];
    }
    $pesoInicial = $pesosArray[0];
    $pesoActual = end($pesosArray);
    
    if ($pesoInicial != $pesoMeta) {
        $porcentajePeso = (($pesoInicial - $pesoActual) / ($pesoInicial - $pesoMeta)) * 100;
        $porcentajePeso = max(0, min(100, $porcentajePeso)); 
    } else {
        $porcentajePeso = 100;
    }
}
$stmtPesos->close();
?>
<!DOCTYPE html>
<html>
<head>
    <title>FITNOTES - Panel Principal</title>
    <meta charset="UTF-8">
    <link rel="stylesheet" type="text/css" href="style/style.css">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
</head>
<body>

    <div class="bienvenida">
        <h1>Hola, <?php echo htmlspecialchars($nombreUsuario); ?> 💪</h1>
        <?php echo $fechaDisplay; ?>
    </div>
        
    <div class="estadisticas">
        
        <div class="cuadroAgua" onclick="registrarAgua()" style="cursor: pointer;"> 
            <span><p>💧 Agua Hoy</p></span>
            <span id="aguaValor">0 / 3L</span>
            <span style="margin-top: 5px;">
                <div class="barra-base-agua">
                    <div class="barra-progreso-agua" id="aguaBarra" style="width:0%;"></div>
                </div>
            </span>
        </div>

        <div class="cuadroCalorias">
            <span><p>🔥 Calorías</p></span>
            <span><?php echo round($caloriasQuemadas); ?> kcal</span>
            <span>Esta sesión</span>
        </div>
        
        <div class="cuadroTiempo">
            <span><p>⏱️ Tiempo</p></span>
            <span><?php echo $tiempoSesionTotal; ?> min</span>
            <span>Duración</span>
        </div>

        <div class="cuadroLocker" onclick="cambiarLocker()">
            <span><p>🎯 Locker</p></span>
            <span id="lockerValor">##</span>
            <span>Toca para cambiar</span>
        </div>

    </div>
    
    <?php if (!$idSesionReciente): ?>
        <div class="claseRutina empty-state text-center">
            <h3 style="margin-bottom: 10px; color: var(--text-white);">Aún no tienes una rutina hoy</h3>
            <p style="color: var(--text-gray); font-size: 14px; margin-bottom: 20px;">¡Dirígete al horario para agregar ejercicios al día de hoy y empezar a darle con todo!</p>
            <a href="horario.php" class="boton" style="margin-top:0;">Crear Rutina</a>
        </div>
    <?php else: ?>
        <div class="claseRutina">
            <span class="rutina-titulo"><?php echo htmlspecialchars($nombreRutinaReciente); ?></span>
            <span class="rutina-dia">Tu rutina actual</span>
            
            <div class="contador-ejercicios"><?php echo count($ejerciciosHoy); ?> ejercicios</div>

            <?php 
            $maxMostrar = 3;
            $mostrados = 0;
            foreach($ejerciciosHoy as $ex): 
                if ($mostrados >= $maxMostrar) break;
                
                $clasePorcentaje = "txt-gris";
                $textoPorcentaje = "Sin cambios";
                if ($ex['MaxPesoAnterior'] > 0) {
                    $diff = $ex['MaxPeso'] - $ex['MaxPesoAnterior'];
                    $pct = ($diff / $ex['MaxPesoAnterior']) * 100;
                    if ($pct > 0) {
                        $clasePorcentaje = "txt-verde";
                        $textoPorcentaje = "+" . round($pct) . "% vs anterior";
                    } elseif ($pct < 0) {
                        $clasePorcentaje = "txt-rojo";
                        $textoPorcentaje = round($pct) . "% vs anterior";
                    }
                }
            ?>
                <div class="ejercicio-item">
                    <div class="ej-info">
                        <span class="ej-nombre"><?php echo htmlspecialchars($ex['NombreEjercicio']); ?></span>
                        <span class="ej-detalle"><?php echo $ex['NumSeries']; ?> series • <?php echo $ex['MaxPeso']; ?>kg</span>
                    </div>
                    <div class="ej-rendimiento <?php echo $clasePorcentaje; ?>">
                        <?php echo $textoPorcentaje; ?>
                    </div>
                </div>
            <?php 
                $mostrados++;
            endforeach; 
            ?>

            <?php if (count($ejerciciosHoy) > $maxMostrar): ?>
                <div class="mas-ejercicios">+ <?php echo count($ejerciciosHoy) - $maxMostrar; ?> ejercicio(s) más</div>
            <?php endif; ?>

            <a href="entrenamiento.php" class="boton"><span class="icon-btn">🏋️</span> Comenzar Entrenamiento</a>
        </div>
    <?php endif; ?>
    
    <div class="progresoSemanal">
        <p>Progreso Semanal 🏆</p>
        
        <?php if ($diasEntrenados == 0 && $porcentajePeso == 0): ?>
            <div style="font-size: 13px; color: var(--text-gray); margin-bottom: 15px;">Establece tus metas y registra tus entrenamientos para ver tu progreso.</div>
        <?php endif; ?>

        <div class="barra-container">
            <div class="barra-header">
                <span>Entrenamientos</span>
                <span><?php echo $diasEntrenados; ?>/<?php echo $metaDias; ?></span>
            </div>
            <div class="barra-bg"><div class="barra-fill fill-blue" style="width: <?php echo $porcentajeDias; ?>%;"></div></div>
        </div>

        <div class="barra-container" style="margin-top: 15px;">
            <div class="barra-header">
                <span>Meta de Peso</span>
                <span><?php echo round($porcentajePeso); ?>%</span>
            </div>
            <div class="barra-bg"><div class="barra-fill fill-green" style="width: <?php echo $porcentajePeso; ?>%;"></div></div>
        </div>
    </div>


    <nav class="bottom-nav">
        <a href="index.php" class="nav-item active">
            <span class="icon">🏠</span>
            <span class="text">Inicio</span>
        </a>
        <a href="entrenamiento.php" class="nav-item">
            <span class="icon">🏋️</span>
            <span class="text">Entreno</span>
        </a>
        <a href="horario.php" class="nav-item">
            <span class="icon">📅</span>
            <span class="text">Horario</span>
        </a>
        <a href="stats.php" class="nav-item">
            <span class="icon">📈</span>
            <span class="text">Stats</span>
        </a>
        <a href="perfil.php" class="nav-item">
            <span class="icon">👤</span>
            <span class="text">Perfil</span>
        </a>
    </nav>

    <!-- Modales para Agua y Locker (Ocultos por defecto) -->
    <div id="modalOverlay" class="modal-overlay" style="display:none;" onclick="cerrarModal()"></div>
    
    <div id="modalAgua" class="modal-box" style="display:none;">
        <h3>Registrar Agua</h3>
        <p>¿Cuántos litros has tomado hoy?</p>
        <input type="number" step="0.1" id="inputAgua" class="input-form" placeholder="Ej: 1.5">
        <button onclick="guardarAgua()" class="btn-enviar">Guardar</button>
    </div>

    <div id="modalLocker" class="modal-box" style="display:none; padding:30px 20px;">
        <div style="text-align:center; margin-bottom:20px;">
            <div style="width:60px; height:60px; border-radius:50%; background-color:rgba(22, 163, 74, 0.1); color:var(--green); font-size:24px; display:flex; align-items:center; justify-content:center; margin:0 auto 15px auto;">
                🔓
            </div>
            <h3 style="font-size:20px; margin-bottom:5px;">Cambiar Locker</h3>
            <p style="font-size:13px; color:var(--text-gray);">Ingresa el número del locker disponible</p>
        </div>
        
        <div style="text-align:center; margin-bottom:20px;">
            <p style="font-size:12px; color:var(--text-gray); margin-bottom:5px;">Número de Locker</p>
            <input type="number" id="inputLocker" class="custom-input" style="text-align:center; font-size:24px; font-weight:600; padding:15px;" placeholder="42">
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
            <button class="btn-agregar-serie" style="margin-top:0; border-radius:12px;" onclick="cerrarModal()">Cancelar</button>
            <button class="btn-finalizar-verde" style="padding:15px;" onclick="guardarLocker()">✓ Confirmar</button>
        </div>
    </div>

    <script>
    document.addEventListener("DOMContentLoaded", function() {
        const fechaHoy = "<?php echo date('Y-m-d'); ?>";
        const userId = "<?php echo $idUsuario; ?>";
        
        let fechaAgua = localStorage.getItem("fechaAgua_" + userId);
        if (fechaAgua !== fechaHoy) {
            localStorage.setItem("fechaAgua_" + userId, fechaHoy);
            localStorage.setItem("litrosAgua_" + userId, "0");
        }
        actualizarUIAgua();
        actualizarUILocker();
    });

    function actualizarUIAgua() {
        const userId = "<?php echo $idUsuario; ?>";
        let litros = parseFloat(localStorage.getItem("litrosAgua_" + userId) || 0);
        document.getElementById("aguaValor").innerText = litros.toFixed(1) + " / 3L";
        let pct = Math.min(100, (litros / 3) * 100);
        document.getElementById("aguaBarra").style.width = pct + "%";
    }

    function actualizarUILocker() {
        const userId = "<?php echo $idUsuario; ?>";
        let locker = localStorage.getItem("numeroLocker_" + userId);
        if (locker && locker.trim() !== "") {
            document.getElementById("lockerValor").innerText = "#" + locker;
        } else {
            document.getElementById("lockerValor").innerText = "Sin asignar";
        }
    }

    function registrarAgua() {
        const userId = "<?php echo $idUsuario; ?>";
        document.getElementById("modalOverlay").style.display = "block";
        document.getElementById("modalAgua").style.display = "block";
        document.getElementById("inputAgua").value = localStorage.getItem("litrosAgua_" + userId) || "";
        document.getElementById("inputAgua").focus();
    }

    function guardarAgua() {
        const userId = "<?php echo $idUsuario; ?>";
        let val = parseFloat(document.getElementById("inputAgua").value);
        if(!isNaN(val) && val >= 0) {
            localStorage.setItem("litrosAgua_" + userId, val);
            actualizarUIAgua();
        }
        cerrarModal();
    }

    function cambiarLocker() {
        const userId = "<?php echo $idUsuario; ?>";
        document.getElementById("modalOverlay").style.display = "block";
        document.getElementById("modalLocker").style.display = "block";
        document.getElementById("inputLocker").value = localStorage.getItem("numeroLocker_" + userId) || "";
        document.getElementById("inputLocker").focus();
    }

    function guardarLocker() {
        const userId = "<?php echo $idUsuario; ?>";
        let val = document.getElementById("inputLocker").value;
        localStorage.setItem("numeroLocker_" + userId, val);
        actualizarUILocker();
        cerrarModal();
    }

    function setLockerInput(num) {
        document.getElementById('inputLocker').value = num;
    }

    function cerrarModal() {
        document.getElementById("modalOverlay").style.display = "none";
        document.getElementById("modalAgua").style.display = "none";
        document.getElementById("modalLocker").style.display = "none";
    }
    </script>

</body>
</html>