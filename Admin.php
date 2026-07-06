<?php
    
    session_start();
   if (!isset($_SESSION['IdAdmin'])) {
        header("Location: Login.php"); 
        exit();
    }

    // 2. Si ES administrador, pero su modo activo no es 'Admin' (es decir, eligió Atleta) -> Lo mandamos al Index
    if (!isset($_SESSION['ModoActivo']) || $_SESSION['ModoActivo'] !== 'Admin') {
        header("Location: index.php"); 
        exit();
    }

    include("Config/FitNotesDB.php");
    $db = conectarDB();

    $error_borrado = "";

    // LÓGICA PARA ELIMINAR USUARIO
    if (isset($_GET['eliminar'])) {
        $id_a_eliminar = (int)$_GET['eliminar'];
        
        try {
            $stmt = $db->prepare("DELETE FROM usuario WHERE IdUsuario = ?");
            $stmt->bind_param("i", $id_a_eliminar);
            
            if ($stmt->execute()) {
                $stmt->close();
                header("Location: Admin.php?mensaje=eliminado");
                exit();
            } else {
                $error_borrado = "No se pudo eliminar el usuario.";
                $stmt->close();
            }
        } catch (mysqli_sql_exception $e) {
            $error_borrado = "No se puede eliminar este atleta porque tiene historial o datos asociados en el sistema.";
        }
    }

    // CONSULTA: Traemos los campos necesarios de los atletas
    $id_admin_actual = (int)$_SESSION['IdAdmin'];
    $sql_usuarios = "SELECT IdUsuario, NombreUsuario, ApellidoUsuario, CorreoUsuario, FechaNacimiento 
                     FROM usuario 
                     WHERE (Rol = 'atleta' OR Rol IS NULL OR Rol = '') 
                     AND IdUsuario != ?";
    
    $stmt_usuarios = $db->prepare($sql_usuarios);
    $stmt_usuarios->bind_param("i", $id_admin_actual);
    $stmt_usuarios->execute();
    $resultado_usuarios = $stmt_usuarios->get_result();
?>

<!DOCTYPE html>
<html lang="es">
    <head>
        <title>FitNotes - Panel de Usuarios Completo</title>
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <link rel="stylesheet" type="text/css" href="style/style.css?v=<?php echo time(); ?>">
        
        <style>
            .tabla-contenedor { width: 100%; overflow-x: auto; margin-top: 20px; }
            .tabla-usuarios { width: 100%; border-collapse: collapse; font-size: 13px; text-align: left; }
            .tabla-usuarios th, .tabla-usuarios td { padding: 10px 8px; border-bottom: 1px solid #ddd; }
            .tabla-usuarios th { background-color: #f8f9fa; color: #333; font-weight: bold; }
            .btn-accion { padding: 5px 10px; text-decoration: none; border-radius: 4px; font-size: 11px; display: inline-block; font-weight: bold; }
            .btn-eliminar { background-color: #d9534f; color: white; }
        </style>
    </head>
    <body>
        <div class="login-container" style="max-width: 900px;">
            <h1 class="app-title" style="margin-bottom: 10px;">FitNotes Admin</h1>
            <p style="text-align: center; color: var(--text-gray); margin-bottom: 20px;">
                Panel Global: Control y Datos de Atletas Registrados
            </p>

            <div class="caja-formulario">
                
                <?php if(isset($_GET['mensaje']) && $_GET['mensaje'] == 'eliminado') : ?>
                    <div class='msg-exito' style="margin-bottom: 15px;">¡Usuario eliminado correctamente!</div>
                <?php endif; ?>

                <?php if($error_borrado != "") : ?>
                    <div class='msg-error' style="margin-bottom: 15px;"><?php echo $error_borrado; ?></div>
                <?php endif; ?>

                <div class="tabla-contenedor">
                    <table class="tabla-usuarios">
                        <thead>
                            <tr>
                                <th style="width: 50px;">ID</th>
                                <th>Nombre Completo</th>
                                <th>Correo Electrónico</th>
                                <th>Fecha Nacimiento</th>
                                <th style="text-align: center;">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($resultado_usuarios && $resultado_usuarios->num_rows > 0) : ?>
                                <?php while ($usuario = $resultado_usuarios->fetch_assoc()) : ?>
                                    <tr>
                                        <td><strong>#<?php echo $usuario['IdUsuario']; ?></strong></td>
                                        <td><?php echo htmlspecialchars($usuario['NombreUsuario'] . " " . $usuario['ApellidoUsuario']); ?></td>
                                        <td><?php echo htmlspecialchars($usuario['CorreoUsuario']); ?></td>
                                        <td>
                                            <?php 
                                                echo ($usuario['FechaNacimiento'] && $usuario['FechaNacimiento'] != '0000-00-00') 
                                                    ? htmlspecialchars($usuario['FechaNacimiento']) 
                                                    : "<span style='color:#bbb; font-style:italic;'>No registrada</span>"; 
                                            ?>
                                        </td>
                                        <td style="text-align: center;">
                                            <a href="Admin.php?eliminar=<?php echo $usuario['IdUsuario']; ?>" 
                                               class="btn-accion btn-eliminar" 
                                               onclick="return confirm('¿Estás completamente seguro de eliminar a este usuario? Esta acción no se puede deshacer.');">
                                                Eliminar Atleta
                                            </a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else : ?>
                                <tr>
                                    <td colspan="5" style="text-align: center; color: var(--text-gray); padding: 30px;">
                                        No hay atletas registrados actualmente en la base de datos.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div style="text-align: center; margin-top: 25px;">
                    <a href="OpcionesAdmin.php" style="color: var(--text-gray); text-decoration: none; font-size: 14px; font-weight: bold;">
                        ← Volver al Panel de Opciones
                    </a>
                </div>

            </div>
        </div>
    </body>
</html>