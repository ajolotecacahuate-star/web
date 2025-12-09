<?php
session_start();
// 1. CONTROL DE ACCESO (Solo Administradores)
$roles_admin = ['ceo', 'secretario', 'tesorero'];
if(!isset($_SESSION["autenticado"]) || !in_array($_SESSION["rol"], $roles_admin)){
    header('Location:../index.php?error=3');
    exit;
}

// Variables de Sesión CLAVE
$rol_usuario = $_SESSION["rol"] ?? 'admin';
$nombre_usuario = $_SESSION["nombre"] ?? "Administrador";

// PASO 1: CONEXIÓN REAL A LA BASE DE DATOS
require("../connect.php"); 

// PASO 2: OBTENCIÓN DE DATOS REALES (USUARIOS y PAGOS)

// A. Obtener la lista de usuarios REALES (Solo miembros para el reporte)
$sql_usuarios = "SELECT id_usuario AS id, nombre, rol FROM usuarios WHERE rol = 'miembro' ORDER BY nombre ASC";
$q_usuarios = mysqli_query($conn, $sql_usuarios);
$usuarios_equipo = mysqli_fetch_all($q_usuarios, MYSQLI_ASSOC);


// B. Determinar el rango de semanas a mostrar (Numeración Relativa)
$anio_actual = date('Y');
$semana_actual = date('W');

// 1. Encontrar la semana absoluta y año más antiguos registrados del AÑO ACTUAL
$sql_min_actual_year = "SELECT MIN(semana) AS min_sem FROM pagos WHERE anio = $anio_actual";
$q_min_actual = mysqli_query($conn, $sql_min_actual_year);
$min_actual_sem = mysqli_fetch_assoc($q_min_actual)['min_sem'] ?? $semana_actual;

// Si no hay pagos registrados, forzamos que el reporte inicie y termine en la semana actual.
if (empty($min_actual_sem) || $min_actual_sem == 0) {
    $min_actual_sem = $semana_actual;
}

// 2. Generar el arreglo de semanas ABSOLUTAS y el MAPEO RELATIVO
$semanas_absolutas = []; 
$semanas_relativas_map = [];
$contador_relativo = 1;

for ($i = $min_actual_sem; $i <= $semana_actual; $i++) {
    $semanas_absolutas[] = $i;
    $semanas_relativas_map[$i] = $contador_relativo;
    $contador_relativo++;
}

$semana_final_abs = $semanas_absolutas[count($semanas_absolutas) - 1] ?? $semana_actual;
$total_semanas = count($semanas_absolutas);


// C. Obtener los pagos REALES que caen en nuestro rango de semanas
$semanas_str = implode(',', $semanas_absolutas);

$sql_pagos = "SELECT id_usuario, semana, monto_pagado AS monto, es_mora AS mora 
              FROM pagos 
              WHERE anio = $anio_actual AND semana IN ($semanas_str)";
              
$q_pagos = mysqli_query($conn, $sql_pagos);
$pagos_reales = [];

while ($pago = mysqli_fetch_assoc($q_pagos)) {
    $id = $pago['id_usuario'];
    $sem_abs = $pago['semana'];
    
    $pagos_reales[$id][$sem_abs] = [
        'monto' => (float)$pago['monto'],
        'mora' => (int)$pago['mora'],
    ];
}

