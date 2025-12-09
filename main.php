<?php
  session_start();
  // Este código asume que el usuario es 'miembro'
  if(!isset($_SESSION["autenticado"])){
      // Si no hay sesión, regresa al login
      header('Location:index.php?error=3');
      exit;
  }
  
  // Las variables se llenarán desde 'login.php'
  $id_usuario = $_SESSION["id_usuario"] ?? 99; // ID de prueba
  $nombre_usuario = $_SESSION["nombre"] ?? "Miembro de Prueba";
  $rol_usuario = $_SESSION["rol"] ?? "miembro";

  // Control de acceso: si no es miembro, lo redirigimos a donde le toca
  if ($rol_usuario != 'miembro') {
    if ($rol_usuario == 'ceo' || $rol_usuario == 'tesorero' || $rol_usuario == 'secretario') {
        header('location:admin/reporte.php');
    } else {
        header('location:index.php?error=3');
    }
    exit;
  }

  // AHORA SÍ: Necesitamos la conexión a la base de datos TeamPay
  require ("connect.php"); 
  
  // Variables de tiempo para el formulario
  $semana_actual = date('W');
  $anio_actual = date('Y');
  $ya_pago_esta_semana = false; 

  // 1. Verificar si el miembro ya pagó esta semana
  $q_check = mysqli_query($conn, "SELECT id_pago FROM pagos WHERE id_usuario = $id_usuario AND semana = $semana_actual AND anio = $anio_actual LIMIT 1");
  if (mysqli_num_rows($q_check) > 0) {
      $ya_pago_esta_semana = true;
  }

  // 2. Obtener el historial completo de pagos del miembro (orden cronológico ascendente)
  // Usamos ASC para poder contarlos correctamente desde el más antiguo (Semana 1 Relativa)
  $sql_historial = "SELECT semana, anio, fecha_pago, monto_pagado, es_mora 
                    FROM pagos 
                    WHERE id_usuario = $id_usuario
                    ORDER BY anio ASC, semana ASC";
  $q_historial = mysqli_query($conn, $sql_historial);
  $pagos_absolutos = mysqli_fetch_all($q_historial, MYSQLI_ASSOC);

  // 3. Generar el índice de semana RELATIVA (Semana 1, 2, 3...)
  $pagos_historial_relativo = [];
  $contador_relativo = 1;

  foreach ($pagos_absolutos as $pago) {
      // Agregamos el nuevo campo 'semana_relativa'
      $pago['semana_relativa'] = $contador_relativo;
      $pagos_historial_relativo[] = $pago;
      $contador_relativo++;
  }

  // 4. Invertimos el arreglo para mostrar los pagos más recientes al principio (mejor UX)
  $pagos_historial = array_reverse($pagos_historial_relativo); 
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>TeamPay | Mi Cuota Semanal</title>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/custom.css"> 
</head>
<body class="bg-light">

<header class="sticky-top">
    <nav class="navbar navbar-expand-lg bg-primary navbar-dark" role="navigation" aria-label="Navegación Personal">
        <div class="container">
            <a class="navbar-brand" href="#">TeamPay 💰</a>
            <span class="navbar-text me-3">
                Hola, <?= htmlspecialchars($nombre_usuario); ?> (Miembro)
            </span>
            <a href="logout.php" id="btnLogout" class="btn btn-sm btn-outline-light">Salir</a>
        </div>
    </nav>
</header>

<main class="container my-5">
    <?php if(isset($_GET['status'])): ?>
      <div class="alert alert-<?php echo ($_GET['status'] == 'success') ? 'success' : 'danger'; ?> alert-dismissible fade show" role="alert">
        <?php 
          if ($_GET['status'] == 'success') {
            echo "✅ ¡Pago registrado con éxito! Consulta tu historial.";
          } elseif ($_GET['status'] == 'error_duplicado') {
            echo "❌ Error: Ya registraste un pago para esta semana.";
          } else {
            echo "❌ Error al intentar registrar el pago. Intenta de nuevo.";
          }
        ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
      </div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-lg-5">
            <div class="card shadow-sm">
                <div class="card-header bg-white">
                    <h2 class="h5 mb-0">Registro de Pago Semanal</h2>
                </div>
                <div class="card-body">
                    <?php if ($ya_pago_esta_semana): ?>
                        <div class="alert alert-success" role="alert">
                            ✅ ¡Felicidades! Ya registraste tu pago para la Semana <?= $semana_actual; ?>**.
                        </div>
                    <?php else: ?>
                        <p class="card-text text-muted">
                            Cuota: $100 MXN. Si estás atrasado, debes pagar $110 MXN (incluye $10 de mora).
                        </p>

                        <form action="registrar_pago.php" method="POST" id="formRegistroPago">
                            <input type="hidden" name="id_usuario" value="<?= $id_usuario; ?>">
                            <input type="hidden" name="semana" value="<?= $semana_actual; ?>">
                            <input type="hidden" name="anio" value="<?= $anio_actual; ?>">

                            <div class="mb-3">
                                <label for="monto" class="form-label fw-semibold">Monto Pagado ($MXN)</label>
                                <select class="form-select" id="monto" name="monto" required>
                                    <option value="" selected disabled>Selecciona la cantidad</option>
                                    <option value="100">100.00 MXN (Pago Normal)</option>
                                    <option value="110">110.00 MXN (Con Mora de $10.00)</option>
                                </select>
                            </div>

                            <button type="submit" class="btn btn-primary w-100">Registrar Pago</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card shadow-sm">
                <div class="card-header bg-white">
                    <h2 class="h5 mb-0">Mi Historial de Pagos</h2>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover small">
                            <thead>
                                <tr>
                                    <th>Semana</th>
                                    <th>Año</th>
                                    <th>Fecha de Registro</th>
                                    <th>Monto Pagado</th>
                                    <th>Mora</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($pagos_historial) > 0): ?>
                                    <?php foreach ($pagos_historial as $pago): ?>
                                    <tr>
                                        <td title="Semana real del año: <?= $pago['semana']; ?>">
                                            <?= htmlspecialchars($pago['semana_relativa']); ?>
                                        </td>
                                        <td><?= htmlspecialchars($pago['anio']); ?></td>
                                        <td><?= date('d-m-Y', strtotime($pago['fecha_pago'])); ?></td>
                                        <td class="fw-bold">$<?= number_format($pago['monto_pagado'], 2); ?></td>
                                        <td>
                                            <?php if ($pago['es_mora'] == 1): ?>
                                                <span class="badge text-bg-danger">Sí</span>
                                            <?php else: ?>
                                                <span class="badge text-bg-success">No</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" class="text-center text-muted">
                                            Aún no has registrado ningún pago. ¡El historial está en blanco!
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>