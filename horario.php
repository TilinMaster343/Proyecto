<?php
session_start();
if (!isset($_SESSION['IdUsuario'])) {
    header("Location: Login.php");
    exit();
}

include("Config/FitNotesDB.php");
$db = conectarDB();
$idUsuario = $_SESSION['IdUsuario'];

// Obtener Fechas de la Semana Actual
$inicioSemana = date('Y-m-d', strtotime('monday this week'));
$finSemana = date('Y-m-d', strtotime('sunday this week'));
$inicioFormat = date('d', strtotime($inicioSemana));
$finFormat = date('d', strtotime($finSemana));
$mesFormat = date('F', strtotime($finSemana));
$anioFormat = date('Y', strtotime($finSemana));

$mesesES = ["January"=>"Enero", "February"=>"Febrero", "March"=>"Marzo", "April"=>"Abril", "May"=>"Mayo", "June"=>"Junio", "July"=>"Julio", "August"=>"Agosto", "September"=>"Septiembre", "October"=>"Octubre", "November"=>"Noviembre", "December"=>"Diciembre"];
$mesEspanol = $mesesES[$mesFormat];

// Stats de la semana (basadas en las plantillas)
$stmtStats = $db->prepare("SELECT COUNT(DISTINCT DiaSemana) as DiasActivos, SUM(DuracionMinutos) as TiempoTotal FROM sesion WHERE IdUsuario = ? AND FechaSesion IS NULL");
$stmtStats->bind_param("i", $idUsuario);
$stmtStats->execute();
$stats = $stmtStats->get_result()->fetch_assoc();
$stmtStats->close();

$diasActivos = $stats['DiasActivos'] ?? 0;
$tiempoMinutos = $stats['TiempoTotal'] ?? 0;
$tiempoEst = floor($tiempoMinutos / 60) . "h";
if ($tiempoMinutos < 60) $tiempoEst = $tiempoMinutos . "m";

$stmtEjs = $db->prepare("SELECT COUNT(se.IdSesionEjercicio) as TotalEjercicios FROM sesionejercicio se JOIN sesion s ON se.IdSesion = s.IdSesion WHERE s.IdUsuario = ? AND s.FechaSesion IS NULL");
$stmtEjs->bind_param("i", $idUsuario);
$stmtEjs->execute();
$totalEjercicios = $stmtEjs->get_result()->fetch_assoc()['TotalEjercicios'] ?? 0;
$stmtEjs->close();

// Obtener sesiones y ejercicios por día
$diasSemanaMap = [
    'Lunes' => 1,
    'Martes' => 2,
    'Miércoles' => 3,
    'Jueves' => 4,
    'Viernes' => 5,
    'Sábado' => 6,
    'Domingo' => 7
];

