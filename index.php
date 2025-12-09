<?php
  session_start();
  // Lógica para mostrar mensajes de error
  $textError = '';
  if(isset($_GET["error"])){
    if($_GET["error"]=='1'){
      $textError="Usuario no encontrado. Verifica tu correo.";
    }elseif($_GET["error"]=='2'){
      $textError="La contraseña no coincide.";
    }elseif($_GET["error"]=='3'){
      $textError="Acceso denegado. Inicia sesión para continuar.";
    }else{
      $textError="Ha ocurrido un error desconocido.";
    }
  }
  
  // Si ya está logueado, lo redirigimos inmediatamente a su página
  if(isset($_SESSION["autenticado"]) && $_SESSION["autenticado"] == "si"){
      $rol = $_SESSION["rol"] ?? 'miembro';
      if($rol == 'ceo' || $rol == 'secretario' || $rol == 'tesorero'){
          header('location:admin/reporte.php'); 
      } else {
          header('location:main.php');
      }
      exit;
  }
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="TeamPay - Acceso al sistema de control de cuotas de tu equipo.">
  <title>TeamPay | Iniciar Sesión</title>
  
  <link rel="icon" type="image/png" href="https://placehold.co/32x32.png?text=TP">
  
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
  
  <link rel="stylesheet" href="assets/css/custom.css">
</head>
<body class="bg-light">
  
  <main class="container d-flex justify-content-center align-items-center" style="min-height: 100vh;">
    <div class="row w-100">
      <div class="col-sm-10 col-md-8 col-lg-5 mx-auto">
        <section class="card shadow-lg p-4 p-md-5">
          <div class="card-body">
            <h1 class="h3 text-center mb-4 fw-bold">TeamPay 💰</h1>
            <p class="text-center text-muted mb-4">Acceso al Control de Cuotas Semanales</p>

            <form action="login.php" method="POST" id="loginForm" novalidate>
              
              <div class="mb-3">
                <label for="loginEmail" class="form-label">Correo electrónico</label>
                <input type="email" class="form-control" id="loginEmail" name="email" required 
                       value="@teampay.com" placeholder="ejemplo@equipo.com">
              </div>

              <div class="mb-3">
                <label for="loginPassword" class="form-label">Contraseña</label>
                <input type="password" class="form-control" id="loginPassword" name="password" required 
                       value="123456" placeholder="******">
              </div>

              <div class="mb-3 form-check">
                <input class="form-check-input" type="checkbox" value="1" id="rememberCheck" name="remember">
                <label class="form-check-label" for="rememberCheck">Recordarme</label>
              </div>

              <div class="d-grid gap-2">
                <button type="submit" class="btn btn-primary" id="btnLogin">Iniciar sesión</button>
              </div>

              <p id="loginError" class="form-text mt-3 mb-0 p-2 text-danger fw-semibold text-center">
                <?php echo $textError; ?>
              </p>
            </form>
          </div>
        </section>
      </div>
    </div>
  </main>
  
  <script src="https://code.jquery.com/jquery-3.7.1.min.js" crossorigin="anonymous"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="assets/js/app.js"></script>

</body>
</html>