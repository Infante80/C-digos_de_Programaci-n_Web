<?php
// Alta de materiales. Solo acepta el formulario enviado por un administrador desde el panel.
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => !empty($_SERVER['HTTPS']),
]);
session_start();
header('Cache-Control: no-store');

if (!isset($_SESSION['usuario_id']) || ($_SESSION['rol'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('Acceso denegado.');
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Método no permitido.');
}

// Guarda el resultado en la sesión y regresa al panel (recargar no repite el alta)
function volver(string $mensaje, array $errores = [], array $valores = [], bool $ok = false): void {
    $_SESSION['aviso_material'] = compact('mensaje', 'errores', 'valores', 'ok');
    header('Location: panel.php#material', true, 303);
    exit;
}

// Lee un campo de texto; si llega otra cosa (p. ej. un arreglo) se toma como vacío
function campo(string $nombre): string {
    $v = $_POST[$nombre] ?? '';
    return is_string($v) ? trim($v) : '';
}

$valores = [
    'tipo_mat'    => campo('tipo_mat'),
    'calibre_mat' => campo('calibre_mat'),
    'cant_mate'   => campo('cant_mate'),
    'ubi_mat'     => campo('ubi_mat'),
];

// Token CSRF: impide que otra página envíe el formulario usando la sesión del administrador
if (!isset($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], campo('csrf'))) {
    volver('El formulario expiró. Vuelve a enviarlo.', [], $valores);
}

// Validación en el servidor (el formulario también valida, pero esta es la que cuenta)
$errores = [];
$textos = ['tipo_mat' => ['Tipo', 60], 'calibre_mat' => ['Calibre', 20], 'ubi_mat' => ['Ubicación', 80]];

foreach ($textos as $nombre => [$titulo, $maximo]) {
    // Letras, números, espacios y signos usuales en medidas: . , # / " ' ( ) - + : × ° _
    if (!preg_match('/^[\p{L}\p{M}\p{N} .,#\/"\'()\-+:×°_]{1,' . $maximo . '}$/uD', $valores[$nombre])) {
        $errores[$nombre] = "$titulo: obligatorio, máximo $maximo caracteres y sin símbolos especiales.";
    }
}

if (!preg_match('/^[0-9]{1,6}$/D', $valores['cant_mate'])) {
    $errores['cant_mate'] = 'Cantidad: número entero de 0 a 999999.';
}

if ($errores) {
    volver('Revisa los datos marcados.', $errores, $valores);
}

try {
    require __DIR__ . '/conexion.php';
    // id_mat lo asigna la base de datos
    $stmt = conectar()->prepare(
        'INSERT INTO inventario_materiales (tipo_mat, calibre_mat, cant_mate, ubi_mat)
         VALUES (:tipo_mat, :calibre_mat, :cant_mate, :ubi_mat)'
    );
    $stmt->execute($valores);
} catch (Throwable $e) {
    error_log('admin/materiales.php: ' . $e->getMessage());
    volver('No se pudo guardar el material.', [], $valores);
}

volver('Material guardado.', ok: true);
