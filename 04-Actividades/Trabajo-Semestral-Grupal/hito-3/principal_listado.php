<?php
define('APP_ACCESO', true);
require_once 'includes/funciones.php';
require_once 'clases/Conexion.php';

// Solo docentes y laboratoristas ven el listado. El rol sale de la sesión, no de la dirección.
requerir_sesion(['docente', 'laboratorista', 'administrador']);
$sesion = usuario_sesion();

$titulo = 'Listado de préstamos';
$descripcion = 'Listado de préstamos de equipos del laboratorio con búsqueda por estudiante o código y filtros por estado y fechas.';
$pagina_actual = 'principal_listado.php';

// Parámetros GET: se limpian y se validan contra listas blancas.
$buscar = (isset($_GET['buscar']) && is_string($_GET['buscar'])) ? limpiar($_GET['buscar']) : '';
if (strlen($buscar) > 60) {
    $buscar = substr($buscar, 0, 60);
}

$estados_validos = ['todos', 'activo', 'reservado', 'vencido', 'devuelto'];
$estado = (isset($_GET['estado']) && is_string($_GET['estado'])) ? limpiar($_GET['estado']) : 'todos';
if (!in_array($estado, $estados_validos, true)) {
    $estado = 'todos';
}
$nombres_estado = ['activo' => 'Activo', 'reservado' => 'Reservado', 'vencido' => 'Vencido', 'devuelto' => 'Devuelto'];

$desde = (isset($_GET['fecha_desde']) && is_string($_GET['fecha_desde'])) ? limpiar($_GET['fecha_desde']) : '';
$desdeIso = fecha_iso($desde);

$hasta = (isset($_GET['fecha_hasta']) && is_string($_GET['fecha_hasta'])) ? limpiar($_GET['fecha_hasta']) : '';
$hastaIso = fecha_iso($hasta);

// Estado real: un préstamo sin devolver cuya fecha ya pasó se muestra como vencido.
$base = "SELECT p.id_prestamo, e.codigo_inventario, e.nombre AS equipo, u.nombre AS solicitante, u.correo,
                p.fecha_prestamo, p.fecha_devolucion, p.estado_devolucion,
                CASE WHEN p.estado = 'Devuelto' THEN 'Devuelto'
                     WHEN p.estado = 'Vencido' OR p.fecha_devolucion < CURDATE() THEN 'Vencido'
                     ELSE p.estado END AS estado_real
         FROM prestamos p
         JOIN equipos e ON e.id_equipo = p.id_equipo
         JOIN usuarios u ON u.id_usuario = p.id_usuario";

// Condiciones con parámetros preparados. Cada nombre de parámetro aparece una sola vez.
$condiciones = [];
$params = [];
if ($buscar !== '') {
    $condiciones[] = '(INSTR(LOWER(t.correo), LOWER(:buscar1)) > 0 OR INSTR(LOWER(t.codigo_inventario), LOWER(:buscar2)) > 0)';
    $params[':buscar1'] = $buscar;
    $params[':buscar2'] = $buscar;
}
if ($estado !== 'todos') {
    $condiciones[] = 't.estado_real = :estado';
    $params[':estado'] = $nombres_estado[$estado];
}
if ($desdeIso !== '') {
    $condiciones[] = 't.fecha_prestamo >= :desde';
    $params[':desde'] = $desdeIso;
}
if ($hastaIso !== '') {
    $condiciones[] = 't.fecha_prestamo <= :hasta';
    $params[':hasta'] = $hastaIso;
}
$where = count($condiciones) > 0 ? ' WHERE ' . implode(' AND ', $condiciones) : '';

// Paginación: 5 por página; un número inválido o fuera de rango cae en una página válida.
$porPagina = 5;
$total = 0;
$totalPaginas = 1;
$pagina = 1;
$visibles = [];
$errorBd = '';

