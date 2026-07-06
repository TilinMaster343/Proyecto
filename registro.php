<?php
 

include("Config/FitNotesDB.php");
$db = conectarDB();
$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // 1. Recibimos los datos del formulario
    $nombre = trim($_POST['nombre']);
    $apellido = trim($_POST['apellido']);
    $correo = trim($_POST['correo']);
    $password = $_POST['password'];    
    $FechaNacimiento = $_POST['FechaNacimiento'];

    // Eliminamos la variable $rol, ya no la necesitamos en PHP

    // Regla 4: Validar la fecha de nacimiento para evitar Incorrect date value o años absurdos (como 20003)
    $d = DateTime::createFromFormat('Y-m-d', $FechaNacimiento);
    if (!$d || $d->format('Y-m-d') !== $FechaNacimiento) {
        $error = "Formato de fecha de nacimiento inválido (debe ser YYYY-MM-DD).";
    } else {
        $anio = (int)$d->format('Y');
        if ($anio < 1900 || $anio > (int)date('Y')) {
            $error = "La fecha de nacimiento no es válida.";
        }
    }

    if ($error === "") {
        // Regla 3 y 5: Prepared Statement y nombre de tabla en minúsculas (usuario)
        $stmt = $db->prepare("SELECT IdUsuario FROM usuario WHERE CorreoUsuario = ?");
        $stmt->bind_param("s", $correo);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $error = "Este correo ya está registrado. Inicia sesión.";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            // Regla 3 y 5: Prepared Statement y tabla en minúsculas (usuario)
            $insert = $db->prepare("INSERT INTO usuario (NombreUsuario, ApellidoUsuario, CorreoUsuario, PasswordUsuario, FechaNacimiento) VALUES (?, ?, ?, ?, ?)");
            $insert->bind_param("sssss", $nombre, $apellido, $correo, $hashed_password, $FechaNacimiento);
            
            if ($insert->execute()) {
                header("Location: Login.php?mensaje=registrado");
                exit();
            } else {
                $error = "Hubo un error al crear tu cuenta.";
            }
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <title>Registro - FitNotes</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" type="text/css" href="style/style.css">
</head>
<body>
    <div class="login-container">
        <div class="app-title">FitNotes</div>
        <div class="app-subtitle">Únete y controla tu progreso.</div>

        <div class="caja-formulario">
            <h2 style="text-align: center; margin-bottom: 25px; font-size: 20px;">Crear Cuenta</h2>
            
            <?php if($error != "") echo "<div class='msg-error'>$error</div>"; ?>
            
            <form method="POST" action="registro.php">
                <input type="text" name="nombre" class="input-form" placeholder="Tu Nombre" required>
                <input type="text" name="apellido" class="input-form" placeholder="Tu Apellido" required>
                <input type="email" name="correo" class="input-form" placeholder="Correo Electrónico" required>
                
                <div class="fila-numeros">
                    <input type="date" name="FechaNacimiento" class="input-form" placeholder="Fecha de Nacimiento" required>
                </div>

                <input type="password" name="password" class="input-form" placeholder="Crea una Contraseña" required>
                <button type="submit" class="btn-enviar">Comenzar A Entrenar</button>
            </form>
            <p style="text-align: center; margin-top: 20px; font-size: 14px; color: var(--text-gray);">
                ¿Ya tienes cuenta? <a href="Login.php" style="color: var(--blue); font-weight: 600; text-decoration: none;">Entra aquí</a>
            </p>
        </div>
    </div>
</body>
</html>