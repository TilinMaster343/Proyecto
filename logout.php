<?php
// 1. Buscamos la sesión actual del atleta
session_start();

// 2. Vaciamos todas las variables (borramos la llave)
session_unset();

// 3. Destruimos la sesión por completo del servidor
session_destroy();

// 4. Borramos la cookie de recordar sesión
setcookie('FitNotesRemember', '', time() - 3600, '/');

// 5. Lo pateamos de vuelta a la pantalla de Login
header("Location: Login.php");
exit();
?>