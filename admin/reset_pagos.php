<?php
session_start();
// 1. CONTROL DE ACCESO (Solo CEO)
if(!isset($_SESSION["autenticado"]) || $_SESSION["rol"] != 'ceo'){
    // Si no está autenticado o no es el CEO, denegar acceso
    header('Location:../index.php?error=3');
    exit;
}

// 2. Conexión a la Base de Datos
require("../connect.php"); //

// 3. Ejecutar el Reinicio (Vaciar la tabla 'pagos')
// TRUNCATE TABLE es la forma más rápida de borrar todos los datos de una tabla y reiniciar el contador AUTO_INCREMENT
$sql_reset = "TRUNCATE TABLE pagos";

if (mysqli_query($conn, $sql_reset)) {
    // Éxito: Redirigir de vuelta al reporte con mensaje de éxito
    header('Location:reporte.php?reset_status=success');
} else {
    // Error en la base de datos
    header('Location:reporte.php?reset_status=error');
}

mysqli_close($conn);
?>