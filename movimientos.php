<?php
// movimientos.php
session_start();
require_once 'conexion.php';

if (empty($_SESSION['id_usuario'])) {
    header('Location: login.php');
    exit;
}

$error = '';
$exito = $_GET['msg'] ?? '';

$productos = $pdo->query(
    'SELECT id_producto, codigo, nombre, stock_actual, stock_minimo, estado
     FROM productos
     ORDER BY estado ASC, nombre ASC'
)->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idProducto = filter_input(INPUT_POST, 'id_producto', FILTER_VALIDATE_INT);
    $tipo = $_POST['tipo'] ?? '';
    $cantidad = filter_input(INPUT_POST, 'cantidad', FILTER_VALIDATE_INT);
    $observacion = trim($_POST['observacion'] ?? '');
    $idUsuario = (int) $_SESSION['id_usuario'];

    if (!$idProducto || $idProducto < 1) {
        $error = 'Seleccione un producto válido.';
    } elseif (!in_array($tipo, ['entrada', 'salida'], true)) {
        $error = 'Seleccione un tipo de movimiento válido (entrada o salida).';
    } elseif ($cantidad === false || $cantidad === null || $cantidad < 1) {
        $error = 'La cantidad del movimiento debe ser un entero mayor que 0.';
    } elseif ((function_exists('mb_strlen') ? mb_strlen($observacion, 'UTF-8') : strlen($observacion)) > 255) {
        $error = 'La observación no puede superar los 255 caracteres.';
    } else {
        try {
            $pdo->beginTransaction();

            $stmtProd = $pdo->prepare(
                'SELECT id_producto, codigo, nombre, stock_actual, estado
                 FROM productos
                 WHERE id_producto = :id
                 FOR UPDATE'
            );
            $stmtProd->execute([':id' => $idProducto]);
            $prod = $stmtProd->fetch();

            if (!$prod) {
                $pdo->rollBack();
                $error = 'El producto seleccionado no existe.';
            } elseif ($prod['estado'] !== 'activo') {
                $pdo->rollBack();
                $error = 'No se pueden registrar movimientos sobre un producto inactivo.';
            } else {
                $stockActual = (int) $prod['stock_actual'];

                if ($tipo === 'salida' && $cantidad > $stockActual) {
                    $pdo->rollBack();
                    $error = "Salida rechazada: el stock actual ({$stockActual}) es menor a la cantidad solicitada ({$cantidad}). No se permite stock bajo cero.";
                } else {
                    $nuevoStock = ($tipo === 'entrada')
                        ? ($stockActual + $cantidad)
                        : ($stockActual - $cantidad);

                    $obsParam = $observacion !== '' ? $observacion : null;

                    $stmtMov = $pdo->prepare(
                        'INSERT INTO movimientos (tipo, cantidad, observacion, id_producto, id_usuario)
                         VALUES (:tipo, :cantidad, :observacion, :id_producto, :id_usuario)'
                    );
                    $stmtMov->execute([
                        ':tipo' => $tipo,
                        ':cantidad' => (int) $cantidad,
                        ':observacion' => $obsParam,
                        ':id_producto' => (int) $idProducto,
                        ':id_usuario' => $idUsuario,
                    ]);

                    $stmtUpd = $pdo->prepare(
                        'UPDATE productos
                         SET stock_actual = :stock_actual
                         WHERE id_producto = :id_producto'
                    );
                    $stmtUpd->execute([
                        ':stock_actual' => $nuevoStock,
                        ':id_producto' => (int) $idProducto,
                    ]);

                    $pdo->commit();
                    header('Location: movimientos.php?msg=' . urlencode("Movimiento registrado. Nuevo stock de {$prod['codigo']}: {$nuevoStock}."));
                    exit;
                }
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = 'No fue posible registrar el movimiento.';
        }
    }
}

$productos = $pdo->query(
    'SELECT id_producto, codigo, nombre, stock_actual, stock_minimo, estado
     FROM productos
     ORDER BY estado ASC, nombre ASC'
)->fetchAll();

