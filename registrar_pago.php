<?php
session_start();
// 1. Control de Acceso: Solo miembros con sesión activa y rol 'miembro' pueden registrar pagos
if (!isset($_SESSION["autenticado"]) || $_SESSION["rol"] != 'miembro') {
    // Si no cumple los requisitos, lo redirige de vuelta al login
    header('Location:index.php?error=3');
    exit;
}

// Necesitamos la conexión a la base de datos TeamPay
require("connect.php");

// 2. Obtener y sanear los datos del formulario (POST)
// Usamos (int) o (float) para asegurar que los valores sean números.
$id_usuario = (int)$_POST['id_usuario'];
$semana = (int)$_POST['semana'];
$anio = (int)$_POST['anio'];
$monto_pagado = (float)$_POST['monto'];
$fecha_registro = date('Y-m-d'); // La fecha de hoy, cuando se registra el pago

// 3. Lógica para determinar si el pago incluye mora
// Si el monto es $110, asumimos que incluye $10 de mora (es_mora = 1)
$es_mora = ($monto_pagado == 110.00) ? 1 : 0;

// 4. Verificar que no exista un pago duplicado para esta semana y este usuario
// Esto previene que un usuario registre el mismo pago varias veces.
$q_check = mysqli_query($conn, "SELECT id_pago FROM pagos WHERE id_usuario = $id_usuario AND semana = $semana AND anio = $anio LIMIT 1");

if (mysqli_num_rows($q_check) > 0) {
    // Si ya existe un registro, redirigimos a main.php con un mensaje de error
    header('Location:main.php?status=error_duplicado');
    exit;
}

// 5. Construir y ejecutar la consulta de INSERCIÓN
$sql = "INSERT INTO pagos (id_usuario, semana, anio, fecha_pago, monto_pagado, es_mora) 
        VALUES (
            $id_usuario, 
            $semana, 
            $anio, 
            '$fecha_registro', 
            $monto_pagado, 
            $es_mora
        )";

if (mysqli_query($conn, $sql)) {
    // Éxito: Redirigir de vuelta a main.php con mensaje de éxito
    header('Location:main.php?status=success');
} else {
    // Error en la base de datos
    // Podrías registrar el error para debug: mysqli_error($conn)
    header('Location:main.php?status=error_bd');
}

mysqli_close($conn);
?>