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
    <?php
        $nombre = "Juan Pérez";
        $edad = 25;
        $peso = 78.5; // en kg
        $altura = 175; // en cm
        $imc = $peso / ($altura * $altura); // Cálculo del IMC
        //Medidas corporales
        $pecho = 100; // en cm
        $cintura = 80; // en cm
        $brazo = 38; // en cm
        $pierna = 58; // en cm
        $litrosAguaConsumido = 2.5; // litros consumidos hoy
        $litrosAguaRecomendados = 3; // litros diarios recomendados
    ?>

    <div>
        <h1>Mi perfil</h1>
        <p>Datos personales y métricas</p>
    </div>

    <div>
        <?php
            echo $nombre . "<br>";
            echo "Edad: " . $edad . " años<br>";
        ?>
    </div>

    <div>
        <p>Métricas corporales</p>
        <?php
            echo "Peso: " . $peso . " kg<br>";
            echo "Altura: " . $altura . " cm<br>"; 
        ?>
    </div>

    <div>
        <p>Medidas corporales</p>
        <?php
            echo "Pecho: " . $pecho . " cm<br>";
            echo "Cintura: " . $cintura . " cm<br>";
            echo "Brazo: " . $brazo . " cm<br>";
            echo "Pierna: " . $pierna . " cm<br>";
        ?>
    </div>

    <div>
        <p>Consumo de agua hoy</p>
        <?php
            echo "Litros consumidos: " . $litrosAguaConsumido . "<br>";
            echo "Litros recomendados: " . $litrosAguaRecomendados . "<br>";
        ?>
        //aplicar jvascript para mostrar un mensaje si el consumo es menor al recomendado
    </div>

    <nav class="bottom-nav">
        <a href="index.php" class="nav-item">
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
        <a href="perfil.php" class="nav-item active">
            <span class="icon">👤</span>
            <span class="text">Perfil</span>
        </a>
        <a href="logout.php" class="nav-item">
        <span class="icon">🚪</span>
        <span class="text" style="color: var(--red);">Salir</span>
        </a>
        
    </nav>
</body>
</html>