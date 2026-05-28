<?php
    session_start();
    if(!isset($_SESSION['IdUsuario'])){
    header("Location: login.php");
    exit();
    }
    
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
        <?php
            $sesion = "Full body";
            $cantidadEjercicios = 4;
            $ejercicio1 = "Press banca";
            $maquinaEjercicio1 = "Máquina Smith";
            $asientoMaquina = 3;
            $respaldo = 2;
            $series = 4;
            $serieActual = 1;
            $tipoSerie = "RIR 2";
            
        ?>

        <div>
            <h1>Sesión de enrenamiento</h1>
            <?php echo $sesion; ?>-<?php $cantidadEjercicios;?>
        </div>

        <div>
            <p><?php echo $ejercicio1; ?></p>
            <?php echo $maquinaEjercicio1; ?>/<?php $asientoMaquina; ?>/<?php $respaldo;?>

            <span>
                <p>Series</p><br>
                <?php echo $series; ?>
            </span>

            <span>
                <p>Tipo</p><br>
                <?php $tipoSerie;?>
            </span>

            <span>
                <button type="button">Configurar Ejercicio</button><!-- Para cambiar series, tipo y ultimo(que no lo entiendo)-->
            </span>
        </div>

        <div>
            <p>Registro de series</p>
            <span>
                <?php $numeroSerie; ?>Serie actual <button type="button">Registrar > </button>
            </span>

            <span>
                <?php $numeroSerie; ?>Pendiente
            </span>

            <span>
                <?php $numeroSerie; ?>Pendiente
            </span>

            <span>
                <?php $numeroSerie; ?>Pendiente
            </span>

            <span>
                <button type="button">+ Agregar serie</button><!--inecesario, ya existe en configurar ejercicio-->
            </span>
        </div>

        <div>
            <p>Descanso</p>
            <span> icono del reloj </span>
            <span> cronometro </span>
            <span> <?php echo "Se ha acabado el tiempo";?>
        </div>

        <div>
            <span>
                <button type="button"> -> Finalizar y siguiente<button>
            </span>

            <span>
                <button type="button">Cambiar ejercicio</button>
            </span>
        </div>

        <nav class="bottom-nav">
            <a href="index.php" class="nav-item">
                <span class="icon">🏠</span>
                <span class="text">Inicio</span>
            </a>
            <a href="entrenamiento.php" class="nav-item active">
                <span class="icon">🏋️</span>
                <span class="text">Entreno</span>
            </a>
            <a href="horario.php" class="nav-item">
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