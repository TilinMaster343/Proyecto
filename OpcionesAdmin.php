<?php
    session_start();
    
    // SEGURIDAD: Si no es un administrador real, lo expulsamos al login
    if (!isset($_SESSION['IdAdmin'])) {
        header("Location: Login.php"); 
        exit();
    }

    include("Config/FitNotesDB.php");
    $db = conectarDB();

    // LA MAGIA: Escuchamos qué botón presionó el Admin
    if (isset($_GET['modo'])) {
        if ($_GET['modo'] === 'admin') {
            // Oficialmente activamos el modo Admin
            $_SESSION['ModoActivo'] = 'Admin';
            header("Location: Admin.php"); 
            exit();
            
        } elseif ($_GET['modo'] === 'atleta') {
            // Oficialmente activamos el modo Atleta
            $_SESSION['ModoActivo'] = 'Atleta';
            $_SESSION['IdUsuario'] = $_SESSION['IdAdmin'];
            $_SESSION['NombreUsuario'] = $_SESSION['NombreAdmin'];
            
            header("Location: index.php"); 
            exit();
        }
    }
?>

<!DOCTYPE html>
<html lang="es">
    <head>
        <title>FitNotes - Panel Admin</title>
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <link rel="stylesheet" type="text/css" href="style/style.css?v=<?php echo time(); ?>">
    </head>
    <body>
        <div class="login-container">
            <h1 class="app-title" style="margin-bottom: 10px;">FitNotes Admin</h1>
            
            <p style="text-align: center; color: var(--text-gray); margin-bottom: 30px; font-size: 15px;">
                Bienvenido, <?php echo htmlspecialchars($_SESSION['NombreAdmin']); ?>
            </p>

            <div class="caja-formulario">
                <p style="text-align: center; margin-bottom: 25px; font-size: 16px; color: #555; font-weight: bold;">
                    Selecciona una opción para continuar:
                </p>

                <a href="OpcionesAdmin.php?modo=admin" class="btn-enviar" style="display: block; text-align: center; text-decoration: none; margin-bottom: 15px; line-height: 40px; box-sizing: border-box;">
                    Configuraciones de Admin
                </a>

                <a href="OpcionesAdmin.php?modo=atleta" class="btn-enviar" style="display: block; text-align: center; text-decoration: none; line-height: 40px; box-sizing: border-box;">
                    Modo Atleta
                </a>

                <p style="text-align: center; margin-top: 25px; font-size: 14px;">
                    <a href="logout.php" style="color: #d9534f; text-decoration: none; font-weight: bold;">Cerrar Sesión</a>
                </p>
            </div>
        </div>
    </body>
</html>