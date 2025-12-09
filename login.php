<?php
    session_start();
    // Mostrar errores es útil durante el desarrollo, pero se recomienda desactivar en producción
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
    
    // Asegúrate de que este archivo connect.php esté actualizado para la BD 'TeamPay'
    require ("connect.php");
    
    // 1. Obtener datos del formulario
    $usuario = $_POST["email"];
    $pass = $_POST["password"];

    // 2. Buscar al usuario por email en la base de datos
    $q=mysqli_query($conn,"SELECT id_usuario, nombre, rol, password_hash FROM usuarios WHERE email = '".$usuario."' LIMIT 1");
    $userExist = mysqli_num_rows($q);
    
    if($userExist > 0){
        $r=mysqli_fetch_assoc($q);
        $hash = $r["password_hash"];
        
        // 3. Verificar la contraseña cifrada
        if(password_verify($pass,$hash)){

            // ÉXITO: INICIO DE SESIÓN
            session_regenerate_id(true);
			$sesion_id=session_id();

            // 4. Guardar información CLAVE en la sesión
            $_SESSION["autenticado"] = "si";
            $_SESSION["nombre"] = $r["nombre"];
            $_SESSION["rol"] = $r["rol"];
            $_SESSION["id_usuario"] = $r["id_usuario"];
           
            // 5. Lógica de Redirección según el ROL
            $rol = $_SESSION["rol"];
            
            if($rol == 'ceo' || $rol == 'secretario' || $rol == 'tesorero'){
                // Administradores, Secretarios y Tesoreros van al Reporte General
                header('location:admin/reporte.php');
            } else {
                // Miembros regulares van a su formulario de Pago Personal
                header('location:main.php');
            }
            
            exit;
            
        }else{
            // Contraseña incorrecta
            header('location:index.php?error=2');
        }
    }else{
        // Usuario no encontrado
        header('location:index.php?error=1');
    }
?>