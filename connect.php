<?php
// Configuración de la conexión a la base de datos MySQL
// Parámetros: servidor, usuario, contraseña, nombre_bd
$conn = mysqli_connect('localhost','root','','TeamPay');

// Opcional: Manejo de errores de conexión (útil para desarrollo)
if (mysqli_connect_errno()) {
    die("Fallo al conectar a MySQL: " . mysqli_connect_error());
}

// Establecer el juego de caracteres a utf8mb4
mysqli_set_charset($conn, "utf8mb4");

?>