try {
    $pdo = Conexion::obtener();

    $contar = $pdo->prepare("SELECT COUNT(*) FROM ($base) t$where");
    $contar->execute($params);
    $total = (int) $contar->fetchColumn();

    $totalPaginas = max(1, (int) ceil($total / $porPagina));
    $pagina = filter_var(isset($_GET['pagina']) ? $_GET['pagina'] : 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($pagina === false) {
        $pagina = 1;
    }
    if ($pagina > $totalPaginas) {
        $pagina = $totalPaginas;
    }

    $listar = $pdo->prepare("SELECT t.* FROM ($base) t$where ORDER BY t.id_prestamo DESC LIMIT :limite OFFSET :desplazamiento");
    foreach ($params as $nombre => $valor) {
        $listar->bindValue($nombre, $valor);
    }
    $listar->bindValue(':limite', $porPagina, PDO::PARAM_INT);
    $listar->bindValue(':desplazamiento', ($pagina - 1) * $porPagina, PDO::PARAM_INT);
    $listar->execute();
    $visibles = $listar->fetchAll();
} catch (PDOException $e) {
    error_log('Listado de préstamos: ' . $e->getMessage());
    $errorBd = 'No se pudo cargar el listado. Intenta más tarde.';
}

require_once 'includes/encabezado.php';
?>
    <h1>Préstamos de equipos</h1>

    <section class="eq02-formulario">
      <h2>Buscar</h2>
      <form method="get" action="principal_listado.php" class="eq02-filtros">
        <input type="hidden" name="estado" value="<?= escapar($estado) ?>">
        <input type="hidden" name="fecha_desde" value="<?= escapar($desde) ?>">
        <input type="hidden" name="fecha_hasta" value="<?= escapar($hasta) ?>">
        <div class="eq02-campo">
          <label for="buscar">Estudiante o código de inventario</label>
          <input type="search" id="buscar" name="buscar" maxlength="60" value="<?= escapar($buscar) ?>" placeholder="Ej.: demo.estudiante o RED-50201">
        </div>
        <div class="eq02-campo">
          <button type="submit" class="eq02-boton">Buscar</button>
        </div>
      </form>
    </section>

    <section class="eq02-formulario">
      <h2>Filtrar por estado y fechas</h2>
      <form method="get" action="principal_listado.php" class="eq02-filtros">
        <input type="hidden" name="buscar" value="<?= escapar($buscar) ?>">
        <div class="eq02-campo">
          <label for="estado">Estado</label>
          <select id="estado" name="estado">
            <option value="todos"<?= $estado === 'todos' ? ' selected' : '' ?>>Todos</option>
            <option value="activo"<?= $estado === 'activo' ? ' selected' : '' ?>>Activo</option>
            <option value="reservado"<?= $estado === 'reservado' ? ' selected' : '' ?>>Reservado</option>
            <option value="vencido"<?= $estado === 'vencido' ? ' selected' : '' ?>>Vencido</option>
            <option value="devuelto"<?= $estado === 'devuelto' ? ' selected' : '' ?>>Devuelto</option>
          </select>
        </div>
        <div class="eq02-campo">
          <label for="fecha_desde">Desde</label>
          <input type="text" placeholder="dd/mm/aaaa" pattern="[0-9]{2}/[0-9]{2}/[0-9]{4}" maxlength="10" id="fecha_desde" name="fecha_desde" value="<?= escapar($desde) ?>">
        </div>
        <div class="eq02-campo">
          <label for="fecha_hasta">Hasta</label>
          <input type="text" placeholder="dd/mm/aaaa" pattern="[0-9]{2}/[0-9]{2}/[0-9]{4}" maxlength="10" id="fecha_hasta" name="fecha_hasta" value="<?= escapar($hasta) ?>">
        </div>
        <div class="eq02-campo">
          <button type="submit" class="eq02-boton">Filtrar</button>
        </div>
      </form>
    </section>

    <section>
      <h2>Resultados</h2>
      <p class="eq02-nota">Datos de la base de datos sigel. Se muestran 5 por página.</p>
      <?php if ($errorBd !== ''): ?>
        <p class="eq02-errores" role="alert"><?= escapar($errorBd) ?></p>
      <?php endif; ?>
      <p class="eq02-acciones"><a href="principal_formulario.php?rol=<?= escapar($sesion['rol']) ?>" class="eq02-boton">Nuevo préstamo</a></p>
      <div class="eq02-tabla-contenedor">
        <table>
          <caption>Préstamos encontrados (<?= $total ?>)</caption>
          <thead>
            <tr>
              <th scope="col">Código</th>
              <th scope="col">Equipo</th>
              <th scope="col">Estudiante</th>
              <th scope="col">Préstamo</th>
              <th scope="col">Devolución</th>
              <th scope="col">Estado</th>
              <th scope="col">Acciones</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($total === 0 && $errorBd === ''): ?>
              <tr><td colspan="7">No hay préstamos con esos filtros.</td></tr>
            <?php endif; ?>
            <?php foreach ($visibles as $p): ?>
              <?php
                $clase = 'eq02-estado';
                if ($p['estado_real'] === 'Vencido') {
                    $clase .= ' eq02-estado-vencido';
                }
                if ($p['estado_real'] === 'Devuelto') {
                    $clase .= ' eq02-estado-devuelto';
                }
                $idFila = (int) $p['id_prestamo'];
              ?>
              <tr>
                <th scope="row"><?= escapar($p['codigo_inventario']) ?></th>
                <td><?= escapar($p['equipo']) ?></td>
                <td><?= escapar($p['solicitante']) ?><br><small><?= escapar($p['correo']) ?></small></td>
                <td><time datetime="<?= escapar($p['fecha_prestamo']) ?>"><?= escapar(formatear_fecha($p['fecha_prestamo'])) ?></time></td>
                <td><time datetime="<?= escapar($p['fecha_devolucion']) ?>"><?= escapar(formatear_fecha($p['fecha_devolucion'])) ?></time></td>
                <td><span class="<?= escapar($clase) ?>"><?= escapar($p['estado_real']) ?></span></td>
                <td>
                  <?php if ($sesion['rol'] === 'laboratorista' && ($p['estado_real'] !== 'Devuelto' || $p['estado_devolucion'] === null)): ?>
                    <form method="post" action="procesar_devolucion.php" class="eq02-filtros">
                      <input type="hidden" name="id_prestamo" value="<?= $idFila ?>">
                      <label for="devolucion-<?= $idFila ?>">Estado al devolver</label>
                      <select id="devolucion-<?= $idFila ?>" name="estado_devolucion">
                        <option value="Bueno">Bueno</option>
                        <option value="Dañado">Dañado</option>
                        <option value="Perdido">Perdido</option>
                      </select>
                      <button type="submit" class="eq02-boton"><?= $p['estado_real'] === 'Devuelto' ? 'Registrar estado' : 'Registrar devolución' ?></button>
                    </form>
                  <?php elseif ($p['estado_devolucion'] !== null): ?>
                    Devuelto: <?= escapar($p['estado_devolucion']) ?>
                  <?php else: ?>
                    Sin acciones
                  <?php endif; ?>
                  <?php if ($sesion['rol'] === 'administrador'): ?>
                    <a href="principal_eliminar.php?rol=administrador&amp;id=<?= $idFila ?>" aria-label="Eliminar préstamo <?= $idFila ?>">Eliminar</a>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
          <tfoot>
            <tr>
              <td colspan="7"><?= $total ?> préstamos · página <?= $pagina ?> de <?= $totalPaginas ?></td>
            </tr>
          </tfoot>
        </table>
      </div>
      <nav aria-label="Paginación" class="eq02-acciones">
        <?php if ($pagina > 1): ?>
          <a href="?<?= escapar(http_build_query(array_merge($_GET, ['pagina' => $pagina - 1]))) ?>" class="eq02-boton eq02-boton-secundario">Anterior</a>
        <?php endif; ?>
        <span>Página <?= $pagina ?> de <?= $totalPaginas ?></span>
        <?php if ($pagina < $totalPaginas): ?>
          <a href="?<?= escapar(http_build_query(array_merge($_GET, ['pagina' => $pagina + 1]))) ?>" class="eq02-boton eq02-boton-secundario">Siguiente</a>
        <?php endif; ?>
      </nav>
    </section>
<?php require_once 'includes/pie.php'; ?>
