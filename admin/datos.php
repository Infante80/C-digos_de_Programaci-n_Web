<?php
// Datos del panel, leídos de la base de datos. Lo incluye panel.php.
$cotizaciones = $atendidas = $entregas = $garantias = $materiales = [];
$errorDatos = false;

try {
    require __DIR__ . '/conexion.php';
    $pdo = conectar();

    $cotizaciones = $pdo->query(
        'SELECT id, nombre, correo, telefono, mensaje, recibida_en
         FROM cotizaciones WHERE atendida = 0 ORDER BY recibida_en DESC'
    )->fetchAll();

    $atendidas = $pdo->query(
        'SELECT id, nombre, correo, telefono, mensaje, recibida_en
         FROM cotizaciones WHERE atendida = 1 ORDER BY recibida_en DESC LIMIT 50'
    )->fetchAll();

    $entregas = $pdo->query(
        'SELECT t.cliente, t.trabajo, t.fecha_entrega
         FROM trabajos t LEFT JOIN cotizaciones c ON c.id = t.id_cotizacion
         WHERE t.entregado_en IS NULL AND (c.id IS NULL OR c.atendida = 1)
         ORDER BY t.fecha_entrega'
    )->fetchAll();

    $garantias = $pdo->query(
        'SELECT cliente, trabajo, entregado_en, garantia_hasta
         FROM trabajos WHERE entregado_en IS NOT NULL AND garantia_hasta IS NOT NULL
         ORDER BY garantia_hasta'
    )->fetchAll();

    $materiales = $pdo->query(
        'SELECT id_mat, tipo_mat, calibre_mat, cant_mate, ubi_mat
         FROM inventario_materiales ORDER BY tipo_mat, calibre_mat, id_mat'
    )->fetchAll();
} catch (Throwable $e) {
    error_log('admin/datos.php: ' . $e->getMessage());
    $errorDatos = true;
}
