<?php
// producto_form.php
session_start();
require_once 'Conexion.php';

if (empty($_SESSION['id_usuario'])) {
    header('Location: login.php');
    exit;
}

$idEditar = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$producto = [
    'id_producto' => 0,
    'codigo' => '',
    'nombre' => '',
    'descripcion' => '',
    'precio' => '0.00',
    'stock_actual' => '0',
    'stock_minimo' => '0',
    'id_categoria' => '',
    'estado' => 'activo',
];

$stmtCat = $pdo->query('SELECT id_categoria, nombre FROM categorias WHERE estado = "activo" ORDER BY nombre ASC');
$categorias = $stmtCat->fetchAll();

if ($idEditar > 0) {
    $stmt = $pdo->prepare('SELECT * FROM productos WHERE id_producto = :id LIMIT 1');
    $stmt->execute([':id' => $idEditar]);
    $encontrado = $stmt->fetch();
    if ($encontrado) {
        $producto = $encontrado;
    } else {
        header('Location: productos.php?msg=' . urlencode('Producto no encontrado.'));
        exit;
    }
}

$esEdicion = (int) $producto['id_producto'] > 0;
$erroresGuardados = $_SESSION['form_errores'] ?? [];
$datosPrevios = $_SESSION['form_datos'] ?? null;
unset($_SESSION['form_errores'], $_SESSION['form_datos']);

if (is_array($datosPrevios)) {
    $producto = array_merge($producto, $datosPrevios);
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>TecnoStock - <?= $esEdicion ? 'Editar producto' : 'Registrar producto' ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
  <nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
    <div class="container">
      <a class="navbar-brand fw-semibold" href="productos.php">TecnoStock</a>
      <div class="d-flex align-items-center gap-2">
        <a href="productos.php" class="btn btn-outline-light btn-sm">Productos</a>
        <a href="movimientos.php" class="btn btn-info btn-sm text-dark">Entradas / Salidas</a>
        <a href="logout.php" class="btn btn-outline-danger btn-sm">Salir</a>
      </div>
    </div>
  </nav>

  <main class="container pb-5">
    <div class="card shadow-sm mx-auto" style="max-width: 780px;">
      <div class="card-body p-4">
        <h1 class="h4 mb-1"><?= $esEdicion ? 'Editar producto' : 'Registrar producto' ?></h1>
        <p class="text-secondary small mb-3">
          <?= $esEdicion
              ? 'Actualice datos del producto. Las variaciones operativas de inventario se registran desde Entradas / Salidas.'
              : 'Complete los datos obligatorios. El código debe ser único y no se admiten valores negativos.' ?>
        </p>

        <div id="alerta-js" class="alert alert-danger d-none" role="alert"></div>

        <?php if (!empty($erroresGuardados)): ?>
          <div class="alert alert-danger" role="alert">
            <ul class="mb-0">
              <?php foreach ($erroresGuardados as $err): ?>
                <li><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <form id="form-producto" action="producto_guardar.php" method="post" novalidate>
          <input type="hidden" name="id_producto" value="<?= (int) $producto['id_producto'] ?>">

          <div class="row g-3">
            <div class="col-md-4">
              <label for="codigo" class="form-label">Código *</label>
              <input
                type="text"
                class="form-control"
                id="codigo"
                name="codigo"
                maxlength="30"
                pattern="[A-Za-z0-9-]+"
                placeholder="TEC-004"
                value="<?= htmlspecialchars($producto['codigo'], ENT_QUOTES, 'UTF-8') ?>"
                required
              >
            </div>

            <div class="col-md-8">
              <label for="nombre" class="form-label">Nombre *</label>
              <input
                type="text"
                class="form-control"
                id="nombre"
                name="nombre"
                minlength="2"
                maxlength="120"
                value="<?= htmlspecialchars($producto['nombre'], ENT_QUOTES, 'UTF-8') ?>"
                required
              >
            </div>

            <div class="col-md-6">
              <label for="categoria_id" class="form-label">Categoría *</label>
              <select class="form-select" id="categoria_id" name="categoria_id" required>
                <option value="">Seleccione...</option>
                <?php foreach ($categorias as $cat): ?>
                  <option
                    value="<?= (int) $cat['id_categoria'] ?>"
                    <?= (string) $producto['id_categoria'] === (string) $cat['id_categoria'] ? 'selected' : '' ?>
                  >
                    <?= htmlspecialchars($cat['nombre'], ENT_QUOTES, 'UTF-8') ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="col-md-6">
              <label for="precio" class="form-label">Precio *</label>
              <input
                type="number"
                class="form-control"
                id="precio"
                name="precio"
                min="0"
                step="0.01"
                value="<?= htmlspecialchars((string) $producto['precio'], ENT_QUOTES, 'UTF-8') ?>"
                required
              >
            </div>

            <div class="col-md-6">
              <label for="stock_actual" class="form-label">Stock actual *</label>
              <input
                type="number"
                class="form-control"
                id="stock_actual"
                name="stock_actual"
                min="0"
                step="1"
                value="<?= (int) $producto['stock_actual'] ?>"
                <?= $esEdicion ? 'readonly' : 'required' ?>
              >
              <?php if ($esEdicion): ?>
                <div class="form-text">Para modificar existencias por entrada/salida, use el módulo Entradas / Salidas.</div>
              <?php endif; ?>
            </div>

            <div class="col-md-6">
              <label for="stock_minimo" class="form-label">Stock mínimo *</label>
              <input
                type="number"
                class="form-control"
                id="stock_minimo"
                name="stock_minimo"
                min="0"
                step="1"
                value="<?= (int) $producto['stock_minimo'] ?>"
                required
              >
            </div>

            <div class="col-12">
              <label for="descripcion" class="form-label">Descripción</label>
              <textarea
                class="form-control"
                id="descripcion"
                name="descripcion"
                rows="3"
                maxlength="255"
              ><?= htmlspecialchars((string) $producto['descripcion'], ENT_QUOTES, 'UTF-8') ?></textarea>
            </div>

            <div class="col-12 d-flex gap-2">
              <button type="submit" class="btn btn-primary">Guardar producto</button>
              <a href="productos.php" class="btn btn-outline-secondary">Volver al listado</a>
            </div>
          </div>
        </form>
      </div>
    </div>
  </main>

  <script>
    document.getElementById('form-producto').addEventListener('submit', function (event) {
      const alerta = document.getElementById('alerta-js');
      const errores = [];

      const codigo = document.getElementById('codigo').value.trim();
      const nombre = document.getElementById('nombre').value.trim();
      const categoria = document.getElementById('categoria_id').value;
      const precio = parseFloat(document.getElementById('precio').value);
      const stockActual = parseInt(document.getElementById('stock_actual').value, 10);
      const stockMinimo = parseInt(document.getElementById('stock_minimo').value, 10);

      if (!/^[A-Za-z0-9-]{1,30}$/.test(codigo)) {
        errores.push('El código es obligatorio y solo puede contener letras, números y guiones.');
      }
      if (nombre.length < 2 || nombre.length > 120) {
        errores.push('El nombre debe tener entre 2 y 120 caracteres.');
      }
      if (!categoria) {
        errores.push('Debe seleccionar una categoría.');
      }
      if (Number.isNaN(precio) || precio < 0) {
        errores.push('El precio no puede ser negativo.');
      }
      if (Number.isNaN(stockActual) || stockActual < 0) {
        errores.push('El stock actual no puede ser negativo.');
      }
      if (Number.isNaN(stockMinimo) || stockMinimo < 0) {
        errores.push('El stock mínimo no puede ser negativo.');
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