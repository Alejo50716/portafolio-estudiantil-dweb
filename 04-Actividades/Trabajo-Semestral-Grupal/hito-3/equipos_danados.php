<?php
define('APP_ACCESO', true);
require_once 'includes/funciones.php';
require_once 'clases/Conexion.php';

requerir_sesion(['laboratorista', 'administrador']);
$sesion = usuario_sesion();

$titulo = 'Equipos dañados';
$descripcion = 'Equipos que están en reparación, con la última persona que los solicitó.';
$pagina_actual = 'equipos_danados.php';

// Por cada equipo se toma su último préstamo (el de mayor número) para mostrar al último solicitante.
$equipos = [];
$errorBd = '';
try {
    $equipos = Conexion::obtener()->query(
        "SELECT e.codigo_inventario, e.nombre, e.lugar_retiro,
                u.nombre AS ultimo_nombre, u.correo AS ultimo_solicitante, p.fecha_devolucion, p.estado_devolucion
         FROM equipos e
         LEFT JOIN prestamos p ON p.id_prestamo = (
                SELECT MAX(p2.id_prestamo) FROM prestamos p2 WHERE p2.id_equipo = e.id_equipo)
         LEFT JOIN usuarios u ON u.id_usuario = p.id_usuario
         WHERE e.en_reparacion = 1
         ORDER BY e.codigo_inventario"
    )->fetchAll();
} catch (PDOException $e) {
    error_log('Equipos dañados: ' . $e->getMessage());
    $errorBd = 'No se pudo cargar el listado. Intenta más tarde.';
}

require_once 'includes/encabezado.php';
?>
    <h1>Equipos dañados</h1>
    <p class="eq02-nota">Equipos en reparación. No aparecen como disponibles para nuevos préstamos.</p>
<?php if ($errorBd !== ''): ?>
    <p class="eq02-errores" role="alert"><?= escapar($errorBd) ?></p>
<?php endif; ?>
    <section>
      <div class="eq02-tabla-contenedor">
        <table>
          <caption>Equipos en reparación (<?= count($equipos) ?>)</caption>
          <thead>
            <tr>
              <th scope="col">Código</th>
              <th scope="col">Equipo</th>
              <th scope="col">Último solicitante</th>
              <th scope="col">Última devolución</th>
              <th scope="col">Estado de la devolución</th>
              <th scope="col">Lugar de retiro</th>
            </tr>
          </thead>
          <tbody>
            <?php if (count($equipos) === 0 && $errorBd === ''): ?>
              <tr><td colspan="6">No hay equipos dañados.</td></tr>
            <?php endif; ?>
            <?php foreach ($equipos as $e): ?>
              <tr>
                <th scope="row"><?= escapar($e['codigo_inventario']) ?></th>
                <td><?= escapar($e['nombre']) ?></td>
                <td><?= $e['ultimo_solicitante'] !== null ? escapar($e['ultimo_nombre']) . '<br><small>' . escapar($e['ultimo_solicitante']) . '</small>' : 'Sin préstamos' ?></td>
                <td><?= $e['fecha_devolucion'] !== null ? escapar(formatear_fecha($e['fecha_devolucion'])) : '—' ?></td>
                <td><?= $e['estado_devolucion'] !== null ? escapar($e['estado_devolucion']) : '—' ?></td>
                <td><?= escapar($e['lugar_retiro']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>
<?php require_once 'includes/pie.php'; ?>
