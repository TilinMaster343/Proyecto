<?php
  include("Config/FitNotesDB.php");
    $db = conectarDB();
?>

<!DOCTYPE html>
<html>

<head>
    <title>FITNOTES</title>
    <meta charset="UTF-8">
    <link rel="stylesheet" type="text/css" href="style/style.css">
</head>

<body>

<h1>This is a Heading</h1>
<p>Tu progreso y rendimiento</p>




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

</body>
</html>