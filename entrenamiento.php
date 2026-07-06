<?php
session_start();
if (!isset($_SESSION['IdUsuario'])) {
    header("Location: Login.php");
    exit();
}

include("Config/FitNotesDB.php");
$db = conectarDB();
$idUsuario = $_SESSION['IdUsuario'];

$ejIndex = isset($_GET['ej']) ? (int)$_GET['ej'] : 0;

// 1. Obtener la sesión de hoy
$fechaHoy = date('Y-m-d');
$diaSemanaHoy = date('N'); // 1 (for Monday) through 7 (for Sunday)

// Primero buscar si ya existe una sesión especifica para hoy
$stmtHoy = $db->prepare("SELECT * FROM sesion WHERE IdUsuario = ? AND FechaSesion = ? LIMIT 1");
$stmtHoy->bind_param("is", $idUsuario, $fechaHoy);
$stmtHoy->execute();
$querySesion = $stmtHoy->get_result();

if (!$querySesion || $querySesion->num_rows == 0) {
    // No hay sesión para hoy. Buscar si existe una PLANTILLA para este día de la semana.
    $stmtPlantilla = $db->prepare("SELECT * FROM sesion WHERE IdUsuario = ? AND FechaSesion IS NULL AND DiaSemana = ? LIMIT 1");
    $stmtPlantilla->bind_param("ii", $idUsuario, $diaSemanaHoy);
    $stmtPlantilla->execute();
    $queryPlantilla = $stmtPlantilla->get_result();
    
    if ($queryPlantilla && $queryPlantilla->num_rows > 0) {
        // Encontramos plantilla, VAMOS A CLONARLA para hoy
        $plantilla = $queryPlantilla->fetch_assoc();
        $idPlantilla = $plantilla['IdSesion'];
        $nombrePlantilla = $plantilla['NombreSesion'];
        $duracion = 60;
        
        $stmtIns = $db->prepare("INSERT INTO sesion (NombreSesion, FechaSesion, IdUsuario, DuracionMinutos, DiaSemana) VALUES (?, ?, ?, ?, ?)");
        $stmtIns->bind_param("ssiii", $nombrePlantilla, $fechaHoy, $idUsuario, $duracion, $diaSemanaHoy);
        $stmtIns->execute();
        $nuevoIdSesion = $stmtIns->insert_id;
        $stmtIns->close();
        
        // Clonar los ejercicios
        $stmtClonEjs = $db->prepare("INSERT INTO sesionejercicio (IdSesion, IdEjercicio) SELECT ?, IdEjercicio FROM sesionejercicio WHERE IdSesion = ?");
        $stmtClonEjs->bind_param("ii", $nuevoIdSesion, $idPlantilla);
        $stmtClonEjs->execute();
        $stmtClonEjs->close();
        
        // Volver a buscar la sesión recién creada
        $stmtNuevaSes = $db->prepare("SELECT * FROM sesion WHERE IdSesion = ? LIMIT 1");
        $stmtNuevaSes->bind_param("i", $nuevoIdSesion);
        $stmtNuevaSes->execute();
        $querySesion = $stmtNuevaSes->get_result();
        // Cerramos el primer statement
        $stmtHoy->close();
    }
    $stmtPlantilla->close();
} else {
    // Si ya había sesión, cerramos el statement
    $stmtHoy->close();
}

// Ahora sí, obtenemos la sesión activa de hoy si existe (o fue recién clonada)
if (isset($querySesion) && $querySesion && $querySesion->num_rows > 0) {
    $sesion = $querySesion->fetch_assoc();
    $idSesion = $sesion['IdSesion'];
    $nombreSesion = $sesion['NombreSesion'];
    
    // Obtener ejercicios
    $stmtEjs = $db->prepare("SELECT se.IdSesionEjercicio, e.IdEjercicio, e.NombreEjercicio FROM sesionejercicio se JOIN ejercicio e ON se.IdEjercicio = e.IdEjercicio WHERE se.IdSesion = ? ORDER BY se.IdSesionEjercicio ASC");
    $stmtEjs->bind_param("i", $idSesion);
    $stmtEjs->execute();
    $queryEjs = $stmtEjs->get_result();
    
    $ejercicios = [];
    while($row = $queryEjs->fetch_assoc()) {
        $ejercicios[] = $row;
    }
    $stmtEjs->close();
} else {
    $ejercicios = [];
    $nombreSesion = "Descanso (No hay rutina)";
    $idSesion = 0;
}

