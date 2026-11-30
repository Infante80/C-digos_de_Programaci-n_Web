<?php
// Atiende una cotización (la pasa a "Por entregar") o la devuelve a pendientes. Solo para el administrador.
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

// Guarda el resultado en la sesión y regresa a la sección indicada del panel
function volver(string $mensaje, bool $ok = false, string $seccion = 'cotizar', array $datos = []): void {
    $_SESSION['aviso_cotizacion'] = compact('mensaje', 'ok', 'seccion', 'datos');
    header("Location: panel.php#$seccion", true, 303);
    exit;
}

// Token CSRF: impide que otra página envíe el formulario usando la sesión del administrador
$token = $_POST['csrf'] ?? '';
if (!isset($_SESSION['csrf']) || !is_string($token) || !hash_equals($_SESSION['csrf'], $token)) {
    volver('El formulario expiró. Vuelve a intentarlo.');
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$atendida = $_POST['atendida'] ?? '';
if (!$id || ($atendida !== '0' && $atendida !== '1')) {
    volver('Solicitud no válida.');
}

if ($atendida === '1') {
    date_default_timezone_set('America/Mexico_City');
    $trabajo = is_string($_POST['trabajo'] ?? null) ? trim($_POST['trabajo']) : '';
    $fecha   = is_string($_POST['fecha_entrega'] ?? null) ? $_POST['fecha_entrega'] : '';
    $datos   = ['id' => $id, 'trabajo' => $trabajo, 'fecha_entrega' => $fecha];

    if (!preg_match('/^[^\p{C}]{1,150}$/uD', $trabajo)) {
        volver('Describe el trabajo en un máximo de 150 caracteres.', false, 'cotizar', $datos);
    }
    $f = DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);
    if (!$f || $f->format('Y-m-d') !== $fecha || $fecha < date('Y-m-d') || $fecha > '2100-12-31') {
        volver('Elige una fecha de entrega válida, de hoy en adelante.', false, 'cotizar', $datos);
    }
}

try {
    require __DIR__ . '/conexion.php';
    $pdo = conectar();

    // Todo o nada: la cotización no queda atendida si falla la creación del trabajo
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('UPDATE cotizaciones SET atendida = :nuevo WHERE id = :id AND atendida <> :actual');
    $stmt->execute([':nuevo' => (int) $atendida, ':id' => $id, ':actual' => (int) $atendida]);
    $cambio = $stmt->rowCount() === 1;

    if ($cambio && $atendida === '1') {
        // Si la cotización ya tuvo un trabajo (se devolvió a pendientes), se actualiza ese mismo.
        // La fila de la cotización sigue bloqueada, así que no se pueden crear dos.
        $stmt = $pdo->prepare('SELECT 1 FROM trabajos WHERE id_cotizacion = :id');
        $stmt->execute([':id' => $id]);
        $sql = $stmt->fetchColumn()
            ? 'UPDATE trabajos SET trabajo = :trabajo, fecha_entrega = :fecha WHERE id_cotizacion = :id'
            : 'INSERT INTO trabajos (cliente, trabajo, fecha_entrega, id_cotizacion)
               SELECT LEFT(nombre, 80), :trabajo, :fecha, id FROM cotizaciones WHERE id = :id';
        $pdo->prepare($sql)->execute([':trabajo' => $trabajo, ':fecha' => $fecha, ':id' => $id]);
    }
    $pdo->commit();
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('admin/cotizaciones.php: ' . $e->getMessage());
    volver('No se pudo actualizar la cotización.', false, 'cotizar', $datos ?? []);
}

if (!$cambio) {
    volver('La cotización ya no existe o ya tenía ese estado.');
}
if ($atendida === '1') {
    volver('Cotización atendida. El trabajo ya está en "Por entregar".', true, 'entregas');
}
volver('Cotización devuelta a pendientes.', true);
