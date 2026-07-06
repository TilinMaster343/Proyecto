<?php
session_start();
if (!isset($_SESSION['IdUsuario'])) {
    http_response_code(401);
    exit();
}

include("Config/FitNotesDB.php");
$db = conectarDB();
$idUsuario = $_SESSION['IdUsuario'];

$action = $_GET['action'] ?? '';

if ($action == 'get_catalogo') {
    $res = $db->query("SELECT IdEjercicio, NombreEjercicio, GrupoMuscular FROM ejercicio ORDER BY GrupoMuscular, NombreEjercicio");
    $ejs = [];
    while($row = $res->fetch_assoc()) {
        $ejs[] = $row;
    }
    echo json_encode($ejs);
    exit();
}

if ($action == 'get_rutina_dia') {
    $dia = $_GET['dia'] ?? '';
    if(!$dia) exit();
    
    $diasMap = ['Lunes'=>1,'Martes'=>2,'Miércoles'=>3,'Jueves'=>4,'Viernes'=>5,'Sábado'=>6,'Domingo'=>7];
    $numDia = $diasMap[$dia];
    
    $query = $db->prepare("SELECT se.IdSesionEjercicio, e.IdEjercicio, e.NombreEjercicio FROM sesion s JOIN sesionejercicio se ON s.IdSesion = se.IdSesion JOIN ejercicio e ON se.IdEjercicio = e.IdEjercicio WHERE s.IdUsuario = ? AND s.FechaSesion IS NULL AND s.DiaSemana = ? ORDER BY se.IdSesionEjercicio ASC");
    $query->bind_param("ii", $idUsuario, $numDia);
    $query->execute();
    $res = $query->get_result();
    
    $rutina = [];
    if($res) {
        while($row = $res->fetch_assoc()) {
            $rutina[] = $row;
        }
    }
    $query->close();
    echo json_encode(['dia' => $dia, 'ejercicios' => $rutina]);
    exit();
}

if ($action == 'save_rutina') {
    $data = json_decode(file_get_contents('php://input'), true);
    $dia = $data['dia'];
    $ejerciciosIds = $data['ejercicios']; // Array de IdEjercicio
    
    $diasMap = ['Lunes'=>1,'Martes'=>2,'Miércoles'=>3,'Jueves'=>4,'Viernes'=>5,'Sábado'=>6,'Domingo'=>7];
    $numDia = $diasMap[$dia];
    
    // Buscar si existe sesion
    $stmtFind = $db->prepare("SELECT IdSesion FROM sesion WHERE IdUsuario = ? AND FechaSesion IS NULL AND DiaSemana = ?");
    $stmtFind->bind_param("ii", $idUsuario, $numDia);
    $stmtFind->execute();
    $resFind = $stmtFind->get_result();
    
    if ($resFind && $resFind->num_rows > 0) {
        $idSesion = $resFind->fetch_assoc()['IdSesion'];
        // Borrar series actuales primero para evitar error de llave foránea
        $stmtDelSeries = $db->prepare("DELETE s FROM serie s JOIN sesionejercicio se ON s.IdSesionEjercicio = se.IdSesionEjercicio WHERE se.IdSesion = ?");
        $stmtDelSeries->bind_param("i", $idSesion);
        $stmtDelSeries->execute();
        $stmtDelSeries->close();
        
        // Borrar ejercicios actuales
        $stmtDelEjs = $db->prepare("DELETE FROM sesionejercicio WHERE IdSesion = ?");
        $stmtDelEjs->bind_param("i", $idSesion);
        $stmtDelEjs->execute();
        $stmtDelEjs->close();
    } else {
        $nombreSesion = "Rutina del $dia";
        $duracion = 60;
        $stmtInsSesion = $db->prepare("INSERT INTO sesion (NombreSesion, FechaSesion, IdUsuario, DuracionMinutos, DiaSemana) VALUES (?, NULL, ?, ?, ?)");
        $stmtInsSesion->bind_param("siii", $nombreSesion, $idUsuario, $duracion, $numDia);
        $stmtInsSesion->execute();
        $idSesion = $stmtInsSesion->insert_id;
        $stmtInsSesion->close();
    }
    $stmtFind->close();
    
    // Insertar nuevos
    $stmtInsEj = $db->prepare("INSERT INTO sesionejercicio (IdSesion, IdEjercicio) VALUES (?, ?)");
    foreach($ejerciciosIds as $idEj) {
        $stmtInsEj->bind_param("ii", $idSesion, $idEj);
        $stmtInsEj->execute();
    }
    $stmtInsEj->close();
    
    // Sincronizar con la sesión activa de hoy si el día editado es el de hoy
    $diaSemanaHoy = date('N');
    if ($numDia == $diaSemanaHoy) {
        $fechaHoy = date('Y-m-d');
        $stmtHoy = $db->prepare("SELECT IdSesion FROM sesion WHERE IdUsuario = ? AND FechaSesion = ? LIMIT 1");
        $stmtHoy->bind_param("is", $idUsuario, $fechaHoy);
        $stmtHoy->execute();
        $resHoy = $stmtHoy->get_result();
        
        if ($resHoy && $resHoy->num_rows > 0) {
            $idSesionHoy = $resHoy->fetch_assoc()['IdSesion'];
            
            // Obtener ejercicios actuales de la sesion de hoy
            $stmtCur = $db->prepare("SELECT IdSesionEjercicio, IdEjercicio FROM sesionejercicio WHERE IdSesion = ? ORDER BY IdSesionEjercicio ASC");
            $stmtCur->bind_param("i", $idSesionHoy);
            $stmtCur->execute();
            $curQuery = $stmtCur->get_result();
            
            $curEjercicios = [];
            while($row = $curQuery->fetch_assoc()){
                $curEjercicios[] = $row;
            }
            $stmtCur->close();
            
            // Borrar ejercicios de hoy que no estan en la nueva lista y sus series
            $stmtDelSeries = $db->prepare("DELETE FROM serie WHERE IdSesionEjercicio = ?");
            $stmtDelEj = $db->prepare("DELETE FROM sesionejercicio WHERE IdSesionEjercicio = ?");
            
            foreach ($curEjercicios as $curEj) {
                if (!in_array($curEj['IdEjercicio'], $ejerciciosIds)) {
                    $idSesEj = $curEj['IdSesionEjercicio'];
                    
                    $stmtDelSeries->bind_param("i", $idSesEj);
                    $stmtDelSeries->execute();
                    
                    $stmtDelEj->bind_param("i", $idSesEj);
                    $stmtDelEj->execute();
                }
            }
            $stmtDelSeries->close();
            $stmtDelEj->close();
            
            // Agregar ejercicios de la nueva lista que faltan en la sesion de hoy
            $idsPresentes = array_column($curEjercicios, 'IdEjercicio');
            $stmtInsFaltante = $db->prepare("INSERT INTO sesionejercicio (IdSesion, IdEjercicio) VALUES (?, ?)");
            foreach ($ejerciciosIds as $idEj) {
                $pos = array_search($idEj, $idsPresentes);
                if ($pos !== false) {
                    unset($idsPresentes[$pos]);
                } else {
                    $stmtInsFaltante->bind_param("ii", $idSesionHoy, $idEj);
                    $stmtInsFaltante->execute();
                }
            }
            $stmtInsFaltante->close();
        }
        $stmtHoy->close();
    }
    
    echo json_encode(['success' => true]);
    exit();
}
?>
