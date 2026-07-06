<?php
session_start();
if (!isset($_SESSION['IdUsuario'])) {
    header("Location: Login.php");
    exit();
}

include("Config/FitNotesDB.php");
$db = conectarDB();
$idUsuario = $_SESSION['IdUsuario'];

// 1. Sesiones este mes
$inicioMes = date('Y-m-01');
$stmtSes = $db->prepare("SELECT COUNT(IdSesion) as total FROM sesion WHERE IdUsuario = ? AND FechaSesion >= ? AND FechaSesion <= CURDATE()");
$stmtSes->bind_param("is", $idUsuario, $inicioMes);
$stmtSes->execute();
$resSesiones = $stmtSes->get_result();
$sesionesMes = $resSesiones ? $resSesiones->fetch_assoc()['total'] : 0;
$stmtSes->close();

// 2. Peso Corporal y Meta
$stmtUsu = $db->prepare("SELECT PesoMeta FROM usuario WHERE IdUsuario = ?");
$stmtUsu->bind_param("i", $idUsuario);
$stmtUsu->execute();
$resUsuario = $stmtUsu->get_result();
$pesoMeta = $resUsuario ? $resUsuario->fetch_assoc()['PesoMeta'] : 0;
$stmtUsu->close();

$pesoActual = 0;
$pesoMesAnterior = 0;
// Obtener el peso actual (último)
$stmtPeso = $db->prepare("SELECT Peso, FechaMedicion FROM medidascorporales WHERE IdUsuario = ? ORDER BY FechaMedicion DESC LIMIT 1");
$stmtPeso->bind_param("i", $idUsuario);
$stmtPeso->execute();
$resPeso = $stmtPeso->get_result();
if ($resPeso && $resPeso->num_rows > 0) {
    $pesoActual = $resPeso->fetch_assoc()['Peso'];
}
$stmtPeso->close();

// Obtener peso de hace ~30 días para calcular el "cambio"
$stmtPesoAnt = $db->prepare("SELECT Peso FROM medidascorporales WHERE IdUsuario = ? AND FechaMedicion <= DATE_SUB(CURDATE(), INTERVAL 30 DAY) ORDER BY FechaMedicion DESC LIMIT 1");
$stmtPesoAnt->bind_param("i", $idUsuario);
$stmtPesoAnt->execute();
$resPesoAnt = $stmtPesoAnt->get_result();

if ($resPesoAnt && $resPesoAnt->num_rows > 0) {
    $pesoMesAnterior = $resPesoAnt->fetch_assoc()['Peso'];
} else {
    // Si no hay de hace 30 días, usar el primero registrado
    $stmtPesoPrim = $db->prepare("SELECT Peso FROM medidascorporales WHERE IdUsuario = ? ORDER BY FechaMedicion ASC LIMIT 1");
    $stmtPesoPrim->bind_param("i", $idUsuario);
    $stmtPesoPrim->execute();
    $resPesoPrim = $stmtPesoPrim->get_result();
    
    if ($resPesoPrim && $resPesoPrim->num_rows > 0) {
        $pesoMesAnterior = $resPesoPrim->fetch_assoc()['Peso'];
    } else {
        $pesoMesAnterior = $pesoActual;
    }
    $stmtPesoPrim->close();
}
$stmtPesoAnt->close();

$cambioPeso = $pesoActual - $pesoMesAnterior;
$claseCambio = $cambioPeso > 0 ? "txt-rojo" : "txt-verde"; // asumiendo que subir de peso es "rojo" y bajar es "verde", o viceversa dependiendo la meta. Dejémoslo neutro o rojo si sube.
if($pesoMeta > $pesoMesAnterior) {
    // meta es subir de peso (bulking)
    $claseCambio = $cambioPeso > 0 ? "txt-verde" : "txt-rojo";
}

// Historial de pesos para el gráfico
$historialPesos = [];
$historialFechas = [];
$stmtHist = $db->prepare("SELECT Peso, DATE_FORMAT(FechaMedicion, '%d %b') as Fecha FROM medidascorporales WHERE IdUsuario = ? ORDER BY FechaMedicion ASC LIMIT 10");
$stmtHist->bind_param("i", $idUsuario);
$stmtHist->execute();
$resHistPeso = $stmtHist->get_result();
while($row = $resHistPeso->fetch_assoc()){
    $historialPesos[] = $row['Peso'];
    $historialFechas[] = $row['Fecha'];
}
$stmtHist->close();

