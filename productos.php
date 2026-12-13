<?php
// productos.php
session_start();
require_once 'Conexion.php';

if (empty($_SESSION['id_usuario'])) {
    header('Location: login.php');
    exit;
}

$buscar = trim($_GET['q'] ?? '');
$categoriaFiltro = filter_input(INPUT_GET, 'categoria_id', FILTER_VALIDATE_INT) ?: 0;

$sqlCategorias = 'SELECT id_categoria, nombre FROM categorias WHERE estado = "activo" ORDER BY nombre ASC';
$stmtCat = $pdo->query($sqlCategorias);
$categorias = $stmtCat->fetchAll();

$sql = 'SELECT
            p.id_producto,
            p.codigo,
            p.nombre,
            p.descripcion,
            p.precio,
            p.stock_actual,
            p.stock_minimo,
            p.estado,
            c.nombre AS categoria_nombre
        FROM productos p
        INNER JOIN categorias c ON c.id_categoria = p.id_categoria
        WHERE 1 = 1';

$params = [];

if ($buscar !== '') {
    $sql .= ' AND (p.nombre LIKE :q_nombre OR p.codigo LIKE :q_codigo OR c.nombre LIKE :q_cat)';
    $like = '%' . $buscar . '%';
    $params[':q_nombre'] = $like;
    $params[':q_codigo'] = $like;
    $params[':q_cat'] = $like;
}

if ($categoriaFiltro > 0) {
    $sql .= ' AND p.id_categoria = :categoria_id';
    $params[':categoria_id'] = $categoriaFiltro;
}

$sql .= ' ORDER BY p.estado ASC, p.nombre ASC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$productos = $stmt->fetchAll();

$productosBajoStock = array_filter($productos, static function ($prod) {
    return $prod['estado'] === 'activo' && (int) $prod['stock_actual'] < (int) $prod['stock_minimo'];
});

$mensajeExito = $_GET['msg'] ?? '';
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>TecnoStock - Inventario de productos</title>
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
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
      <div>
        <h1 class="h4 mb-0">Catálogo y control de existencias</h1>
        <small class="text-secondary">Consulta, búsqueda y alertas de reposición</small>
      </div>
      <a href="producto_form.php" class="btn btn-primary">+ Registrar producto</a>
    </div>

    <?php if ($mensajeExito !== ''): ?>
      <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?= htmlspecialchars($mensajeExito, ENT_QUOTES, 'UTF-8') ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
      </div>
    <?php endif; ?>

    <?php if (!empty($productosBajoStock)): ?>
      <div class="alert alert-warning" role="alert">
        <strong>Alerta de stock bajo:</strong> hay <?= count($productosBajoStock) ?> producto(s) activo(s) con stock actual menor al stock mínimo definido.
      </div>
    <?php endif; ?>

    <form method="get" action="productos.php" class="card shadow-sm mb-4">
      <div class="card-body row g-2 align-items-end">
        <div class="col-md-6">
          <label for="q" class="form-label small mb-1">Buscar por nombre, código o categoría</label>
          <input
            type="text"
            id="q"
            name="q"
            class="form-control"
            placeholder="Ej: TEC-002, Mouse, Accesorios..."
            value="<?= htmlspecialchars($buscar, ENT_QUOTES, 'UTF-8') ?>"
          >
        </div>
        <div class="col-md-4">
          <label for="categoria_id" class="form-label small mb-1">Categoría</label>
          <select id="categoria_id" name="categoria_id" class="form-select">
            <option value="0">Todas las categorías</option>
            <?php foreach ($categorias as $cat): ?>
              <option value="<?= (int) $cat['id_categoria'] ?>" <?= $categoriaFiltro === (int) $cat['id_categoria'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($cat['nombre'], ENT_QUOTES, 'UTF-8') ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
          <button type="submit" class="btn btn-dark w-100">Buscar</button>
          <a href="productos.php" class="btn btn-outline-secondary">Limpiar</a>
        </div>
      </div>
    </form>

    <div class="card shadow-sm">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>Código</th>
              <th>Producto</th>
              <th>Categoría</th>
              <th class="text-end">Precio</th>
              <th class="text-center">Stock actual</th>
              <th class="text-center">Stock mín.</th>
              <th>Alerta / Estado</th>
              <th class="text-end">Acciones</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($productos)): ?>
              <tr>
                <td colspan="8" class="text-center py-4 text-secondary">
                  No se encontraron productos con los filtros indicados.
                </td>
              </tr>
            <?php else: ?>
              <?php foreach ($productos as $prod): ?>
                <?php
                  $stockActual = (int) $prod['stock_actual'];
                  $stockMinimo = (int) $prod['stock_minimo'];
                  $esBajoStock = ($prod['estado'] === 'activo') && ($stockActual < $stockMinimo);
                ?>
                <tr class="<?= $esBajoStock ? 'table-warning' : '' ?>">
                  <td class="fw-semibold"><?= htmlspecialchars($prod['codigo'], ENT_QUOTES, 'UTF-8') ?></td>
                  <td>
                    <div class="fw-medium"><?= htmlspecialchars($prod['nombre'], ENT_QUOTES, 'UTF-8') ?></div>
                    <?php if (!empty($prod['descripcion'])): ?>
                      <div class="small text-secondary"><?= htmlspecialchars($prod['descripcion'], ENT_QUOTES, 'UTF-8') ?></div>
                    <?php endif; ?>
                  </td>
                  <td><?= htmlspecialchars($prod['categoria_nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                  <td class="text-end">$<?= number_format((float) $prod['precio'], 2, ',', '.') ?></td>
                  <td class="text-center fw-bold"><?= $stockActual ?></td>
                  <td class="text-center"><?= $stockMinimo ?></td>
                  <td>
                    <?php if ($prod['estado'] === 'inactivo'): ?>
                      <span class="badge bg-secondary">Inactivo</span>
                    <?php elseif ($esBajoStock): ?>
                      <span class="badge bg-danger">Stock bajo</span>
                    <?php else: ?>
                      <span class="badge bg-success">OK</span>
                    <?php endif; ?>
                  </td>
                  <td class="text-end text-nowrap">
                    <a href="producto_form.php?id=<?= (int) $prod['id_producto'] ?>" class="btn btn-sm btn-outline-primary">
                      Editar
                    </a>
                    <?php if ($prod['estado'] === 'activo'): ?>
                      <form action="producto_desactivar.php" method="post" class="d-inline" onsubmit="return confirm('¿Desactivar este producto? Se conservará su historial.');">
                        <input type="hidden" name="id_producto" value="<?= (int) $prod['id_producto'] ?>">
                        <button type="submit" class="btn btn-sm btn-outline-danger">Desactivar</button>
                      </form>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </main>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>