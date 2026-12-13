<?php
// producto_guardar.php
session_start();
require_once 'Conexion.php';

if (empty($_SESSION['id_usuario'])) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método no permitido.');
}

$idProducto = filter_input(INPUT_POST, 'id_producto', FILTER_VALIDATE_INT) ?: 0;
$codigo = strtoupper(trim($_POST['codigo'] ?? ''));
$nombre = trim($_POST['nombre'] ?? '');
$descripcion = trim($_POST['descripcion'] ?? '');
$categoriaId = filter_input(INPUT_POST, 'categoria_id', FILTER_VALIDATE_INT);
$precio = filter_input(INPUT_POST, 'precio', FILTER_VALIDATE_FLOAT);
$stockActual = filter_input(INPUT_POST, 'stock_actual', FILTER_VALIDATE_INT);
$stockMinimo = filter_input(INPUT_POST, 'stock_minimo', FILTER_VALIDATE_INT);

$errores = [];

if ($codigo === '' || !preg_match('/^[A-Z0-9-]{1,30}$/', $codigo)) {
    $errores[] = 'Código obligatorio o inválido (use solo letras, números y guiones).';
}

$longitudNombre = function_exists('mb_strlen') ? mb_strlen($nombre, 'UTF-8') : strlen($nombre);
if ($longitudNombre < 2 || $longitudNombre > 120) {
    $errores[] = 'El nombre debe tener entre 2 y 120 caracteres.';
}

if ($categoriaId === false || $categoriaId === null || $categoriaId < 1) {
    $errores[] = 'Debe seleccionar una categoría válida.';
}

if ($precio === false || $precio === null || is_nan($precio) || $precio < 0) {
    $errores[] = 'El precio debe ser un número mayor o igual a 0.';
}

if ($stockActual === false || $stockActual === null || $stockActual < 0) {
    $errores[] = 'El stock actual debe ser un entero mayor o igual a 0.';
}

if ($stockMinimo === false || $stockMinimo === null || $stockMinimo < 0) {
    $errores[] = 'El stock mínimo debe ser un entero mayor o igual a 0.';
}

$longitudDesc = function_exists('mb_strlen') ? mb_strlen($descripcion, 'UTF-8') : strlen($descripcion);
if ($longitudDesc > 255) {
    $errores[] = 'La descripción no puede superar los 255 caracteres.';
}

if (!empty($errores)) {
    $_SESSION['form_errores'] = $errores;
    $_SESSION['form_datos'] = [
        'id_producto' => $idProducto,
        'codigo' => $codigo,
        'nombre' => $nombre,
        'descripcion' => $descripcion,
        'categoria_id' => $categoriaId ?: '',
        'precio' => is_float($precio) ? $precio : '0.00',
        'stock_actual' => $stockActual !== false && $stockActual !== null ? $stockActual : 0,
        'stock_minimo' => $stockMinimo !== false && $stockMinimo !== null ? $stockMinimo : 0,
    ];
    $destino = $idProducto > 0 ? 'producto_form.php?id=' . $idProducto : 'producto_form.php';
    header('Location: ' . $destino);
    exit;
}

$descripcionParam = $descripcion !== '' ? $descripcion : null;

try {
    if ($idProducto > 0) {
        $sql = 'UPDATE productos
                SET codigo = :codigo,
                    nombre = :nombre,
                    descripcion = :descripcion,
                    precio = :precio,
                    stock_minimo = :stock_minimo,
                    id_categoria = :id_categoria
                WHERE id_producto = :id_producto';
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':codigo' => $codigo,
            ':nombre' => $nombre,
            ':descripcion' => $descripcionParam,
            ':precio' => round((float) $precio, 2),
            ':stock_minimo' => (int) $stockMinimo,
            ':id_categoria' => (int) $categoriaId,
            ':id_producto' => (int) $idProducto,
        ]);
        header('Location: productos.php?msg=' . urlencode('Producto actualizado correctamente.'));
        exit;
    }

    $sql = 'INSERT INTO productos (codigo, nombre, descripcion, precio, stock_actual, stock_minimo, estado, id_categoria)
            VALUES (:codigo, :nombre, :descripcion, :precio, :stock_actual, :stock_minimo, "activo", :id_categoria)';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':codigo' => $codigo,
        ':nombre' => $nombre,
        ':descripcion' => $descripcionParam,
        ':precio' => round((float) $precio, 2),
        ':stock_actual' => (int) $stockActual,
        ':stock_minimo' => (int) $stockMinimo,
        ':id_categoria' => (int) $categoriaId,
    ]);

    header('Location: productos.php?msg=' . urlencode('Producto registrado correctamente.'));
    exit;
} catch (PDOException $error) {
    if ($error->getCode() === '23000') {
        $_SESSION['form_errores'] = ['Ya existe un producto con ese código o categoría inválida.'];
        $_SESSION['form_datos'] = [
            'id_producto' => $idProducto,
            'codigo' => $codigo,
            'nombre' => $nombre,
            'descripcion' => $descripcion,
            'categoria_id' => $categoriaId,
            'precio' => round((float) $precio, 2),
            'stock_actual' => (int) $stockActual,
            'stock_minimo' => (int) $stockMinimo,
        ];
        $destino = $idProducto > 0 ? 'producto_form.php?id=' . $idProducto : 'producto_form.php';
        header('Location: ' . $destino);
        exit;
    }

    exit('No fue posible guardar el producto.');
}