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
            $litroTomado = 1.5;
            $litroDiario = 3;
            $caloriasQuemadas = 500;
            $tiempoSesion = "1 hora";
            $numeroLocker = 12;
            $rutina = "Espalda & biceps";
            $ejercicio1 = "Remo con barra";
            $ejercicio2 = "Jalones al pecho";
            $ejercicio3 = "Curl con bara";
            $serie1 = "4 series de 10 repeticiones";
            $serie2 = "3 series de 12 repeticiones";
            $serie3 = "3 series de 15 repeticiones";
        ?>
    

    <div class="bienvenida">
        <h1>Hola, Atleta 💪</h1>
        <?php 
        
        echo strftime("%A, %d de %B de %Y"); 

        ?>
    </div>
        
    <div class="estadisticas">
        
        <div class="cuadroAgua"> 
            <span>  <p>Agua de hoy</p> </span>
            <span><?php echo $litroTomado . '/' . $litroDiario;?></span>
        </div>

        <div class="cuadroCalorias">
            <span><p>Calorias quemadas</p></span>
            <span><?php echo $caloriasQuemadas;?></span>
        </div>
        
        <div class="cuadroTiempo">
            <span><p>Tiempo de sesion</p></span>
            <span><?php echo $tiempoSesion;?></span>
            <span>Duración</span>
        </div>

        <div class="cuadroLocker" onclick="cambiarLocker()">
        <span><p>Locker</p></span>
        <span><?php echo $numeroLocker;?></span>
        <span>Toca para cambiar</span>
        </div>

    </div>
    
    <br>

    <div class="claseRutina">
        <span><?php echo $rutina . "<br>"?></span>
        <span><?php echo strftime("%A")?></span>
        <br>
        <span><?php echo $ejercicio1 . "<br>"?></span>
        <span><?php echo $serie1?></span>
        <br>
        <span><?php echo $ejercicio2 . "<br>"?></span>
        <span><?php echo $serie2?></span>
        <br>
        <span><?php echo $ejercicio3 . "<br>"?></span>
        <span><?php echo $serie3?></span>
        <br>
        <a href="entrenamiento.php" class="boton">Comenzar entrenamiento</a>

    </div>
    
    <div class = "progresoSemanal">
        
        <span><p>Progreso semanal 🏆</p></span>
        <span>Entrenamiento <br></span>
        <span>Meta Peso</span>
    
    </div>


    <nav class="bottom-nav">
        <a href="index.php" class="nav-item active">
            <span class="icon">🏠</span>
            <span class="text">Inicio</span>
        </a>
        <a href="entrenamiento.php" class="nav-item">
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


    <script>
    function cambiarLocker() {
        let $numeroLocker = prompt("Número de locker:");
        if($numeroLocker) alert("Locker cambiado a: " + $numeroLocker);
    }
    </script>

</body>
</html>