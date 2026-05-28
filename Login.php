<?php
    session_start();

    include("Config/FitNotesDB.php");
    $db = conectarDB();

    const REMEMBER_COOKIE_NAME = 'FitNotesRemember';
    const REMEMBER_COOKIE_SECRET = 'FitNotesSecret2026';

    function clearRememberCookie() {
        setcookie(REMEMBER_COOKIE_NAME, '', time() - 3600, '/');
    }

    function restoreSessionFromCookie($db) {
        if (empty($_COOKIE[REMEMBER_COOKIE_NAME])) {
            return false;
        }

        $parts = explode(':', $_COOKIE[REMEMBER_COOKIE_NAME]);
        if (count($parts) !== 3) { 
            clearRememberCookie();
            return false;
        }

        [$userId, $rol, $token] = $parts;
        if (!ctype_digit($userId)) {
            clearRememberCookie();
            return false;
        }

        $expected = hash_hmac('sha256', $userId . ':' . $rol, REMEMBER_COOKIE_SECRET);
        if (!hash_equals($expected, $token)) {
            clearRememberCookie();
            return false;
        }

        $userId = intval($userId);
        $sql = "SELECT IdUsuario, NombreUsuario, Rol FROM Usuario WHERE IdUsuario = $userId";
        $result = $db->query($sql);
        
        if ($row = $result->fetch_assoc()) {
            // CORREGIDO: Buscamos 'admin' en minúsculas como en tu base de datos
            if ($row['Rol'] === 'admin') {
                $_SESSION['IdAdmin'] = $row['IdUsuario'];
                $_SESSION['NombreAdmin'] = $row['NombreUsuario'];
            } else {
                $_SESSION['IdUsuario'] = $row['IdUsuario'];
                $_SESSION['NombreUsuario'] = $row['NombreUsuario'];
            }
            return true;
        }

        clearRememberCookie();
        return false;
    }

    // Si no hay sesión activa, intenta restaurarla desde la cookie
    if (!isset($_SESSION['IdUsuario']) && !isset($_SESSION['IdAdmin'])) {
        restoreSessionFromCookie($db);
    }

    // Redirecciones automáticas si ya está logueado
    if (isset($_SESSION['IdAdmin'])) {
        header("Location: opciones_admin.php"); // CORREGIDO: Al panel de opciones
        exit();
    }
    if (isset($_SESSION['IdUsuario'])) {
        header("Location: index.php"); 
        exit();
    }

    $error = "";

    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $correo = $db->real_escape_string($_POST['correo']);
        $password = $_POST['password'];

        $sql = "SELECT * FROM Usuario WHERE CorreoUsuario = '$correo'";
        $result = $db->query($sql);

        if ($row = $result->fetch_assoc()) {
            if (password_verify($password, $row['PasswordUsuario'])) {
                
                // CORREGIDO: Ambos 'admin' ahora están en minúsculas y redirigen a opciones_admin.php
                if ($row['Rol'] === 'admin') {
                    $_SESSION['IdAdmin'] = $row['IdUsuario'];
                    $_SESSION['NombreAdmin'] = $row['NombreUsuario'];
                    $destino = "OpcionesAdmin.php"; 
                } else {
                    $_SESSION['IdUsuario'] = $row['IdUsuario'];
                    $_SESSION['NombreUsuario'] = $row['NombreUsuario'];
                    $destino = "index.php"; 
                }

                if (isset($_POST['remember'])) {
                    $token = hash_hmac('sha256', $row['IdUsuario'] . ':' . $row['Rol'], REMEMBER_COOKIE_SECRET);
                    setcookie(REMEMBER_COOKIE_NAME, $row['IdUsuario'] . ':' . $row['Rol'] . ':' . $token, time() + 60 * 60 * 24 * 30, '/');
                } else {
                    clearRememberCookie();
                }

                header("Location: $destino");
                exit();
            } else {
                $error = "Contraseña incorrecta";
            }
        } else {
            $error = "Correo incorrecto";
        }
    }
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