// PASO 3: RESUMEN FINANCIERO (Solo para el Tesorero)
$resumen_financiero = null;
if ($rol_usuario == 'tesorero') {
    // Consulta para sumar todos los pagos y moras en la tabla pagos
    // Asumiendo Mora = $10 y Pago Base = $100
    $sql_resumen = "SELECT 
                        SUM(monto_pagado) AS total_recaudado,
                        SUM(es_mora * 10) AS total_moras,
                        SUM(monto_pagado - (es_mora * 10)) AS total_base
                    FROM pagos";
    
    $q_resumen = mysqli_query($conn, $sql_resumen);
    $resumen_financiero = mysqli_fetch_assoc($q_resumen);

    // Si la tabla está vacía, nos aseguramos de que los valores sean 0
    if (empty($resumen_financiero['total_recaudado'])) {
        $resumen_financiero = [
            'total_recaudado' => 0.00,
            'total_moras' => 0.00,
            'total_base' => 0.00,
        ];
    }
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>TeamPay | Reporte General de Cuotas</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/custom.css"> 
  <style>
      .table-fixed-header thead th {
          position: sticky;
          top: 0;
          background: white;
          z-index: 10;
          box-shadow: 0 2px 2px -1px rgba(0, 0, 0, 0.2);
      }
      .scrollable-table {
          max-height: 80vh; 
          overflow-y: auto;
          overflow-x: auto; 
      }
  </style>
</head>
<body class="bg-light">
  <header class="border-bottom bg-white mb-4">
    <div class="container py-3 d-flex justify-content-between align-items-center">
      <div>
        <h1 class="h4 mb-0">TeamPay · Reporte de Cuotas</h1>
        <small class="text-muted">Vista: <?= htmlspecialchars($rol_usuario); ?></small>
      </div>
      <div class="text-end">
        <div class="small fw-semibold">
          Hola, <?= htmlspecialchars($nombre_usuario, ENT_QUOTES, 'UTF-8'); ?>
        </div>
        <a href="../logout.php" class="btn btn-sm btn-danger mt-1">Salir</a>
      </div>
    </div>
  </header>

  <main class="container">
    
    <?php if(isset($_GET['reset_status'])): ?>
      <div class="alert alert-<?php echo ($_GET['reset_status'] == 'success') ? 'success' : 'danger'; ?> alert-dismissible fade show" role="alert">
        <?php 
          if ($_GET['reset_status'] == 'success') {
            echo "✅ ¡Reiniciado con éxito! Todos los registros de pagos han sido borrados. El historial ahora está en blanco.";
          } else {
            echo "❌ Error al intentar reiniciar los pagos. Consulta el log de errores.";
          }
        ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
      </div>
    <?php endif; ?>

    <?php if($rol_usuario == 'tesorero' && $resumen_financiero): ?>
        <div class="row mb-4">
            <div class="col-12">
                <div class="card shadow-sm border-primary">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">📊 Resumen Financiero Total del Equipo</h5>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-md-4 mb-3 mb-md-0">
                                <h6 class="text-success">Subtotal Cuotas Base</h6>
                                <p class="h4 fw-bold text-success">
                                    $<?= number_format($resumen_financiero['total_base'], 2); ?>
                                </p>
                                <small class="text-muted">Suma de pagos sin mora.</small>
                            </div>
                            <div class="col-md-4 mb-3 mb-md-0 border-start border-end">
                                <h6 class="text-danger">Subtotal Moras</h6>
                                <p class="h4 fw-bold text-danger">
                                    $<?= number_format($resumen_financiero['total_moras'], 2); ?>
                                </p>
                                <small class="text-muted">Suma de cargos por pago tardío.</small>
                            </div>
                            <div class="col-md-4">
                                <h6 class="text-primary">Suma Total Recaudada</h6>
                                <p class="h2 fw-bold text-primary">
                                    $<?= number_format($resumen_financiero['total_recaudado'], 2); ?>
                                </p>
                                <small class="text-muted">Cuotas Base + Moras.</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <h2 class="h6 mb-0">Control Histórico de Cuotas (<?= $total_semanas; ?> Semanas)</h2>
            
            <?php if($rol_usuario == 'ceo'): ?>
                <button type="button" class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#confirmResetModal">
                    <span class="d-none d-sm-inline">Reiniciar</span> Pagos 🔄
                </button>
            <?php endif; ?>
            
        </div>
        <div class="card-body p-0 scrollable-table">
            <div class="table-responsive">
                <table class="table table-striped table-hover small mb-0 table-fixed-header">
                    <thead>
                        <tr>
                            <th scope="col" style="min-width: 200px;">Miembro del Equipo</th>
                            <th scope="col" style="min-width: 100px;">Rol</th>
                            <?php foreach ($semanas_absolutas as $sem_abs): 
                                $sem_relativa = $semanas_relativas_map[$sem_abs];
                            ?>
                                <th scope="col" class="text-center" style="min-width: 100px;" title="Semana Absoluta: <?= $sem_abs; ?>">
                                    Semana <?= $sem_relativa; ?>
                                    <?php if($sem_abs == $semana_final_abs): ?>
                                        <span class="badge text-bg-warning">Actual</span>
                                    <?php endif; ?>
                                </th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($usuarios_equipo) > 0): ?>
                            <?php foreach ($usuarios_equipo as $user): ?>
                                <tr>
                                    <td class="fw-semibold"><?= htmlspecialchars($user['nombre']); ?></td>
                                    <td>
                                        <span class="badge text-bg-secondary">
                                            <?= ucfirst($user['rol']); ?>
                                        </span>
                                    </td>
                                    <?php foreach ($semanas_absolutas as $sem_abs): ?>
                                        <td class="text-center">
                                            <?php 
                                            $pago = $pagos_reales[$user['id']][$sem_abs] ?? null;
                                            
                                            if ($pago): 
                                                // Pagado
                                                $clase = $pago['mora'] > 0 ? 'danger' : 'success';
                                                $texto = $pago['monto'] . ($pago['mora'] > 0 ? ' (Mora)' : '');
                                            ?>
                                                <span class="badge text-bg-<?= $clase; ?>" title="<?= $texto; ?>">
                                                    $<?= number_format($pago['monto'], 0); ?>
                                                </span>
                                            <?php else: 
                                                // Pendiente
                                            ?>
                                                <span class="badge text-bg-warning">Pendiente</span>
                                            <?php endif; ?>
                                        </td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="<?= $total_semanas + 2; ?>" class="text-center text-muted">
                                    No hay miembros registrados para el control de cuotas.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer small text-muted">
            Info: <span class="badge text-bg-success">Pagado ($100)</span> | 
            <span class="badge text-bg-danger">Pagado con Mora ($110)</span> | 
            <span class="badge text-bg-warning">Pendiente</span>
        </div>
    </div>
  </main>

    <div class="modal fade" id="confirmResetModal" tabindex="-1" aria-labelledby="confirmResetModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title" id="confirmResetModalLabel">¡Advertencia Crítica!</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="fw-bold">Estás a punto de borrar TODOS los registros de pagos de la base de datos "TeamPay".</p>
                    <p>Esta acción es IRREVERSIBLE y vaciará completamente el historial de cuotas de todos los miembros.</p>
                    <p>¿Estás seguro de que quieres continuar y reiniciar las cuotas?</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <a href="reset_pagos.php" class="btn btn-danger fw-bold">Sí, Reiniciar Todos los Pagos</a>
                </div>
            </div>
        </div>
    </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>