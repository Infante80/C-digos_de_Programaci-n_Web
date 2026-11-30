<?php
// Panel de administración. Solo lo puede ver un usuario con rol "admin".
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => !empty($_SERVER['HTTPS']),
]);
session_start();

// Sin caché: tras cerrar sesión, el botón "atrás" no debe mostrar el panel
header('Cache-Control: no-store');

// La protección va en el servidor, antes de enviar cualquier contenido
if (!isset($_SESSION['usuario_id'])) {
    header('Location: ../login/login.html');
    exit;
}
if (($_SESSION['rol'] ?? '') !== 'admin') {
    header('Location: ../index.html');
    exit;
}

// "Hoy" según la hora de Jalisco; sin esto PHP puede usar UTC y adelantar un día
date_default_timezone_set('America/Mexico_City');

require __DIR__ . '/datos.php';

// Token CSRF para el formulario de materiales
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));

// Resultado del último alta de material: se muestra una sola vez
$aviso = $_SESSION['aviso_material'] ?? null;
unset($_SESSION['aviso_material']);
$avisoCot = $_SESSION['aviso_cotizacion'] ?? null;
unset($_SESSION['aviso_cotizacion']);

// Escapa texto antes de ponerlo en el HTML
function e(?string $texto): string {
    return htmlspecialchars($texto ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Recibe una fecha de la BD ("2026-01-31") o "today"
function fecha(?string $f): string {
    return $f === null ? '—' : (new DateTimeImmutable($f))->format('d/m/Y');
}

// Fila que se muestra cuando una tabla no tiene registros
function vacia(array $filas, int $columnas): string {
    return $filas ? '' : '<tr><td colspan="' . $columnas . '">Sin registros.</td></tr>';
}

// Días desde hoy hasta la fecha (negativo si ya pasó)
function diasPara(string $f): int {
    return (int) (new DateTimeImmutable('today'))->diff(new DateTimeImmutable($f))->format('%r%a');
}

function etiqueta(string $tipo, string $texto): string {
    return '<span class="estado ' . $tipo . '">' . e($texto) . '</span>';
}

function estadoEntrega(string $f): string {
    $d = diasPara($f);
    if ($d < 0)  return etiqueta('mal', 'Atrasado');
    if ($d <= 7) return etiqueta('alerta', $d === 0 ? 'Hoy' : "En $d " . ($d === 1 ? 'día' : 'días'));
    return etiqueta('bien', 'En tiempo');
}

function estadoGarantia(string $fin): string {
    $d = diasPara($fin);
    if ($d < 0)   return etiqueta('mal', 'Vencida');
    if ($d <= 30) return etiqueta('alerta', 'Por vencer');
    return etiqueta('bien', 'Vigente');
}

// Tarjeta de una cotización. $aviso trae lo capturado si hubo un error al atenderla
function tarjetaCotizacion(array $c, bool $pendiente, ?array $aviso): void {
    $id = (int) $c['id'];
    $previo = ($aviso['datos']['id'] ?? null) === $id ? $aviso['datos'] : null; ?>
    <article class="cotizacion">
        <header>
            <h3><?= e($c['nombre']) ?></h3>
            <time><?= fecha($c['recibida_en']) ?></time>
        </header>
        <p class="contacto">
            <?php if ($c['telefono']): ?><a href="tel:<?= e($c['telefono']) ?>"><?= e($c['telefono']) ?></a><?php endif; ?>
            <a href="mailto:<?= e($c['correo']) ?>"><?= e($c['correo']) ?></a>
        </p>
        <p class="texto"><?= e($c['mensaje']) ?></p>

        <?php if ($pendiente): ?>
            <details class="atender" <?= $previo ? 'open' : '' ?>>
                <summary class="accion">Marcar atendida</summary>
                <form method="post" action="cotizaciones.php">
                    <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
                    <input type="hidden" name="id" value="<?= $id ?>">
                    <input type="hidden" name="atendida" value="1">
                    <div>
                        <label for="trabajo-<?= $id ?>">Trabajo a realizar</label>
                        <input type="text" id="trabajo-<?= $id ?>" name="trabajo" maxlength="150" required
                               placeholder="Portón corredizo" value="<?= e($previo['trabajo'] ?? '') ?>">
                    </div>
                    <div>
                        <label for="fecha-<?= $id ?>">Fecha de entrega</label>
                        <input type="date" id="fecha-<?= $id ?>" name="fecha_entrega" required
                               min="<?= date('Y-m-d') ?>" max="2100-12-31" value="<?= e($previo['fecha_entrega'] ?? '') ?>">
                    </div>
                    <button type="submit" class="btn small">Pasar a entregas</button>
                </form>
            </details>
        <?php else: ?>
            <form method="post" action="cotizaciones.php">
                <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
                <input type="hidden" name="id" value="<?= $id ?>">
                <input type="hidden" name="atendida" value="0">
                <button type="submit" class="accion">Volver a pendiente</button>
            </form>
        <?php endif; ?>
    </article>
<?php }

// Aviso de cotizaciones, solo en la sección a la que corresponde
function avisoCotizacion(?array $aviso, string $seccion): string {
    if (($aviso['seccion'] ?? '') !== $seccion) {
        return '';
    }
    return '<div class="aviso ' . ($aviso['ok'] ? 'es-ok' : 'es-error') . '" role="status"><p>'
        . e($aviso['mensaje']) . '</p></div>';
}

$entregasSemana  = count(array_filter($entregas, fn($t) => diasPara($t['fecha_entrega']) <= 7));
$porVencer       = count(array_filter($garantias, fn($g) => diasPara($g['garantia_hasta']) >= 0 && diasPara($g['garantia_hasta']) <= 30));
$materialesAgotados = count(array_filter($materiales, fn($m) => (int) $m['cant_mate'] === 0));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Big+Shoulders+Display:wght@700;900&family=Archivo:wght@400;500;600&display=swap" rel="stylesheet">
    <title>Panel de administración · Herrería Hernández</title>
    <link rel="icon" href="../img/herreria-icono.png?v=2" type="image/png">
    <link rel="stylesheet" href="../principal/style.css">
    <link rel="stylesheet" href="admin.css">
</head>
<body>

    <nav aria-label="Administración">
        <div class="wrap">
            <a class="logo" href="../index.html">Herreria Hernández</a>
            <div class="panel-acciones">
                <a href="../index.html">Ver sitio</a>
                <button type="button" class="btn small" id="salir">Cerrar sesión</button>
            </div>
        </div>
    </nav>

    <main class="wrap panel">
        <header class="panel-titulo">
            <h1>¡Hola David!</h1>
            <p>Resumen del taller al <?= fecha('today') ?>.</p>
            <?php if ($errorDatos): ?>
                <p class="panel-nota" role="alert">No se pudo leer la base de datos. Las tablas pueden aparecer incompletas.</p>
            <?php endif; ?>
        </header>

        <ul class="resumen">
            <li><a href="#cotizar"><b><?= count($cotizaciones) ?></b><span>Trabajos por cotizar</span></a></li>
            <li><a href="#entregas"><b><?= $entregasSemana ?></b><span>Entregas atrasadas o en 7 días</span></a></li>
            <li><a href="#garantias"><b><?= $porVencer ?></b><span>Garantías por vencer en 30 días</span></a></li>
            <li><a href="#material"><b><?= $materialesAgotados ?></b><span>Materiales sin existencia</span></a></li>
        </ul>

        <section id="cotizar">
            <h2>Por cotizar</h2>
            <?= avisoCotizacion($avisoCot, 'cotizar') ?>

            <?php if (!$cotizaciones): ?>
                <p class="vacio">No hay cotizaciones pendientes.</p>
            <?php endif; ?>
            <div class="cotizaciones">
                <?php foreach ($cotizaciones as $c) tarjetaCotizacion($c, true, $avisoCot); ?>
            </div>

            <details class="atendidas">
                <summary>Atendidas recientes (<?= count($atendidas) ?>)</summary>
                <div class="cotizaciones">
                    <?php foreach ($atendidas as $c) tarjetaCotizacion($c, false, null); ?>
                </div>
            </details>
        </section>

        <section id="entregas">
            <h2>Por entregar</h2>
            <?= avisoCotizacion($avisoCot, 'entregas') ?>
            <div class="tabla">
                <table>
                    <thead><tr><th>Cliente</th><th>Trabajo</th><th>Fecha de entrega</th><th>Estado</th></tr></thead>
                    <tbody>
                    <?= vacia($entregas, 4) ?>
                    <?php foreach ($entregas as $t): ?>
                        <tr>
                            <td><?= e($t['cliente']) ?></td>
                            <td><?= e($t['trabajo']) ?></td>
                            <td><?= fecha($t['fecha_entrega']) ?></td>
                            <td><?= estadoEntrega($t['fecha_entrega']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section id="garantias">
            <h2>Garantías</h2>
            <div class="tabla">
                <table>
                    <thead><tr><th>Cliente</th><th>Trabajo</th><th>Entregado</th><th>Garantía hasta</th><th>Estado</th></tr></thead>
                    <tbody>
                    <?= vacia($garantias, 5) ?>
                    <?php foreach ($garantias as $g): ?>
                        <tr>
                            <td><?= e($g['cliente']) ?></td>
                            <td><?= e($g['trabajo']) ?></td>
                            <td><?= fecha($g['entregado_en']) ?></td>
                            <td><?= fecha($g['garantia_hasta']) ?></td>
                            <td><?= estadoGarantia($g['garantia_hasta']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section id="material">
            <h2>Material</h2>

            <?php if ($aviso): ?>
                <div class="aviso <?= !empty($aviso['ok']) ? 'es-ok' : 'es-error' ?>" role="status">
                    <p><?= e($aviso['mensaje']) ?></p>
                    <?php if ($aviso['errores']): ?>
                        <ul>
                            <?php foreach ($aviso['errores'] as $error): ?>
                                <li><?= e($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <form class="alta-material" method="post" action="materiales.php" aria-labelledby="alta-titulo">
                <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
                <header>
                    <h3 id="alta-titulo">Nuevo material</h3>
                    <p>Todos los campos son obligatorios. El ID se asigna solo.</p>
                </header>
                <div class="campos">
                    <?php foreach ([
                        'tipo_mat'    => ['Tipo de material', 'type="text" maxlength="60" placeholder="PTR, lámina, solera"'],
                        'calibre_mat' => ['Calibre', 'type="text" maxlength="20" placeholder="14, 18, 1/8&quot;"'],
                        'cant_mate'   => ['Cantidad', 'type="number" min="0" max="999999" step="1" inputmode="numeric" placeholder="0"'],
                        'ubi_mat'     => ['Ubicación', 'type="text" maxlength="80" placeholder="Estante A"'],
                    ] as $nombre => [$titulo, $atributos]): ?>
                        <div class="campo">
                            <label for="<?= $nombre ?>"><?= $titulo ?></label>
                            <input id="<?= $nombre ?>" name="<?= $nombre ?>" <?= $atributos ?> required autocomplete="off"
                                   value="<?= e($aviso['valores'][$nombre] ?? '') ?>"
                                   <?= isset($aviso['errores'][$nombre]) ? 'aria-invalid="true"' : '' ?>>
                        </div>
                    <?php endforeach; ?>
                </div>
                <footer>
                    <button type="submit" class="btn small">Agregar material</button>
                </footer>
            </form>

            <div class="tabla">
                <table class="inventario">
                    <thead><tr><th>ID</th><th>Tipo</th><th>Calibre</th><th class="num">Cantidad</th><th>Ubicación</th></tr></thead>
                    <tbody>
                    <?php if (!$materiales): ?>
                        <tr><td colspan="5" class="sin-datos">Aún no hay materiales registrados.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($materiales as $m): ?>
                        <tr>
                            <td class="id">#<?= (int) $m['id_mat'] ?></td>
                            <td class="tipo"><?= e($m['tipo_mat']) ?></td>
                            <td><?= e($m['calibre_mat']) ?></td>
                            <td class="num"><?= (int) $m['cant_mate'] === 0 ? etiqueta('mal', 'Agotado') : (int) $m['cant_mate'] ?></td>
                            <td><?= e($m['ubi_mat']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>

    <script src="admin.js"></script>
</body>
</html>
