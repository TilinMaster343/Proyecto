<?php
session_start();
if (!isset($_SESSION['IdUsuario'])) {
    header("Location: Login.php");
    exit();
}

include("Config/FitNotesDB.php");
$db = conectarDB();
$idUsuario = $_SESSION['IdUsuario'];

if (isset($_POST['action']) && $_POST['action'] == 'save_meta') {
    $idEjercicio = (int)$_POST['idEjercicio'];
    $pesoMeta = (float)$_POST['pesoMeta'];

    // Validación de límites (Regla 4)
    if ($pesoMeta < 0 || $pesoMeta > 999.99) {
        // En producción silenciosamente ajustamos al límite o retornamos error
        $pesoMeta = max(0, min(999.99, $pesoMeta));
    }

    // Verificar si ya existe una meta para este ejercicio
    $stmtCheck = $db->prepare("SELECT IdMeta FROM metaejercicio WHERE IdUsuario = ? AND IdEjercicio = ?");
    $stmtCheck->bind_param("ii", $idUsuario, $idEjercicio);
    $stmtCheck->execute();
    $resCheck = $stmtCheck->get_result();
    
    if ($resCheck && $resCheck->num_rows > 0) {
        // Actualizar
        $stmtUpd = $db->prepare("UPDATE metaejercicio SET PesoMeta = ? WHERE IdUsuario = ? AND IdEjercicio = ?");
        $stmtUpd->bind_param("dii", $pesoMeta, $idUsuario, $idEjercicio);
        $stmtUpd->execute();
        $stmtUpd->close();
    } else {
        // Insertar
        $stmtIns = $db->prepare("INSERT INTO metaejercicio (IdUsuario, IdEjercicio, PesoMeta) VALUES (?, ?, ?)");
        $stmtIns->bind_param("iid", $idUsuario, $idEjercicio, $pesoMeta);
        $stmtIns->execute();
        $stmtIns->close();
    }
    $stmtCheck->close();

    header("Location: stats.php");
    exit();
}
?>
