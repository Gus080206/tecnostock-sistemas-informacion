<?php
// producto_desactivar.php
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

$idProducto = filter_input(INPUT_POST, 'id_producto', FILTER_VALIDATE_INT);

if (!$idProducto || $idProducto < 1) {
    header('Location: productos.php?msg=' . urlencode('Producto inválido.'));
    exit;
}

$stmt = $pdo->prepare('UPDATE productos SET estado = "inactivo" WHERE id_producto = :id');
$stmt->execute([':id' => $idProducto]);

header('Location: productos.php?msg=' . urlencode('Producto desactivado sin afectar su historial.'));
exit;