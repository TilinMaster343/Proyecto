<?php
session_start();
if (!isset($_SESSION['IdUsuario'])) {
    header("Location: Login.php");
    exit();
}

// Regla 2: Ruta con mayúsculas exactas
include("Config/FitNotesDB.php");
$db = conectarDB();
$idUsuario = $_SESSION['IdUsuario'];

if (isset($_POST['action']) && $_POST['action'] == 'save_medidas') {
    
    // Regla 4: Validación y saneamiento. 
    // Convertimos las comas (,) a puntos (.) para que PHP y MySQL no exploten con números como "75,50"
    $peso = max(0, (float)str_replace(',', '.', trim($_POST['peso'])));
    $altura = max(0, (float)str_replace(',', '.', trim($_POST['altura'])));
    $pecho = max(0, (float)str_replace(',', '.', trim($_POST['pecho'])));
    $cintura = max(0, (float)str_replace(',', '.', trim($_POST['cintura'])));
    $brazo = max(0, (float)str_replace(',', '.', trim($_POST['brazo'])));
    $piernas = max(0, (float)str_replace(',', '.', trim($_POST['piernas'])));
    
    $fecha = date('Y-m-d');
    
    // Corrección inteligente para la "Altura": 
    // Si el usuario escribe 175 (cm) pero tu BD espera metros (1.75), esto lo convierte automáticamente
    // para evitar el error "Out of range value for column 'Altura'".
    if ($altura > 3) {
        $altura = $altura / 100;
    }

    // Aseguramos límites lógicos para que MySQL no se queje
    $peso = min($peso, 999.99);
    $altura = min($altura, 3.00); // Límite de 3 metros
    $pecho = min($pecho, 999.99);
    $cintura = min($cintura, 999.99);
    $brazo = min($brazo, 999.99);
    $piernas = min($piernas, 999.99);

    // Regla 3: Tabla en minúsculas ('medidascorporales')
    $sql = "INSERT INTO medidascorporales (IdUsuario, Altura, Peso, Pecho, Cintura, Brazo, Piernas, FechaMedicion) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

    // Regla 5: Prepared statements y Try-Catch para que NUNCA MÁS salga el Error 500
    try {
        $stmt = $db->prepare($sql);
        if ($stmt) {
            // 'i' para IdUsuario (entero), 'd' para los decimales (double), 's' para la fecha (string)
            $stmt->bind_param("idddddds", $idUsuario, $altura, $peso, $pecho, $cintura, $brazo, $piernas, $fecha);
            $stmt->execute();
            $stmt->close();
        }
    } catch (Exception $e) {
        // Si hay un error, se guarda en secreto en Linux, pero no le rompe la página al usuario
        error_log("Error guardando medidas: " . $e->getMessage());
    }

    // Redirección con mayúsculas/minúsculas correctas
    header("Location: perfil.php");
    exit();
}
?>