$historial = $pdo->query(
    'SELECT
        m.id_movimiento,
        m.fecha_hora,
        m.tipo,
        m.cantidad,
        m.observacion,
        p.codigo,
        p.nombre AS producto_nombre,
        u.nombre AS usuario_nombre
     FROM movimientos m
     INNER JOIN productos p ON p.id_producto = m.id_producto
     INNER JOIN usuarios u ON u.id_usuario = m.id_usuario
     ORDER BY m.fecha_hora DESC, m.id_movimiento DESC
     LIMIT 30'
)->fetchAll();
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>TecnoStock - Entradas y Salidas</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
  <nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
    <div class="container">
      <a class="navbar-brand fw-semibold" href="productos.php">TecnoStock</a>
      <div class="d-flex align-items-center gap-2">
        <a href="productos.php" class="btn btn-outline-light btn-sm">Productos</a>
        <a href="producto_form.php" class="btn btn-success btn-sm">+ Nuevo producto</a>
        <a href="movimientos.php" class="btn btn-info btn-sm text-dark">Entradas / Salidas</a>
        <span class="text-light small ms-2 d-none d-md-inline">
          <?= htmlspecialchars($_SESSION['nombre_usuario'] ?? 'Encargado', ENT_QUOTES, 'UTF-8') ?>
        </span>
        <a href="logout.php" class="btn btn-outline-danger btn-sm">Salir</a>
      </div>
    </div>
  </nav>

  <main class="container pb-5">
    <h1 class="h4 mb-1">Entradas y salidas de inventario</h1>
    <p class="text-secondary small mb-4">Actualización automática de existencias y control de stock mínimo/cero</p>

    <?php if ($exito !== ''): ?>
      <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?= htmlspecialchars($exito, ENT_QUOTES, 'UTF-8') ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
      </div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
      <div class="alert alert-danger" role="alert">
        <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
      </div>
    <?php endif; ?>

    <div id="alerta-mov-js" class="alert alert-danger d-none" role="alert"></div>

    <div class="card shadow-sm mb-4">
      <div class="card-body">
        <h2 class="h6 mb-3">Registrar nuevo movimiento</h2>
        <form id="form-movimiento" action="movimientos.php" method="post" novalidate>
          <div class="row g-3">
            <div class="col-md-5">
              <label for="id_producto" class="form-label">Producto *</label>
              <select id="id_producto" name="id_producto" class="form-select" required>
                <option value="">Seleccione un producto...</option>
                <?php foreach ($productos as $p): ?>
                  <option
                    value="<?= (int) $p['id_producto'] ?>"
                    data-stock="<?= (int) $p['stock_actual'] ?>"
                    data-estado="<?= htmlspecialchars($p['estado'], ENT_QUOTES, 'UTF-8') ?>"
                  >
                    <?= htmlspecialchars($p['codigo'] . ' - ' . $p['nombre'] . ' (Stock: ' . $p['stock_actual'] . ', Mín: ' . $p['stock_minimo'] . ')' . ($p['estado'] !== 'activo' ? ' [INACTIVO]' : ''), ENT_QUOTES, 'UTF-8') ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="col-md-3">
              <label for="tipo" class="form-label">Tipo *</label>
              <select id="tipo" name="tipo" class="form-select" required>
                <option value="entrada">Entrada (+)</option>
                <option value="salida">Salida (-)</option>
              </select>
            </div>

            <div class="col-md-2">
              <label for="cantidad" class="form-label">Cantidad *</label>
              <input type="number" id="cantidad" name="cantidad" class="form-control" min="1" step="1" value="1" required>
            </div>

            <div class="col-md-2 d-flex align-items-end">
              <button type="submit" class="btn btn-primary w-100">Registrar</button>
            </div>

            <div class="col-12">
              <label for="observacion" class="form-label">Observación</label>
              <input type="text" id="observacion" name="observacion" class="form-control" maxlength="255" placeholder="Ej: Compra a proveedor, venta mostrador, ajuste...">
            </div>
          </div>
        </form>
      </div>
    </div>

    <div class="card shadow-sm">
      <div class="card-header bg-white">
        <h2 class="h6 mb-0">Historial reciente de movimientos</h2>
      </div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>Fecha / Hora</th>
              <th>Código</th>
              <th>Producto</th>
              <th>Tipo</th>
              <th class="text-center">Cantidad</th>
              <th>Responsable</th>
              <th>Observación</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($historial)): ?>
              <tr>
                <td colspan="7" class="text-center py-4 text-secondary">Aún no hay movimientos registrados.</td>
              </tr>
            <?php else: ?>
              <?php foreach ($historial as $mov): ?>
                <tr>
                  <td class="small text-nowrap"><?= htmlspecialchars($mov['fecha_hora'], ENT_QUOTES, 'UTF-8') ?></td>
                  <td class="fw-semibold"><?= htmlspecialchars($mov['codigo'], ENT_QUOTES, 'UTF-8') ?></td>
                  <td><?= htmlspecialchars($mov['producto_nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                  <td>
                    <?php if ($mov['tipo'] === 'entrada'): ?>
                      <span class="badge bg-success">Entrada</span>
                    <?php else: ?>
                      <span class="badge bg-warning text-dark">Salida</span>
                    <?php endif; ?>
                  </td>
                  <td class="text-center fw-bold"><?= (int) $mov['cantidad'] ?></td>
                  <td><?= htmlspecialchars($mov['usuario_nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                  <td><?= htmlspecialchars((string) ($mov['observacion'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </main>

  <script>
    document.getElementById('form-movimiento').addEventListener('submit', function (event) {
      const alerta = document.getElementById('alerta-mov-js');
      const selectProd = document.getElementById('id_producto');
      const idProd = selectProd.value;
      const tipo = document.getElementById('tipo').value;
      const cantidad = parseInt(document.getElementById('cantidad').value, 10);
      const errores = [];

      if (!idProd) {
        errores.push('Debe seleccionar un producto.');
      }
      if (!['entrada', 'salida'].includes(tipo)) {
        errores.push('Debe seleccionar entrada o salida.');
      }
      if (Number.isNaN(cantidad) || cantidad < 1) {
        errores.push('La cantidad debe ser un número entero mayor que 0.');
      }

      if (idProd && !Number.isNaN(cantidad) && cantidad >= 1) {
        const opt = selectProd.options[selectProd.selectedIndex];
        const stockActual = parseInt(opt.getAttribute('data-stock') || '0', 10);
        const estado = opt.getAttribute('data-estado') || 'activo';

        if (estado !== 'activo') {
          errores.push('El producto seleccionado está inactivo.');
        } else if (tipo === 'salida' && cantidad > stockActual) {
          errores.push('La salida (' + cantidad + ') supera el stock disponible (' + stockActual + ').');
        }
      }

      if (errores.length > 0) {
        event.preventDefault();
        alerta.innerHTML = '<ul class="mb-0">' + errores.map(e => '<li>' + e + '</li>').join('') + '</ul>';
        alerta.classList.remove('d-none');
      } else {
        alerta.classList.add('d-none');
      }
    });
  </script>
</body>
</html>