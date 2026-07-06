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

if ($action == 'save_serie') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    // Regla 4: Validaciones de límites para evitar Out of Range en TINYINT/DECIMAL
    $idSesionEjercicio = max(0, (int)$data['IdSesionEjercicio']);
    $reps = max(0, min(999, (int)$data['Repeticiones']));
    $peso = max(0, min(9999.99, (float)$data['PesoEjercicio']));
    $descanso = max(0, min(3600, (int)$data['DescansoSegundos']));
    
    if ($idSesionEjercicio > 0) {
        $fecha = date('Y-m-d H:i:s');
        $tipo = 'Normal';
        $stmt = $db->prepare("INSERT INTO serie (Repeticiones, DescansoSegundos, PesoEjercicio, TipoSerie, FechaEjecucion, IdSesionEjercicio) VALUES (?, ?, ?, ?, ?, ?)");
        if ($stmt) {
            $stmt->bind_param("iidssi", $reps, $descanso, $peso, $tipo, $fecha, $idSesionEjercicio);
            $stmt->execute();
            $stmt->close();
            
            // --- CÁLCULO DE TIEMPO DINÁMICO Y CALORÍAS ACTIVAS ---
            // 1. Obtener ID de sesión
            $stmtSes = $db->prepare("SELECT IdSesion FROM sesionejercicio WHERE IdSesionEjercicio = ?");
            $stmtSes->bind_param("i", $idSesionEjercicio);
            $stmtSes->execute();
            $resSes = $stmtSes->get_result();
            if ($resSes && $resSes->num_rows > 0) {
                $idSesion = $resSes->fetch_assoc()['IdSesion'];
                
                // 2. Calcular nueva duración (sumar descansos + 1 min ejecución por cada serie de la sesión)
                $stmtTime = $db->prepare("SELECT SUM((DescansoSegundos / 60) + 1) as TiempoTotal FROM serie s JOIN sesionejercicio se ON s.IdSesionEjercicio = se.IdSesionEjercicio WHERE se.IdSesion = ?");
                $stmtTime->bind_param("i", $idSesion);
                $stmtTime->execute();
                $resTime = $stmtTime->get_result();
                $nuevoTiempo = $resTime->fetch_assoc()['TiempoTotal'] ?? 0;
                $nuevoTiempo = ceil((float)$nuevoTiempo); // Redondear hacia arriba
                
                // 3. Obtener el peso del usuario (para la fórmula MET 3.5 * peso * horas)
                $stmtPeso = $db->prepare("SELECT Peso FROM medidascorporales WHERE IdUsuario = ? ORDER BY FechaMedicion DESC LIMIT 1");
                $stmtPeso->bind_param("i", $idUsuario);
                $stmtPeso->execute();
                $resPeso = $stmtPeso->get_result();
                if ($resPeso && $resPeso->num_rows > 0) {
                    $pesoUsr = (float)$resPeso->fetch_assoc()['Peso'];
                } else {
                    // Fallback a peso meta si no hay medidas
                    $stmtUsu = $db->prepare("SELECT PesoMeta FROM usuario WHERE IdUsuario = ?");
                    $stmtUsu->bind_param("i", $idUsuario);
                    $stmtUsu->execute();
                    $resUsu = $stmtUsu->get_result();
                    $pesoUsr = $resUsu ? (float)$resUsu->fetch_assoc()['PesoMeta'] : 70.0;
                    if(isset($stmtUsu)) $stmtUsu->close();
                }
                $stmtPeso->close();
                if ($pesoUsr <= 0) $pesoUsr = 70.0; // Valor por defecto seguro
                
                // 4. Calcular Calorías Activas
                $horas = $nuevoTiempo / 60.0;
                $calorias = 3.5 * $pesoUsr * $horas;
                
                // 5. Guardar en la base de datos
                $stmtUpd = $db->prepare("UPDATE sesion SET DuracionMinutos = ?, CaloriasQuemadas = ? WHERE IdSesion = ?");
                $stmtUpd->bind_param("idi", $nuevoTiempo, $calorias, $idSesion);
                $stmtUpd->execute();
                $stmtUpd->close();
                
                $stmtTime->close();
            }
            $stmtSes->close();
        }
    }
    
    echo json_encode(['success' => true]);
    exit();
}
?>
