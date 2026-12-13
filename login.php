<?php
// login.php
session_start();
require_once 'conexion.php';

if (!empty($_SESSION['id_usuario'])) {
    header('Location: productos.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $correo = trim($_POST['correo'] ?? '');
    $claveIngresada = $_POST['clave'] ?? '';

    if ($correo === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL) || $claveIngresada === '') {
        $error = 'Ingrese un correo válido y su contraseña.';
    } else {
        $sql = 'SELECT id_usuario, nombre, correo, clave, estado
                FROM usuarios
                WHERE correo = :correo
                LIMIT 1';
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':correo' => $correo]);
        $user = $stmt->fetch();

        if (!$user || $user['estado'] !== 'activo' || !password_verify($claveIngresada, $user['clave'])) {
            $error = 'Credenciales incorrectas o usuario inactivo.';
        } else {
            session_regenerate_id(true);
            $_SESSION['id_usuario'] = (int) $user['id_usuario'];
            $_SESSION['nombre_usuario'] = $user['nombre'];
            header('Location: productos.php');
            exit;
        }
    }
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>TecnoStock - Iniciar sesión</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
  <main class="container py-5">
    <div class="card shadow-sm mx-auto" style="max-width: 420px;">
      <div class="card-body p-4">
        <h1 class="h4 mb-1">TecnoStock</h1>
        <p class="text-secondary small mb-3">Ingreso del encargado de inventario</p>

        <?php if ($error !== ''): ?>
          <div class="alert alert-danger py-2" role="alert">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
          </div>
        <?php endif; ?>

        <form action="login.php" method="post" novalidate>
          <div class="mb-3">
            <label for="correo" class="form-label">Correo electrónico</label>
            <input
              type="email"
              class="form-control"
              id="correo"
              name="correo"
              value="<?= htmlspecialchars($_POST['correo'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
              required
            >
          </div>
          <div class="mb-3">
            <label for="clave" class="form-label">Contraseña</label>
            <input
              type="password"
              class="form-control"
              id="clave"
              name="clave"
              required
            >
          </div>
          <button type="submit" class="btn btn-primary w-100">Iniciar sesión</button>
        </form>
      </div>
    </div>
  </main>
</body>
</html>