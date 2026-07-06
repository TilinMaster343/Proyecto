<?php
    session_start();

    include("Config/FitNotesDB.php");
    $db = conectarDB();

    const REMEMBER_COOKIE_NAME = 'FitNotesRemember';

    function clearRememberCookie() {
        setcookie(REMEMBER_COOKIE_NAME, '', time() - 3600, '/');
    }

    function restoreSessionFromCookie($db) {
        if (empty($_COOKIE[REMEMBER_COOKIE_NAME])) {
            return false;
        }

        $userId = $_COOKIE[REMEMBER_COOKIE_NAME];

        if (!ctype_digit($userId)) {
            clearRememberCookie();
            return false;
        }

        $userId = intval($userId);
        
        $sql = "SELECT IdUsuario, NombreUsuario, Rol FROM usuario WHERE IdUsuario = ?";
        $stmt = $db->prepare($sql);
        if ($stmt) {
            $stmt->bind_param("i", $userId);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($row = $result->fetch_assoc()) {
                if ($row['Rol'] === 'Admin') {
                    $_SESSION['IdAdmin'] = $row['IdUsuario'];
                    $_SESSION['NombreAdmin'] = $row['NombreUsuario'];
                } else {
                    $_SESSION['IdUsuario'] = $row['IdUsuario'];
                    $_SESSION['NombreUsuario'] = $row['NombreUsuario'];
                }
                $stmt->close();
                return true;
            }
            $stmt->close();
        }

        clearRememberCookie();
        return false;
    }

    if (!isset($_SESSION['IdUsuario']) && !isset($_SESSION['IdAdmin'])) {
        restoreSessionFromCookie($db);
    }

    if (isset($_SESSION['IdAdmin'])) {
        header("Location: OpcionesAdmin.php"); 
        exit();
    }
    if (isset($_SESSION['IdUsuario'])) {
        header("Location: index.php"); 
        exit();
    }

    $error = "";

    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $correo = trim($_POST['correo']); 
        $password = $_POST['password'];

        $sql = "SELECT * FROM usuario WHERE CorreoUsuario = ?";
        $stmt = $db->prepare($sql);
        if ($stmt) {
            $stmt->bind_param("s", $correo);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($row = $result->fetch_assoc()) {
                if (password_verify($password, $row['PasswordUsuario'])) {
                    
                    if ($row['Rol'] === 'Admin') {
                        $_SESSION['IdAdmin'] = $row['IdUsuario'];
                        $_SESSION['NombreAdmin'] = $row['NombreUsuario'];
                        $destino = "OpcionesAdmin.php"; 
                    } else {
                        $_SESSION['IdUsuario'] = $row['IdUsuario'];
                        $_SESSION['NombreUsuario'] = $row['NombreUsuario'];
                        $destino = "index.php"; 
                    }

                    if (isset($_POST['remember'])) {
                        setcookie(REMEMBER_COOKIE_NAME, $row['IdUsuario'], time() + 60 * 60 * 24 * 30, '/');
                    } else {
                        clearRememberCookie();
                    }

                    $stmt->close();
                    header("Location: $destino");
                    exit();
                } else {
                    $error = "Correo o contraseña incorrectos";
                }
            } else {
                $error = "Correo o contraseña incorrectos";
            }
            if (isset($stmt) && $stmt) { $stmt->close(); }
        }
    } // <--- ESTA ES LA LLAVE DE CIERRE QUE FALTABA
?>

<!DOCTYPE html>
<html lang="es">
    <head>
        <title>FitNotes</title>
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <link rel="stylesheet" type="text/css" href="style/style.css?v=<?php echo time(); ?>">
    </head>
    <body>
        <div class="login-container">
            <h1 class="app-title" style="margin-bottom: 30px;">FitNotes</h1>

            <div class="caja-formulario">
                <?php if(isset($_GET['mensaje'])) echo "<div class='msg-exito'>¡Cuenta creada!</div>"; ?>
                <?php if($error != "") echo "<div class='msg-error'>$error</div>"; ?>

                <form method="POST">
                    <input type="email" name="correo" class="input-form" placeholder="Correo" required>
                    <input type="password" name="password" class="input-form" placeholder="Contraseña" required>
                    
                    <div class="checkbox-row" style="margin-bottom: 16px; display: flex; align-items: center; gap: 8px;">
                        <input type="checkbox" id="remember" name="remember">
                        <label for="remember" style="font-size: 14px; color: var(--text-gray); user-select: none;">Recordar sesión</label>
                    </div>
                    
                    <button type="submit" class="btn-enviar">Entrar</button>
                </form>

                <p style="text-align: center; margin-top: 15px; font-size: 14px;">
                    <a href="registro.php" style="color: var(--text-gray); text-decoration: none;">Crear cuenta</a>
                </p>
            </div>
        </div>
    </body>
</html>