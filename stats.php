<?php
    include("Config/FitNotesDB.php");
    $db = conectarDB();
?>

<!DOCTYPE html>
<html>

    <head>
        <title>FitNotes</title>
        <meta charset="UTF-8">
        <link rel="stylesheet" type="text/css" href="style/style.css">
    </head>

    <body>
        <?php
            $sesiones = 20; // Ejemplo de número de sesiones realizadas
            $promedioRendimiento = 6.6; // Ejemplo de promedio de rendimiento
            
            $ejercicio1 = "Press de banca";
            $numeroSesionesEjercicio1 = 6; // Número de sesiones para el ejercicio 1
            $repeticionesEjercicio1 = 10; // Número de repeticiones para el ejercicio 1
            $pesoEjercicio1 = 95; // Peso máximo levantado en kg para el ejercicio 1
            $pesoAnteriorEjercicio1 = 90; // Peso máximo anterior levantado en kg para el ejercicio 1 en la sesión anterior
            $volumenEjercicio1 = $pesoEjercicio1 * $numeroSesionesEjercicio1 * $repeticionesEjercicio1; // Volumen total levantado (peso x series x repeticiones)
            $rendimientoEjercicio1 = 7.5; // Ejemplo de rendimiento para el ejercicio 1

            $ejercicio2 = "Sentadillas";
            $numeroSesionesEjercicio2 = 5; // Número de sesiones para el ejercicio 2
            $repeticionesEjercicio2 = 8; // Número de repeticiones para el ejercicio 2
            $pesoEjercicio2 = 125; // Peso máximo levantado en kg para el ejercicio 2
            $pesoAnteriorEjercicio2 = 120; // Peso máximo anterior levantado en kg para el ejercicio 2 en la sesión anterior
            $volumenEjercicio2 = $pesoEjercicio2 * $numeroSesionesEjercicio2 * $repeticionesEjercicio2; // Volumen total levantado (peso x series x repeticiones)
            $rendimientoEjercicio2 = 5.0; // Ejemplo de rendimiento para el ejercicio 2

            $ejercicio3 = "Press militar";
            $numeroSesionesEjercicio3 = 4; // Número de sesiones para el ejercicio 3
            $repeticionesEjercicio3 = 12; // Número de repeticiones para el ejercicio 3
            $pesoEjercicio3 = 55; // Peso máximo levantado en kg para el ejercicio 3
            $pesoAnteriorEjercicio3 = 50; // Peso máximo anterior levantado en kg para el ejercicio 3 en la sesión anterior
            $volumenEjercicio3 = $pesoEjercicio3 * $numeroSesionesEjercicio3 * $repeticionesEjercicio3; // Volumen total levantado (peso x series x repeticiones)
            $rendimientoEjercicio3 = 6.5; // Ejemplo de rendimiento para el ejercicio 3

            $ejercicio4 = "Remo con barra";
            $numeroSesionesEjercicio4 = 4; // Número de sesiones para el ejercicio 4
            $repeticionesEjercicio4 = 10; // Número de repeticiones para el ejercicio 4
            $pesoEjercicio4 = 80; // Peso máximo levantado en kg para el ejercicio 4
            $pesoAnteriorEjercicio4 = 75; // Peso máximo anterior levantado en kg para el ejercicio 4 en la sesión anterior
            $volumenEjercicio4 = $pesoEjercicio4 * $numeroSesionesEjercicio4 * $repeticionesEjercicio4; // Volumen total levantado (peso x series x repeticiones)
            $rendimientoEjercicio4 = 7.2; // Ejemplo de rendimiento para el ejercicio 4
        ?>

        <div>
            <h1>Estadísticas</h1>
            <p>Tu progreso y rendimiento</p>
        </div>

        <div>
            <!-- Agregar filtros por fecha -->
            <span>
                <p>📈Promedio de rendimiento</p>
                <?php
                    echo "+" . $promedioRendimiento . "%";
                ?>
                <p>Últimos 30 días</p><!-- según el filtro de fecha -->
            </span>

            <span>
                <p>🏆Sesiones</p>
                <?php
                    echo $sesiones;
                ?>
                <p>Este mes</p><!-- según el filtro de fecha -->
            </span>
        </div>

        <div>
            <p>Rendimiento por ejercicio</p> <!-- Agregar filtro por ejercicios aislados o por rutinas -->
            <span>
                <p>Ejercicio: <?php echo $ejercicio1; ?></p>
                <?php echo $numeroSesionesEjercicio1; ?> <p>sesiones registradas</p>
                <?php echo $pesoEjercicio1 . " kg"; ?>
                <?php echo "+" . $rendimientoEjercicio1 . "%"; ?>
                <p>Máximo peso anterior: <?php echo $pesoAnteriorEjercicio1 . " kg"; ?></p>
                <p>Máximo peso levantado: <?php echo $pesoEjercicio1 . " kg"; ?></p>
                <p>Volumen total: <?php echo $volumenEjercicio1 . " kg"; ?></p>
            </span>
            <span>
                <p>Ejercicio: <?php echo $ejercicio2; ?></p>
                <?php echo $numeroSesionesEjercicio2; ?> <p>sesiones registradas</p>
                <?php echo $pesoEjercicio2 . " kg"; ?>
                <?php echo "+" . $rendimientoEjercicio2 . "%"; ?>
                <p>Máximo peso anterior: <?php echo $pesoAnteriorEjercicio2 . " kg"; ?></p>
                <p>Máximo peso levantado: <?php echo $pesoEjercicio2 . " kg"; ?></p>
                <p>Volumen total: <?php echo $volumenEjercicio2 . " kg"; ?></p>
            </span>
            <span>
                <p>Ejercicio: <?php echo $ejercicio3; ?></p>
                <?php echo $numeroSesionesEjercicio3; ?> <p>sesiones registradas</p>
                <?php echo $pesoEjercicio3 . " kg"; ?>
                <?php echo "+" . $rendimientoEjercicio3 . "%"; ?>
                <p>Máximo peso anterior: <?php echo $pesoAnteriorEjercicio3 . " kg"; ?></p>
                <p>Máximo peso levantado: <?php echo $pesoEjercicio3 . " kg"; ?></p>
                <p>Volumen total: <?php echo $volumenEjercicio3 . " kg"; ?></p>
            </span>
            <span>
                <p>Ejercicio: <?php echo $ejercicio4; ?></p>
                <?php echo $numeroSesionesEjercicio4; ?> <p>sesiones registradas</p>
                <?php echo $pesoEjercicio4 . " kg"; ?>
                <?php echo "+" . $rendimientoEjercicio4 . "%"; ?>
                <p>Máximo peso anterior: <?php echo $pesoAnteriorEjercicio4 . " kg"; ?></p>
                <p>Máximo peso levantado: <?php echo $pesoEjercicio4 . " kg"; ?></p>
                <p>Volumen total: <?php echo $volumenEjercicio4 . " kg"; ?></p>
            </span>
        </div>
        <div>
            <p>Metas del mes</p>
            <span>
                <?php echo $ejercicio1; ?>:<?php echo $pesoEjercicio1;?>/<?php echo $pesoEjercicio1 + 5; ?> kg
                <!-- Agregar barra de progreso visual para mostrar el avance hacia la meta -->
                <!-- Agregar iconos de: !casi logrado¡, ¡logrado! -->
            </span>
            <span>
                <?php echo $ejercicio2; ?>:<?php echo $pesoEjercicio2;?>/<?php echo $pesoEjercicio2 + 5; ?> kg
                <!-- Agregar barra de progreso visual para mostrar el avance hacia la meta -->
                <!-- Agregar iconos de: !casi logrado¡, ¡logrado! -->
            </span>
            <span>
                <?php echo $ejercicio3; ?>:<?php echo $pesoEjercicio3;?>/<?php echo $pesoEjercicio3 + 5; ?> kg
                <!-- Agregar barra de progreso visual para mostrar el avance hacia la meta -->
                <!-- Agregar iconos de: !casi logrado¡, ¡logrado! -->
            </span>
            <span>
                <?php echo $ejercicio4; ?>:<?php echo $pesoEjercicio4;?>/<?php echo $pesoEjercicio4 + 5; ?> kg
                <!-- Agregar barra de progreso visual para mostrar el avance hacia la meta -->
                <!-- Agregar iconos de: !casi logrado¡, ¡logrado! -->
            </span>
        </div>

        <div>
            <p>Peso corporal</p>
            <span>
                <p>Peso actual: 78.5 kg</p>
                <p>Meta de peso: 75 kg</p>
                <p>Cambio de este mes: 📈 +0.5 kg</p><!-- si hubo subida pintar de rojo, si hubo bajada pintar de verde-->
            </span>
        </div>

        <div>
            <p>Récords personales</p>
            <span><?php echo $ejercicio1; ?>: <?php echo $pesoEjercicio1; ?> kg</span>
            <span><?php echo $ejercicio2; ?>: <?php echo $pesoEjercicio2; ?> kg</span>
            <span><?php echo $ejercicio3; ?>: <?php echo $pesoEjercicio3; ?> kg</span>
            <span><?php echo $ejercicio4; ?>: <?php echo $pesoEjercicio4; ?> kg</span>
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
        <a href="stats.php" class="nav-item active">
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