// 3. Rendimiento por Ejercicio Completo
$rendimientoCompleto = [];
$stmtEjs = $db->prepare("
    SELECT e.IdEjercicio, e.NombreEjercicio, 
           COUNT(DISTINCT s.IdSesionEjercicio) as SesionesRegistradas,
           MAX(se.PesoEjercicio) as MaxPeso,
           AVG(se.PesoEjercicio * se.Repeticiones) as VolPromedio
    FROM ejercicio e
    JOIN sesionejercicio s ON e.IdEjercicio = s.IdEjercicio
    JOIN sesion ses ON s.IdSesion = ses.IdSesion
    JOIN serie se ON s.IdSesionEjercicio = se.IdSesionEjercicio
    WHERE ses.IdUsuario = ?
    GROUP BY e.IdEjercicio
    ORDER BY SesionesRegistradas DESC
");
$stmtEjs->bind_param("i", $idUsuario);
$stmtEjs->execute();
$resEjs = $stmtEjs->get_result();

if ($resEjs) {
    while($row = $resEjs->fetch_assoc()) {
        $rendimientoCompleto[] = $row;
    }
}
$stmtEjs->close();
$rendimiento = array_slice($rendimientoCompleto, 0, 4);

// Récords Top 5 por Peso
$records = [];
$stmtRec = $db->prepare("
    SELECT e.NombreEjercicio, MAX(se.PesoEjercicio) as MaxPeso
    FROM ejercicio e
    JOIN sesionejercicio s ON e.IdEjercicio = s.IdEjercicio
    JOIN sesion ses ON s.IdSesion = ses.IdSesion
    JOIN serie se ON s.IdSesionEjercicio = se.IdSesionEjercicio
    WHERE ses.IdUsuario = ?
    GROUP BY e.IdEjercicio
    ORDER BY MaxPeso DESC
    LIMIT 5
");
$stmtRec->bind_param("i", $idUsuario);
$stmtRec->execute();
$resRec = $stmtRec->get_result();

if ($resRec) {
    while($row = $resRec->fetch_assoc()) {
        $records[] = $row;
    }
}
$stmtRec->close();

// 4. Metas del Mes
$metas = [];
$stmtMetas = $db->prepare("
    SELECT m.PesoMeta, e.NombreEjercicio, 
           (SELECT MAX(se.PesoEjercicio) 
            FROM serie se 
            JOIN sesionejercicio s ON se.IdSesionEjercicio = s.IdSesionEjercicio 
            JOIN sesion ses ON s.IdSesion = ses.IdSesion 
            WHERE s.IdEjercicio = m.IdEjercicio AND ses.IdUsuario = ?) as MaxActual
    FROM metaejercicio m
    JOIN ejercicio e ON m.IdEjercicio = e.IdEjercicio
    WHERE m.IdUsuario = ?
");
$stmtMetas->bind_param("ii", $idUsuario, $idUsuario);
$stmtMetas->execute();
$resMetas = $stmtMetas->get_result();

if ($resMetas) {
    while($row = $resMetas->fetch_assoc()) {
        $metas[] = $row;
    }
}
$stmtMetas->close();
?>
<!DOCTYPE html>
<html>
<head>
    <title>FITNOTES - Estadísticas</title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <link rel="stylesheet" type="text/css" href="style/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body style="padding-bottom: 80px;">

    <div class="bienvenida" style="margin-bottom: 20px;">
        <h1 style="font-size: 24px;">Estadísticas</h1>
        Tu progreso y rendimiento
    </div>

    <!-- TARJETAS SUPERIORES -->
    <div style="display:flex; gap:15px; margin-bottom:20px;">
        <div class="stat-card-green">
            <div style="font-size:14px; margin-bottom:5px;">📈 Mejora Promedio</div>
            <div style="font-size:32px; font-weight:700; margin-bottom:5px;">+8.5%</div>
            <div style="font-size:12px; opacity:0.8;">Últimos 30 días</div>
        </div>
        <div class="stat-card-blue">
            <div style="font-size:14px; margin-bottom:5px;">🏅 Sesiones</div>
            <div style="font-size:32px; font-weight:700; margin-bottom:5px;"><?php echo $sesionesMes; ?></div>
            <div style="font-size:12px; opacity:0.8;">Este mes</div>
        </div>
    </div>

    <!-- RENDIMIENTO POR EJERCICIO -->
    <div class="stat-section">
        <div class="stat-header">
            <span style="font-size:18px; font-weight:600;">Rendimiento por Ejercicio</span>
            <span style="color:var(--blue); font-size:13px; cursor:pointer;" onclick="abrirModalVerTodo()">Ver Todo</span>
        </div>
        
        <?php if (count($rendimiento) == 0): ?>
            <p style="color:var(--text-gray); font-size:14px; text-align:center;">No hay suficientes datos. ¡Registra tus entrenamientos!</p>
        <?php endif; ?>

        <?php foreach($rendimiento as $ej): ?>
            <div class="stat-ej-row">
                <div style="flex:1;">
                    <div style="font-size:15px; font-weight:600; margin-bottom:2px;"><?php echo htmlspecialchars($ej['NombreEjercicio']); ?> ></div>
                    <div style="font-size:12px; color:var(--text-gray); margin-bottom:8px;"><?php echo $ej['SesionesRegistradas']; ?> sesiones registradas</div>
                    <div style="font-size:11px; color:var(--text-gray);">
                        Anterior: <?php echo round($ej['MaxPeso'] * 0.95); ?>kg • Max: <?php echo $ej['MaxPeso']; ?>kg • Vol. prom: <?php echo round($ej['VolPromedio']); ?>kg
                    </div>
                </div>
                <div style="text-align:right;">
                    <div style="font-size:18px; font-weight:600; margin-bottom:2px;"><?php echo $ej['MaxPeso']; ?>kg</div>
                    <div class="txt-verde" style="font-size:12px;">↗ +5.0%</div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- METAS DEL MES -->
    <div class="stat-section">
        <div class="stat-header">
            <span style="font-size:18px; font-weight:600;">🎯 Metas del Mes</span>
            <button class="btn-blue-sm" style="width:auto; padding:6px 12px; border-radius:8px; font-size:12px; margin:0;" onclick="abrirModalAgregarMeta()">+ Agregar Meta</button>
        </div>

        <?php foreach($metas as $m): 
            $actual = $m['MaxActual'] ? $m['MaxActual'] : 0;
            $meta = $m['PesoMeta'];
            $pct = $meta > 0 ? min(100, ($actual / $meta) * 100) : 0;
        ?>
        <div class="meta-row">
            <div style="display:flex; justify-content:space-between; margin-bottom:8px;">
                <span style="font-weight:600; font-size:14px;"><?php echo htmlspecialchars($m['NombreEjercicio']); ?></span>
                <span style="font-size:14px;"><?php echo $actual; ?> / <?php echo $meta; ?>kg</span>
            </div>
            <div class="barra-bg"><div class="barra-fill fill-green" style="width: <?php echo $pct; ?>%;"></div></div>
            <div style="display:flex; justify-content:space-between; margin-top:5px; font-size:12px;">
                <span style="color:var(--text-gray);"><?php echo round($pct); ?>% completado</span>
                <span class="txt-verde">¡Casi logrado! 🎯</span>
            </div>
        </div>
        <?php endforeach; ?>

        <!-- Peso Corporal Meta -->
        <?php 
            $pctPeso = $pesoMeta > 0 ? min(100, ($pesoActual / $pesoMeta) * 100) : 0;
        ?>
        <div class="meta-row">
            <div style="display:flex; justify-content:space-between; margin-bottom:8px;">
                <span style="font-weight:600; font-size:14px;">Peso Corporal</span>
                <span style="font-size:14px;"><?php echo $pesoActual; ?> / <?php echo $pesoMeta; ?>kg</span>
            </div>
            <div class="barra-bg"><div class="barra-fill fill-orange" style="width: <?php echo $pctPeso; ?>%;"></div></div>
            <div style="display:flex; justify-content:space-between; margin-top:5px; font-size:12px;">
                <span style="color:var(--text-gray);"><?php echo round($pctPeso); ?>% completado</span>
            </div>
        </div>
    </div>

    <!-- PESO CORPORAL CON GRAFICO -->
    <div class="stat-section">
        <div class="stat-header">
            <span style="font-size:18px; font-weight:600;">Peso Corporal</span>
        </div>
        
        <div class="peso-box">
            <div style="display:flex; justify-content:space-between; margin-bottom:10px;">
                <span style="color:var(--text-gray);">Actual</span>
                <span style="font-size:24px; font-weight:600;"><?php echo $pesoActual; ?> kg</span>
            </div>
            <div style="display:flex; justify-content:space-between;">
                <span style="color:var(--text-gray);">Meta</span>
                <span style="color:var(--blue); font-weight:600;"><?php echo $pesoMeta; ?> kg</span>
            </div>
        </div>

        <!-- GRÁFICO CHART.JS -->
        <div style="margin-top:20px; margin-bottom:20px;">
            <canvas id="graficoPeso" height="150"></canvas>
        </div>

        <div class="cambio-box">
            <span>Cambio este mes</span>
            <span class="<?php echo $claseCambio; ?>" style="font-weight:600;">
                <?php echo $cambioPeso > 0 ? "↗ +" : "↘ "; ?><?php echo $cambioPeso; ?> kg
            </span>
        </div>
    </div>

    <!-- RÉCORDS PERSONALES -->
    <div class="stat-card-gold">
        <div style="font-size:18px; font-weight:600; margin-bottom:15px; display:flex; align-items:center; gap:8px;">
            <span>🏆</span> Récords Personales
        </div>
        
        <?php foreach($records as $rec): ?>
        <div class="record-row">
            <span style="font-weight:500; font-size:15px;"><?php echo htmlspecialchars($rec['NombreEjercicio']); ?></span>
            <span style="font-weight:600; font-size:15px;"><?php echo $rec['MaxPeso']; ?> kg</span>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- BOTTOM NAV -->
    <nav class="bottom-nav">
        <a href="index.php" class="nav-item"><span class="icon">🏠</span><span class="text">Inicio</span></a>
        <a href="entrenamiento.php" class="nav-item"><span class="icon">🏋️</span><span class="text">Entreno</span></a>
        <a href="horario.php" class="nav-item"><span class="icon">📅</span><span class="text">Horario</span></a>
        <a href="stats.php" class="nav-item active"><span class="icon">📈</span><span class="text">Stats</span></a>
        <a href="perfil.php" class="nav-item"><span class="icon">👤</span><span class="text">Perfil</span></a>
    </nav>

    <!-- MODALES -->
    <div id="modalOverlay" class="modal-overlay" style="display:none;" onclick="cerrarModales()"></div>
    
    <!-- Modal Rendimiento Completo -->
    <div id="modalVerTodo" class="modal-box modal-bottom" style="display:none; max-height:80vh; overflow-y:auto; padding:30px 20px;">
        <div style="display:flex; justify-content:space-between; margin-bottom: 20px;">
            <div>
                <h3 style="font-size:20px; margin-bottom:5px;">Rendimiento Total</h3>
                <p style="font-size:13px; color:var(--text-gray);">Todos tus ejercicios</p>
            </div>
            <span style="font-size: 20px; cursor: pointer; color: var(--text-gray);" onclick="cerrarModales()">✕</span>
        </div>
        
        <div class="stat-section" style="padding:0; background:transparent;">
            <?php foreach($rendimientoCompleto as $ej): ?>
                <div class="stat-ej-row" style="background:var(--bg-dark); padding:15px; border-radius:12px; margin-bottom:10px;">
                    <div style="flex:1;">
                        <div style="font-size:15px; font-weight:600; margin-bottom:2px;"><?php echo htmlspecialchars($ej['NombreEjercicio']); ?></div>
                        <div style="font-size:12px; color:var(--text-gray); margin-bottom:8px;"><?php echo $ej['SesionesRegistradas']; ?> sesiones registradas</div>
                        <div style="font-size:11px; color:var(--text-gray);">
                            Anterior: <?php echo round($ej['MaxPeso'] * 0.95); ?>kg • Max: <?php echo $ej['MaxPeso']; ?>kg • Vol. prom: <?php echo round($ej['VolPromedio']); ?>kg
                        </div>
                    </div>
                    <div style="text-align:right;">
                        <div style="font-size:18px; font-weight:600; margin-bottom:2px;"><?php echo $ej['MaxPeso']; ?>kg</div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Modal Agregar Meta -->
    <div id="modalAgregarMeta" class="modal-box modal-bottom" style="display:none; padding:30px 20px;">
        <div style="display:flex; justify-content:space-between; margin-bottom: 20px;">
            <div>
                <h3 style="font-size:20px; margin-bottom:5px;">🎯 Nueva Meta</h3>
                <p style="font-size:13px; color:var(--text-gray);">Selecciona ejercicio y peso objetivo</p>
            </div>
            <span style="font-size: 20px; cursor: pointer; color: var(--text-gray);" onclick="cerrarModales()">✕</span>
        </div>
        
        <form action="api_stats.php" method="POST">
            <input type="hidden" name="action" value="save_meta">
            
            <label style="font-size:12px; color:var(--text-gray); margin-bottom:5px; display:block;">Ejercicio</label>
            <select name="idEjercicio" class="custom-input" style="appearance:none; margin-bottom:15px;" required>
                <!-- Opciones se llenarán con JS -->
                <option value="">Cargando catálogo...</option>
            </select>
            
            <label style="font-size:12px; color:var(--text-gray); margin-bottom:5px; display:block;">Peso Objetivo (kg)</label>
            <input type="number" step="0.5" name="pesoMeta" class="custom-input" style="font-size:20px; font-weight:600; padding:15px; margin-bottom:20px;" placeholder="Ej: 100" required>
            
            <button type="submit" class="btn-finalizar-verde" style="padding:15px; width:100%; border:none;">Guardar Meta</button>
        </form>
    </div>

    <script>
        function abrirModalVerTodo() {
            document.getElementById('modalOverlay').style.display = 'block';
            document.getElementById('modalVerTodo').style.display = 'block';
        }

        function abrirModalAgregarMeta() {
            document.getElementById('modalOverlay').style.display = 'block';
            document.getElementById('modalAgregarMeta').style.display = 'block';
            
            // Cargar catálogo si no lo hemos hecho
            let select = document.querySelector('select[name="idEjercicio"]');
            if(select.options.length <= 1) {
                fetch('api_horario.php?action=get_catalogo')
                .then(r => r.json())
                .then(data => {
                    select.innerHTML = '';
                    data.forEach(ej => {
                        let opt = document.createElement('option');
                        opt.value = ej.IdEjercicio;
                        opt.textContent = ej.NombreEjercicio;
                        select.appendChild(opt);
                    });
                });
            }
        }

        function cerrarModales() {
            document.getElementById('modalOverlay').style.display = 'none';
            document.getElementById('modalVerTodo').style.display = 'none';
            document.getElementById('modalAgregarMeta').style.display = 'none';
        }

        // Inicializar Gráfico Chart.js
        const ctx = document.getElementById('graficoPeso').getContext('2d');
        const labelsPesos = <?php echo json_encode($historialFechas); ?>;
        const dataPesos = <?php echo json_encode($historialPesos); ?>;

        if (labelsPesos.length > 0) {
            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: labelsPesos,
                    datasets: [{
                        label: 'Peso Corporal (kg)',
                        data: dataPesos,
                        borderColor: '#2166ff',
                        backgroundColor: 'rgba(33, 102, 255, 0.1)',
                        borderWidth: 3,
                        pointBackgroundColor: '#2166ff',
                        pointBorderColor: '#fff',
                        pointHoverBackgroundColor: '#fff',
                        pointHoverBorderColor: '#2166ff',
                        fill: true,
                        tension: 0.4 // Hace que la línea sea curva
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        x: {
                            grid: { display: false, color: "rgba(255,255,255,0.1)" },
                            ticks: { color: "#a0a0b0", font: {size: 11} }
                        },
                        y: {
                            grid: { color: "rgba(255,255,255,0.05)" },
                            ticks: { color: "#a0a0b0", font: {size: 11} }
                        }
                    }
                }
            });
        }
    </script>
</body>
</html>