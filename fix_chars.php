<?php
include('Config/FitNotesDB.php');
$db = conectarDB();

$db->query("UPDATE ejercicio SET NombreEjercicio = REPLACE(NombreEjercicio, '¾', 'ó')");
$db->query("UPDATE ejercicio SET NombreEjercicio = REPLACE(NombreEjercicio, 'Ý', 'í')");
$db->query("UPDATE ejercicio SET NombreEjercicio = REPLACE(NombreEjercicio, 'Ú', 'é')");
$db->query("UPDATE ejercicio SET NombreEjercicio = REPLACE(NombreEjercicio, 'ß', 'á')");
$db->query("UPDATE ejercicio SET NombreEjercicio = REPLACE(NombreEjercicio, 'Þ', 'Í')");

$db->query("UPDATE ejercicio SET GrupoMuscular = REPLACE(GrupoMuscular, '¾', 'ó')");
$db->query("UPDATE ejercicio SET GrupoMuscular = REPLACE(GrupoMuscular, 'Ý', 'í')");

echo "Fixed characters!";
?>