$rutinas = [];
foreach ($diasSemanaMap as $esp => $numDia) {
    // Calculamos la fecha que cae este día en la semana actual solo para temas visuales ("Hoy")
    $eng = ['Lunes'=>'monday','Martes'=>'tuesday','Miércoles'=>'wednesday','Jueves'=>'thursday','Viernes'=>'friday','Sábado'=>'saturday','Domingo'=>'sunday'][$esp];
    $fechaDia = date('Y-m-d', strtotime($eng . ' this week'));
    
    $rutinas[$esp] = ['fecha' => $fechaDia, 'ejercicios' => [], 'IdSesion' => null];
    
    $stmtDia = $db->prepare("SELECT s.IdSesion, e.NombreEjercicio FROM sesion s JOIN sesionejercicio se ON s.IdSesion = se.IdSesion JOIN ejercicio e ON se.IdEjercicio = e.IdEjercicio WHERE s.IdUsuario = ? AND s.FechaSesion IS NULL AND s.DiaSemana = ? ORDER BY se.IdSesionEjercicio ASC");
    $stmtDia->bind_param("ii", $idUsuario, $numDia);
    $stmtDia->execute();
    $queryDia = $stmtDia->get_result();
    
    if ($queryDia && $queryDia->num_rows > 0) {
        while($row = $queryDia->fetch_assoc()) {
            $rutinas[$esp]['IdSesion'] = $row['IdSesion'];
            $rutinas[$esp]['ejercicios'][] = $row['NombreEjercicio'];
        }
    }
    $stmtDia->close();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>FITNOTES - Horario Semanal</title>
    <meta charset="UTF-8">
    <link rel="stylesheet" type="text/css" href="style/style.css">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
</head>
<body>

    <div class="bienvenida" style="margin-bottom: 20px;">
        <h1 style="font-size: 24px;">Horario Semanal</h1>
        Configura tu plan de entrenamiento
    </div>

    <!-- Semana Actual Selector -->
    <div class="semana-selector">
        <span class="flecha">&lt;</span>
        <div class="semana-texto">
            <span class="titulo">Semana Actual</span>
            <span class="fechas"><?php echo "$inicioFormat - $finFormat $mesEspanol $anioFormat"; ?></span>
        </div>
        <span class="flecha">&gt;</span>
    </div>

    <!-- Stats Top -->
    <div class="horario-stats">
        <div class="h-stat-box">
            <span class="h-stat-num txt-blue"><?php echo $diasActivos; ?></span>
            <span class="h-stat-label">Días activos</span>
        </div>
        <div class="h-stat-box">
            <span class="h-stat-num txt-green"><?php echo $totalEjercicios; ?></span>
            <span class="h-stat-label">Ejercicios</span>
        </div>
        <div class="h-stat-box">
            <span class="h-stat-num txt-orange"><?php echo $tiempoEst; ?></span>
            <span class="h-stat-label">Tiempo est.</span>
        </div>
    </div>

    <!-- Días de la semana -->
    <div class="dias-lista">
        <?php foreach ($rutinas as $dia => $data): 
            $isHoy = ($data['fecha'] == date('Y-m-d'));
            $numEjercicios = count($data['ejercicios']);
        ?>
        <div class="dia-card <?php echo $isHoy ? 'dia-hoy' : ''; ?>">
            <div class="dia-header">
                <div class="dia-titulo">
                    <?php echo $dia; ?>
                    <?php if($isHoy) echo '<span class="txt-blue" style="font-size: 12px; font-weight: normal; margin-top: 2px; display: block;">Hoy</span>'; ?>
                </div>
                <div class="dia-acciones">
                    <?php if ($numEjercicios > 0): ?>
                        <span class="ej-count"><?php echo $numEjercicios; ?> ejercicios</span>
                    <?php endif; ?>
                    <span class="edit-icon" onclick="editarDia('<?php echo $dia; ?>')">⚙️ Editar</span>
                </div>
            </div>

            <?php if ($numEjercicios > 0): ?>
                <div class="dia-ejercicios">
                    <?php foreach ($data['ejercicios'] as $index => $ej): ?>
                        <div class="ej-row">
                            <span class="ej-numero"><?php echo $index + 1; ?></span>
                            <span class="ej-nombre-h"><?php echo htmlspecialchars($ej); ?></span>
                            <span class="ej-icon">🪨</span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <button class="btn-agregar-ej" onclick="editarDia('<?php echo $dia; ?>')">+ Agregar Ejercicios</button>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>


    <nav class="bottom-nav">
        <a href="index.php" class="nav-item">
            <span class="icon">🏠</span>
            <span class="text">Inicio</span>
        </a>
        <a href="entrenamiento.php" class="nav-item">
            <span class="icon">🏋️</span>
            <span class="text">Entreno</span>
        </a>
        <a href="horario.php" class="nav-item active">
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

    <!-- Modal Editar Día (Simulado Visualmente por ahora) -->
    <div id="modalOverlay" class="modal-overlay" style="display:none;" onclick="cerrarModal()"></div>
    <div id="modalEditar" class="modal-box modal-bottom" style="display:none;">
        <div style="display:flex; justify-content:space-between; margin-bottom: 20px;">
            <div>
                <h3 id="modalDiaTitulo">Editar Día</h3>
                <p style="margin-bottom:0;" id="modalDiaSub"></p>
            </div>
            <span style="font-size: 20px; cursor: pointer; color: var(--text-gray);" onclick="cerrarModal()">✕</span>
        </div>
        
        <p style="font-size: 13px; color: var(--text-gray); margin-bottom: 10px;">Orden de Ejercicios</p>
        <div class="orden-ejercicios" id="listaEditarDia">
            <!-- Items simulados -->
        </div>

        <div style="display:flex; justify-content:space-between; align-items:center; margin-top: 20px; margin-bottom: 10px;">
            <p style="font-size: 13px; color: var(--text-gray); margin: 0;">Agregar Ejercicio del Catálogo</p>
        </div>
        <input type="text" id="inputBuscarCatalogo" placeholder="Buscar por texto..." onkeyup="filtrarCatalogo()" style="width:100%; padding: 10px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.2); background: rgba(255,255,255,0.1); color: white; margin-bottom: 15px; box-sizing: border-box;">
        <div class="agregar-lista" id="listaCatalogo">
            <!-- Add ej btns -->
        </div>

        <button class="btn-enviar" style="margin-top: 20px;" onclick="guardarDia()">Guardar Cambios</button>
    </div>

    <script>
        let catalogoGlobal = [];
        let rutinaActual = [];
        let diaEditando = '';

        // Cargar catálogo al inicio
        fetch('api_horario.php?action=get_catalogo')
            .then(r => r.json())
            .then(data => { catalogoGlobal = data; });

        function editarDia(dia) {
            diaEditando = dia;
            document.getElementById('modalOverlay').style.display = 'block';
            document.getElementById('modalEditar').style.display = 'block';
            document.getElementById('modalDiaTitulo').innerText = dia;
            document.getElementById('modalDiaSub').innerText = "Personaliza tus ejercicios";

            if (document.getElementById('inputBuscarCatalogo')) {
                document.getElementById('inputBuscarCatalogo').value = '';
            }

            // Cargar rutina de este día
            fetch(`api_horario.php?action=get_rutina_dia&dia=${dia}`)
                .then(r => r.json())
                .then(data => {
                    rutinaActual = data.ejercicios || [];
                    renderRutinaActual();
                    renderCatalogo();
                });
        }

        function renderRutinaActual() {
            const container = document.getElementById('listaEditarDia');
            container.innerHTML = '';
            rutinaActual.forEach((ej, index) => {
                container.innerHTML += `
                    <div class="ej-edit-row">
                        <span class="ej-numero">${index + 1}</span>
                        <span style="flex:1;">${ej.NombreEjercicio}</span>
                        <span style="color:var(--red); cursor:pointer;" onclick="quitarEjercicio(${index})">🗑️ Eliminar</span>
                    </div>
                `;
            });
            if(rutinaActual.length === 0) {
                container.innerHTML = '<span style="color:var(--text-gray); font-size:13px;">No hay ejercicios. Agrega desde abajo.</span>';
            }
        }

        function renderCatalogo(filtro = '') {
            const container = document.getElementById('listaCatalogo');
            container.innerHTML = '';
            catalogoGlobal.forEach(ej => {
                if (filtro && !ej.NombreEjercicio.toLowerCase().includes(filtro.toLowerCase())) return;
                container.innerHTML += `
                    <div class="add-ej-btn" onclick="agregarEjercicio(${ej.IdEjercicio}, '${ej.NombreEjercicio}')">
                        + ${ej.NombreEjercicio} <span style="color:var(--text-gray); font-size:11px; float:right;">${ej.GrupoMuscular}</span>
                    </div>
                `;
            });
        }

        function filtrarCatalogo() {
            const txt = document.getElementById('inputBuscarCatalogo').value;
            renderCatalogo(txt);
        }

        function agregarEjercicio(id, nombre) {
            rutinaActual.push({IdEjercicio: id, NombreEjercicio: nombre});
            renderRutinaActual();
        }

        function quitarEjercicio(index) {
            rutinaActual.splice(index, 1);
            renderRutinaActual();
        }

        function guardarDia() {
            const btn = document.querySelector('.btn-enviar');
            btn.innerText = "Guardando...";
            const ids = rutinaActual.map(e => e.IdEjercicio);
            
            fetch('api_horario.php?action=save_rutina', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({dia: diaEditando, ejercicios: ids})
            })
            .then(r => r.json())
            .then(data => {
                if(data.success) {
                    location.reload();
                }
            });
        }

        function cerrarModal() {
            document.getElementById('modalOverlay').style.display = 'none';
            document.getElementById('modalEditar').style.display = 'none';
        }
    </script>
</body>
</html>