$numEjercicios = count($ejercicios);
if ($ejIndex >= $numEjercicios) {
    $ejIndex = 0; // fallback if out of bounds
}

$ejercicioActual = $ejercicios[$ejIndex] ?? null;
$nombreEjercicioActual = $ejercicioActual['NombreEjercicio'] ?? 'No hay ejercicios';
$idEjercicioActual = $ejercicioActual['IdEjercicio'] ?? 0;
$idSesionEjercicioActual = $ejercicioActual['IdSesionEjercicio'] ?? 0;

// Obtener historial del ejercicio actual
$historialTexto = "Sin historial";
$ultimoPeso = "0kg";
$seriesHistorial = [];
if ($idEjercicioActual > 0) {
    // Última sesión de este ejercicio
    $stmtUltima = $db->prepare("
        SELECT ses.IdSesion, ses.FechaSesion, se.IdSesionEjercicio
        FROM sesionejercicio se 
        JOIN sesion ses ON se.IdSesion = ses.IdSesion 
        WHERE se.IdEjercicio = ? AND ses.IdUsuario = ? AND ses.IdSesion < ?
        ORDER BY ses.FechaSesion DESC, ses.IdSesion DESC LIMIT 1
    ");
    $stmtUltima->bind_param("iii", $idEjercicioActual, $idUsuario, $idSesion);
    $stmtUltima->execute();
    $queryUltimaSesion = $stmtUltima->get_result();
    
    if ($queryUltimaSesion && $queryUltimaSesion->num_rows > 0) {
        $histSesion = $queryUltimaSesion->fetch_assoc();
        $idHistSesEj = $histSesion['IdSesionEjercicio'];
        $historialTexto = "Hace " . round((time() - strtotime($histSesion['FechaSesion'])) / (60 * 60 * 24)) . " días";
        
        // Cargar series de ese día
        $stmtSeriesHist = $db->prepare("SELECT Repeticiones, PesoEjercicio FROM serie WHERE IdSesionEjercicio = ? ORDER BY IdSerie ASC");
        $stmtSeriesHist->bind_param("i", $idHistSesEj);
        $stmtSeriesHist->execute();
        $querySeriesHist = $stmtSeriesHist->get_result();
        
        while($sh = $querySeriesHist->fetch_assoc()){
            $seriesHistorial[] = $sh;
            $ultimoPeso = $sh['PesoEjercicio'] . "kg";
        }
        $stmtSeriesHist->close();
    }
    $stmtUltima->close();
}

// Cargar series guardadas hoy para este ejercicio (por si recarga la página)
$seriesHoy = [];
if ($idSesionEjercicioActual > 0) {
    $stmtSeriesHoy = $db->prepare("SELECT Repeticiones, PesoEjercicio FROM serie WHERE IdSesionEjercicio = ? ORDER BY IdSerie ASC");
    $stmtSeriesHoy->bind_param("i", $idSesionEjercicioActual);
    $stmtSeriesHoy->execute();
    $qSeriesHoy = $stmtSeriesHoy->get_result();
    while($sh = $qSeriesHoy->fetch_assoc()){
        $seriesHoy[] = $sh;
    }
    $stmtSeriesHoy->close();
}
$seriesCompletadasHoy = count($seriesHoy);

?>
<!DOCTYPE html>
<html>
<head>
    <title>FITNOTES - Entrenamiento</title>
    <meta charset="UTF-8">
    <link rel="stylesheet" type="text/css" href="style/style.css">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <style>
        .custom-input { background:rgba(255,255,255,0.1); border:1px solid rgba(255,255,255,0.2); color:white; padding:12px; border-radius:12px; width:100%; box-sizing:border-box; margin-bottom:10px; }
        .grid-series { display:grid; grid-template-columns: repeat(4, 1fr); gap:10px; margin-bottom:15px; }
        .grid-btn { background:var(--bg-dark); color:white; padding:15px 0; border-radius:12px; text-align:center; font-weight:600; cursor:pointer; }
        .grid-btn.active { background:var(--blue); }
        .btn-blue-sm { background:var(--blue); color:white; padding:12px; border-radius:12px; cursor:pointer; border:none; width:100%; font-weight:600; }
        .hist-row { display:flex; justify-content:space-between; padding:10px 0; border-bottom:1px solid rgba(255,255,255,0.1); }
        .hist-row:last-child { border-bottom:none; }
    </style>
</head>
<body style="padding-bottom: 80px;">

    <div class="bienvenida" style="margin-bottom: 20px;">
        <h1 style="font-size: 24px;">Sesión de Entrenamiento</h1>
        <?php echo $nombreSesion; ?> - <?php echo $numEjercicios; ?> ejercicios
    </div>

    <!-- Tarjeta Principal del Ejercicio -->
    <div class="entreno-card-main">
        <div style="background: linear-gradient(to bottom, rgba(0,0,0,0.2), rgba(0,0,0,0.8)); border-radius: 16px; padding: 20px; height: 100%; display: flex; flex-direction: column; justify-content: flex-end;">
            <h2 style="font-size: 24px; margin-bottom: 5px; color: var(--text-white);"><?php echo htmlspecialchars($nombreEjercicioActual); ?></h2>
            <p style="color: var(--text-gray); font-size: 13px; margin-bottom: 20px;">Respaldo ajustado</p>
            
            <div style="display: flex; gap: 10px; margin-bottom: 15px;">
                <div class="entreno-subcard">
                    <span style="font-size:12px; color:var(--text-gray);">Series</span>
                    <span style="font-size:18px; color:var(--blue); font-weight:600;"><span id="lblCompletadasTop"><?php echo $seriesCompletadasHoy; ?></span>/<span id="lblTotalSeries">4</span></span>
                </div>
                <div class="entreno-subcard">
                    <span style="font-size:12px; color:var(--text-gray);">Tipo</span>
                    <span style="font-size:16px; color:var(--text-white); font-weight:600;">RIR 3</span>
                </div>
                <div class="entreno-subcard">
                    <span style="font-size:12px; color:var(--text-gray);">Último</span>
                    <span style="font-size:16px; color:var(--text-white); font-weight:600;"><?php echo $ultimoPeso; ?></span>
                </div>
            </div>

            <button class="btn-configurar" onclick="abrirConfigSeries()">⚙️ Configurar Series (<span id="btnLblTotalSeries">4</span>)</button>
        </div>
    </div>

    <!-- Tarjeta Morada (Historial) -->
    <div class="entreno-card-purple" <?php if(empty($seriesHistorial)) echo 'style="opacity:0.7;"'; ?>>
        <div style="display:flex; justify-content:space-between; margin-bottom: 15px;">
            <span style="font-weight:600; font-size:16px;"><?php echo empty($seriesHistorial) ? 'Historial' : '⏱ Última Vez'; ?> - <?php echo htmlspecialchars($nombreEjercicioActual); ?></span>
            <?php if(!empty($seriesHistorial)): ?>
                <span onclick="abrirVerTodo()" style="background:rgba(255,255,255,0.2); padding: 4px 12px; border-radius:12px; font-size:12px; cursor:pointer;">Ver Todo</span>
            <?php endif; ?>
        </div>
        
        <?php if(empty($seriesHistorial)): ?>
            <p style="font-size:14px;">No hay historial registrado. ¡Completa tu primera sesión!</p>
        <?php else: ?>
            <div style="display:flex; align-items:center; gap: 8px; margin-bottom: 15px; font-size:14px;">
                <span>📅</span> <?php echo $historialTexto; ?>
            </div>
            <div style="background:rgba(255,255,255,0.1); padding: 15px; border-radius: 12px;">
                <div style="font-size:13px; font-weight:600; margin-bottom: 4px;">Usa estos pesos como referencia</div>
                <div style="font-size:12px; opacity:0.8;">+20 reps = Sube el peso</div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Tarjeta Descanso -->
    <div class="entreno-card-descanso">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
            <span style="font-weight:600; font-size:16px;">Descanso</span>
            <span style="cursor:pointer;" onclick="editarTiempoDescanso()">⚙️ Configurar Tiempo</span>
        </div>
        <div id="displayTiempo" style="font-size:48px; font-family:monospace; text-align:center; color:rgba(255,255,255,0.4); margin-bottom:5px; font-weight:700;">
            02:00
        </div>
        <div style="text-align:center; color:var(--text-gray); font-size:12px; margin-bottom:15px;">Listo para la próxima serie</div>
        <div style="display:flex; gap:10px;">
            <button class="btn-iniciar-descanso" id="btnDescanso" onclick="toggleDescanso()">▶ Iniciar</button>
            <button class="btn-reset-descanso" onclick="resetDescanso()">🔄</button>
        </div>
    </div>

    <!-- Registro de Series -->
    <div class="entreno-card-series">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 15px;">
            <span style="font-size:16px; font-weight:600;">Registro de Series</span>
            <span style="font-size:12px; color:var(--text-gray);"><span id="lblCompletadas">0</span> completadas</span>
        </div>

        <div id="listaSeries">
            <!-- Renderizado dinámico en JS -->
        </div>

        <button class="btn-agregar-serie" onclick="agregarFilaSerie()" style="margin-top: 15px;">+ Agregar Serie</button>
    </div>

    <!-- Botones Inferiores -->
    <div style="display:flex; gap:10px; margin-top:20px;">
        <button class="btn-finalizar-verde" onclick="window.location.href='entrenamiento.php?ej=<?php echo $ejIndex + 1; ?>'">→ Finalizar y Siguiente</button>
        <button class="btn-cambiar-morado" onclick="abrirCambiarEjercicio()">🏋️ Cambiar Ejercicio</button>
    </div>

    <!-- BOTTOM NAV -->
    <nav class="bottom-nav">
        <a href="index.php" class="nav-item"><span class="icon">🏠</span><span class="text">Inicio</span></a>
        <a href="entrenamiento.php" class="nav-item active"><span class="icon">🏋️</span><span class="text">Entreno</span></a>
        <a href="horario.php" class="nav-item"><span class="icon">📅</span><span class="text">Horario</span></a>
        <a href="stats.php" class="nav-item"><span class="icon">📈</span><span class="text">Stats</span></a>
        <a href="perfil.php" class="nav-item"><span class="icon">👤</span><span class="text">Perfil</span></a>
    </nav>

    <!-- MODAL CONFIGURAR SERIES -->
    <div id="modalOverlay" class="modal-overlay" style="display:none;" onclick="cerrarModales()"></div>
    
    <div id="modalConfigSeries" class="modal-box modal-bottom" style="display:none;">
        <div style="display:flex; justify-content:center; align-items:center; margin-bottom: 20px; position:relative;">
            <div style="text-align:center;">
                <span style="font-size: 30px; color:var(--blue);">⚙️</span>
                <h3>¿Cuántas Series?</h3>
                <p style="font-size:13px; color:var(--text-gray); margin-bottom:0;">Selecciona el total de series para este ejercicio</p>
            </div>
            <span style="position:absolute; right:0; top:0; font-size: 20px; cursor:pointer; color:var(--text-gray);" onclick="cerrarModales()">✕</span>
        </div>
        
        <div class="grid-series" id="gridSeriesOpciones">
            <div class="grid-btn" onclick="selectSeries(3)">3</div>
            <div class="grid-btn active" onclick="selectSeries(4)">4</div>
            <div class="grid-btn" onclick="selectSeries(5)">5</div>
            <div class="grid-btn" onclick="selectSeries(6)">6</div>
            <div class="grid-btn" onclick="selectSeries(8)">8</div>
            <div class="grid-btn" onclick="selectSeries(10)">10</div>
            <div class="grid-btn" onclick="selectSeries(12)">12</div>
            <div class="grid-btn" onclick="selectSeries(15)">15</div>
        </div>

        <p style="font-size: 13px; color: var(--text-gray); text-align:center; margin-bottom:10px;">O ingresa un número personalizado</p>
        <div style="display:flex; gap:10px; margin-bottom:20px;">
            <input type="number" id="inputSeriesPersonalizado" class="custom-input" placeholder="Ej: 7" style="margin-bottom:0;">
            <button class="btn-blue-sm" style="width:80px;" onclick="aplicarSeriesPersonalizadas()">OK</button>
        </div>
        <button class="btn-agregar-serie" onclick="cerrarModales()">Cancelar</button>
    </div>

    <!-- MODAL VER TODO (HISTORIAL) -->
    <div id="modalVerTodo" class="modal-box modal-bottom" style="display:none;">
        <div style="display:flex; justify-content:space-between; margin-bottom: 20px;">
            <div>
                <h3>Historial Completo</h3>
                <p style="margin-bottom:0; color:var(--text-gray);"><?php echo htmlspecialchars($nombreEjercicioActual); ?></p>
            </div>
            <span style="font-size: 20px; cursor: pointer; color: var(--text-gray);" onclick="cerrarModales()">✕</span>
        </div>
        
        <?php if(empty($seriesHistorial)): ?>
            <div style="text-align:center; padding: 40px 0;">
                <p style="color:var(--text-gray); font-size:16px;">No hay historial registrado</p>
                <p style="color:var(--text-gray); font-size:14px;">¡Completa tu primera sesión!</p>
            </div>
        <?php else: ?>
            <div style="max-height: 250px; overflow-y:auto;">
                <?php foreach($seriesHistorial as $idx => $sh): ?>
                    <div class="hist-row">
                        <span>Serie <?php echo $idx+1; ?></span>
                        <span style="font-weight:600; color:var(--blue);"><?php echo $sh['Repeticiones']; ?> reps @ <?php echo $sh['PesoEjercicio']; ?>kg</span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- MODAL CAMBIAR EJERCICIO -->
    <div id="modalCambiarEjer" class="modal-box modal-bottom" style="display:none;">
        <div style="display:flex; justify-content:space-between; margin-bottom: 20px;">
            <div>
                <h3>Cambiar Ejercicio</h3>
                <p style="margin-bottom:0; color:var(--text-gray);">Ejercicios de la sesión actual</p>
            </div>
            <span style="font-size: 20px; cursor: pointer; color: var(--text-gray);" onclick="cerrarModales()">✕</span>
        </div>
        
        <div class="orden-ejercicios">
            <?php foreach($ejercicios as $idx => $ej): ?>
                <div class="ej-edit-row" onclick="window.location.href='entrenamiento.php?ej=<?php echo $idx; ?>'" style="cursor:pointer; <?php if($idx==$ejIndex) echo 'border:1px solid var(--blue);'; ?>">
                    <span class="ej-numero"><?php echo $idx+1; ?></span>
                    <span style="flex:1;"><?php echo htmlspecialchars($ej['NombreEjercicio']); ?></span>
                    <span style="color:var(--text-gray);">Saltar ></span>
                </div>
            <?php endforeach; ?>
        </div>
    </div>


    <!-- MODAL CONFIGURAR TIEMPO -->
    <div id="modalConfigTiempo" class="modal-box modal-bottom" style="display:none; padding:30px 20px;">
        <div style="display:flex; justify-content:space-between; margin-bottom: 20px;">
            <div>
                <h3>⏳ Configurar Descanso</h3>
                <p style="margin-bottom:0; color:var(--text-gray);">Formato MM:SS</p>
            </div>
            <span style="font-size: 20px; cursor: pointer; color: var(--text-gray);" onclick="cerrarModales()">✕</span>
        </div>
        <div style="text-align:center; margin-bottom:20px;">
            <input type="text" id="inputTiempo" class="custom-input" style="text-align:center; font-size:24px; font-weight:600; padding:15px;" placeholder="01:30">
        </div>
        <button class="btn-finalizar-verde" style="padding:15px;" onclick="guardarConfigTiempo()">✓ Confirmar</button>
    </div>

    <!-- MODAL REGISTRAR SERIE -->
    <div id="modalRegistrarSerie" class="modal-box modal-bottom" style="display:none; padding:30px 20px;">
        <div style="display:flex; justify-content:space-between; margin-bottom: 20px;">
            <div>
                <h3>📝 Registrar Serie</h3>
                <p style="margin-bottom:0; color:var(--text-gray);">Anota tu progreso</p>
            </div>
            <span style="font-size: 20px; cursor: pointer; color: var(--text-gray);" onclick="cerrarModales()">✕</span>
        </div>
        <div style="display:flex; gap:15px; margin-bottom:20px;">
            <div style="flex:1; text-align:center;">
                <label style="font-size:12px; color:var(--text-gray);">Repeticiones</label>
                <input type="number" id="inputReps" class="custom-input" style="text-align:center; font-size:24px; font-weight:600; padding:15px;" placeholder="10">
            </div>
            <div style="flex:1; text-align:center;">
                <label style="font-size:12px; color:var(--text-gray);">Peso (kg)</label>
                <input type="number" step="0.5" id="inputPeso" class="custom-input" style="text-align:center; font-size:24px; font-weight:600; padding:15px;" placeholder="0">
            </div>
        </div>
        <button class="btn-finalizar-verde" style="padding:15px;" onclick="guardarRegistrarSerie()">✓ Guardar</button>
    </div>

    <script>
        const userIdEntreno = "<?php echo $idUsuario; ?>";
        let tiempoDescansoSegundos = parseInt(localStorage.getItem('userRestTime_' + userIdEntreno)) || 120; // Default 2 mins o el guardado
        let tiempoRestante = tiempoDescansoSegundos; 
        let intervaloDescanso = null;
        let totalSeries = 4;
        let completadas = <?php echo $seriesCompletadasHoy; ?>;
        const idSesionEjercicioActual = <?php echo $idSesionEjercicioActual; ?>;

        // Render inicial de series
        function renderSeries() {
            let container = document.getElementById('listaSeries');
            container.innerHTML = '';
            for(let i=1; i<=totalSeries; i++) {
                if (i <= completadas) {
                    container.innerHTML += `
                        <div class="serie-row">
                            <div class="serie-num" style="background:var(--green);">✓</div>
                            <div class="serie-estado" style="color:var(--text-white);">Completada</div>
                        </div>
                    `;
                } else if (i === completadas + 1) {
                    container.innerHTML += `
                        <div class="serie-row activa" id="serie-${i}">
                            <div class="serie-num">${i}</div>
                            <div class="serie-estado">Serie actual</div>
                            <button class="btn-registrar" onclick="registrarSerie(${i})">Registrar ></button>
                        </div>
                    `;
                } else {
                    container.innerHTML += `
                        <div class="serie-row" id="serie-${i}">
                            <div class="serie-num">${i}</div>
                            <div class="serie-estado">Pendiente</div>
                        </div>
                    `;
                }
            }
            document.getElementById('lblCompletadas').innerText = completadas;
            document.getElementById('lblCompletadasTop').innerText = completadas;
            document.getElementById('lblTotalSeries').innerText = totalSeries;
            document.getElementById('btnLblTotalSeries').innerText = totalSeries;
        }

        function agregarFilaSerie() {
            totalSeries++;
            renderSeries();
        }

        // ================= TEMPORIZADOR =================
        function formatearTiempo(segundos) {
            let m = Math.floor(segundos / 60);
            let s = segundos % 60;
            if(m < 10) m = "0" + m;
            if(s < 10) s = "0" + s;
            return m + ":" + s;
        }

        function actualizarDisplay() {
            document.getElementById('displayTiempo').innerText = formatearTiempo(tiempoRestante);
            if(tiempoRestante > 0) {
                document.getElementById('displayTiempo').style.color = "var(--text-white)";
            } else {
                document.getElementById('displayTiempo').style.color = "rgba(255,255,255,0.4)";
            }
        }

        function toggleDescanso() {
            let btn = document.getElementById('btnDescanso');
            if (intervaloDescanso) {
                clearInterval(intervaloDescanso);
                intervaloDescanso = null;
                btn.innerHTML = "▶ Iniciar";
                btn.style.backgroundColor = "var(--orange)";
            } else {
                if(tiempoRestante <= 0) tiempoRestante = tiempoDescansoSegundos;
                btn.innerHTML = "⏸ Pausar";
                btn.style.backgroundColor = "#d35400";
                intervaloDescanso = setInterval(() => {
                    tiempoRestante--;
                    actualizarDisplay();
                    if(tiempoRestante <= 0) {
                        clearInterval(intervaloDescanso);
                        intervaloDescanso = null;
                        btn.innerHTML = "▶ Iniciar";
                        btn.style.backgroundColor = "var(--orange)";
                    }
                }, 1000);
            }
        }

        function resetDescanso() {
            if(intervaloDescanso) {
                clearInterval(intervaloDescanso);
                intervaloDescanso = null;
            }
            tiempoRestante = tiempoDescansoSegundos;
            actualizarDisplay();
            document.getElementById('btnDescanso').innerHTML = "▶ Iniciar";
            document.getElementById('btnDescanso').style.backgroundColor = "var(--orange)";
        }

        function editarTiempoDescanso() {
            document.getElementById('modalOverlay').style.display = 'block';
            document.getElementById('modalConfigTiempo').style.display = 'block';
            document.getElementById('inputTiempo').value = formatearTiempo(tiempoDescansoSegundos);
        }

        function guardarConfigTiempo() {
            let input = document.getElementById('inputTiempo').value;
            let parts = input.split(":");
            if(parts.length == 2) {
                let mins = parseInt(parts[0]);
                let secs = parseInt(parts[1]);
                if(!isNaN(mins) && !isNaN(secs)) {
                    tiempoDescansoSegundos = (mins * 60) + secs;
                    localStorage.setItem('userRestTime_' + userIdEntreno, tiempoDescansoSegundos);
                    resetDescanso();
                }
            }
            cerrarModales();
        }

        // ================= REGISTRO =================
        let serieActualARegistrar = 0;
        function registrarSerie(num) {
            serieActualARegistrar = num;
            document.getElementById('modalOverlay').style.display = 'block';
            document.getElementById('modalRegistrarSerie').style.display = 'block';
            document.getElementById('inputReps').value = "10";
            document.getElementById('inputPeso').value = "0";
            document.getElementById('inputReps').focus();
        }

        function guardarRegistrarSerie() {
            let reps = document.getElementById('inputReps').value;
            let peso = document.getElementById('inputPeso').value;

            if(reps != null && reps.trim() !== "") {
                if(!peso) peso = 0;

                // Llamada AJAX para guardar la serie
                let payload = {
                    IdSesionEjercicio: idSesionEjercicioActual,
                    Repeticiones: reps,
                    PesoEjercicio: peso,
                    DescansoSegundos: tiempoDescansoSegundos
                };

                fetch('api_entrenamiento.php?action=save_serie', {
                    method: 'POST',
                    headers: {'Content-Type':'application/json'},
                    body: JSON.stringify(payload)
                }).then(r => r.json()).then(data => {
                    completadas++;
                    renderSeries();
                    cerrarModales();
                    
                    // Iniciar descanso automáticamente al terminar
                    resetDescanso();
                    toggleDescanso();
                });
            }
        }

        // ================= MODALES =================
        function abrirConfigSeries() {
            document.getElementById('modalOverlay').style.display = 'block';
            document.getElementById('modalConfigSeries').style.display = 'block';
            
            // Update UI active states
            document.querySelectorAll('.grid-btn').forEach(btn => {
                btn.classList.remove('active');
                if(btn.innerText == totalSeries) btn.classList.add('active');
            });
        }
        
        function abrirVerTodo() {
            document.getElementById('modalOverlay').style.display = 'block';
            document.getElementById('modalVerTodo').style.display = 'block';
        }

        function abrirCambiarEjercicio() {
            document.getElementById('modalOverlay').style.display = 'block';
            document.getElementById('modalCambiarEjer').style.display = 'block';
        }

        function cerrarModales() {
            document.getElementById('modalOverlay').style.display = 'none';
            document.getElementById('modalConfigSeries').style.display = 'none';
            document.getElementById('modalVerTodo').style.display = 'none';
            document.getElementById('modalCambiarEjer').style.display = 'none';
            document.getElementById('modalConfigTiempo').style.display = 'none';
            document.getElementById('modalRegistrarSerie').style.display = 'none';
        }

        function selectSeries(n) {
            totalSeries = n;
            cerrarModales();
            renderSeries();
        }

        function aplicarSeriesPersonalizadas() {
            let val = parseInt(document.getElementById('inputSeriesPersonalizado').value);
            if(!isNaN(val) && val > 0) {
                selectSeries(val);
            }
        }

        // Init
        renderSeries();
        actualizarDisplay();

    </script>
</body>
</html>