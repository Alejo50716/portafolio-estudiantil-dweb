<?php
define('APP_ACCESO', true);
require_once 'includes/funciones.php';
require_once 'clases/Conexion.php';

// Gestionar el inventario es solo para el administrador.
requerir_sesion(['administrador']);
$sesion = usuario_sesion();

$titulo = 'Registro de equipos';
$descripcion = 'Registro, edición y listado de los equipos del inventario del laboratorio con su código de inventario.';
$pagina_actual = 'secundaria_formulario.php';

$categorias = [];
$equipos = [];
$equipoEditar = null;
$errorBd = '';

try {
    $pdo = Conexion::obtener();
    $categorias = $pdo->query('SELECT id_categoria, nombre FROM categorias ORDER BY nombre')->fetchAll();

    $equipos = $pdo->query(
        'SELECT e.id_equipo, e.codigo_inventario, e.nombre, c.nombre AS categoria, e.en_reparacion
         FROM equipos e
         JOIN categorias c ON c.id_categoria = e.id_categoria
         ORDER BY e.codigo_inventario'
    )->fetchAll();

    // Modo edición: la dirección trae ?editar=ID y el formulario se llena con sus datos.
    $editar = filter_var(isset($_GET['editar']) ? $_GET['editar'] : '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($editar !== false) {
        $consulta = $pdo->prepare(
            'SELECT id_equipo, codigo_inventario, nombre, id_categoria, en_reparacion, marca, numero_serie,
                    DATE_FORMAT(fecha_adquisicion, "%d/%m/%Y") AS fecha_adquisicion, url_manual
             FROM equipos WHERE id_equipo = :id'
        );
        $consulta->execute([':id' => $editar]);
        $equipoEditar = $consulta->fetch() ?: null;
    }
} catch (PDOException $e) {
    error_log('Gestión de equipos: ' . $e->getMessage());
    $errorBd = 'No se pudo cargar el inventario. Intenta más tarde.';
}

$editando = $equipoEditar !== null;
$valor = function ($campo) use ($equipoEditar) {
    return $equipoEditar !== null && $equipoEditar[$campo] !== null ? escapar($equipoEditar[$campo]) : '';
};

require_once 'includes/encabezado.php';
?>
    <h1>Equipos del inventario</h1>
<?php if ($errorBd !== ''): ?>
    <p class="eq02-errores" role="alert"><?= escapar($errorBd) ?></p>
<?php endif; ?>
    <div class="eq02-dos-columnas">
      <section class="eq02-formulario">
        <h2><?= $editando ? 'Editar equipo ' . escapar($equipoEditar['codigo_inventario']) : 'Registrar equipo' ?></h2>
        <form action="procesar_secundaria.php" method="post">
          <input type="hidden" name="accion" value="<?= $editando ? 'editar' : 'crear' ?>">
          <?php if ($editando): ?>
          <input type="hidden" name="id_equipo" value="<?= (int) $equipoEditar['id_equipo'] ?>">
          <?php endif; ?>
          <p class="eq02-nota">Los campos marcados con <span class="eq02-obligatorio">*</span> son obligatorios.</p>
          <fieldset>
            <legend>Identificación</legend>
            <div class="eq02-rejilla">
              <div class="eq02-campo">
                <label for="codigo_inventario">Código de inventario <span class="eq02-obligatorio" aria-hidden="true">*</span></label>
                <input type="text" id="codigo_inventario" name="codigo_inventario" required pattern="[A-Z]{3}-[0-9]{5}" minlength="9" maxlength="9" autocomplete="off" placeholder="RED-00123" value="<?= $valor('codigo_inventario') ?>"<?= $editando ? ' readonly' : '' ?>>
              </div>
              <div class="eq02-campo">
                <label for="nombre_equipo">Nombre del equipo <span class="eq02-obligatorio" aria-hidden="true">*</span></label>
                <input type="text" id="nombre_equipo" name="nombre_equipo" required minlength="3" maxlength="80" placeholder="Osciloscopio digital" value="<?= $valor('nombre') ?>">
              </div>
              <div class="eq02-campo">
                <label for="marca">Marca y modelo</label>
                <input type="text" id="marca" name="marca" maxlength="60" placeholder="Rigol DS1054Z" value="<?= $valor('marca') ?>">
              </div>
              <div class="eq02-campo">
                <label for="numero_serie">Número de serie</label>
                <input type="text" id="numero_serie" name="numero_serie" maxlength="40" autocomplete="off" placeholder="DS1ZA2020" value="<?= $valor('numero_serie') ?>">
              </div>
            </div>
          </fieldset>
          <fieldset>
            <legend>Clasificación</legend>
            <div class="eq02-rejilla">
              <div class="eq02-campo">
                <label for="categoria">Categoría <span class="eq02-obligatorio" aria-hidden="true">*</span></label>
                <select id="categoria" name="categoria" required>
                  <option value="">Seleccione</option>
<?php foreach ($categorias as $c): ?>
                  <option value="<?= (int) $c['id_categoria'] ?>"<?= $editando && (int) $equipoEditar['id_categoria'] === (int) $c['id_categoria'] ? ' selected' : '' ?>><?= escapar($c['nombre']) ?></option>
<?php endforeach; ?>
                </select>
              </div>
              <div class="eq02-campo">
                <label for="fecha_adquisicion">Fecha de adquisición</label>
                <input type="text" id="fecha_adquisicion" name="fecha_adquisicion" placeholder="dd/mm/aaaa" pattern="[0-9]{2}/[0-9]{2}/[0-9]{4}" maxlength="10" value="<?= $valor('fecha_adquisicion') ?>">
              </div>
              <div class="eq02-campo">
                <label for="url_manual">Enlace al manual</label>
                <input type="url" id="url_manual" name="url_manual" maxlength="200" placeholder="https://fabricante.com/manual.pdf" value="<?= $valor('url_manual') ?>">
              </div>
            </div>
            <div class="eq02-opcion">
              <input type="checkbox" id="disponible" name="disponible" value="1"<?= !$editando || (int) $equipoEditar['en_reparacion'] === 0 ? ' checked' : '' ?>>
              <label for="disponible">Disponible para préstamo (si no está marcado, el equipo queda en reparación)</label>
            </div>
          </fieldset>
          <button type="submit" class="eq02-boton"><?= $editando ? 'Guardar cambios' : 'Guardar equipo' ?></button>
          <?php if ($editando): ?>
          <a href="secundaria_formulario.php?rol=<?= escapar($sesion['rol']) ?>" class="eq02-boton eq02-boton-secundario">Cancelar edición</a>
          <?php endif; ?>
        </form>
      </section>
      <aside class="eq02-aside">
        <h2>Códigos por categoría</h2>
        <ul>
          <li><code>ELE</code> electrónica: osciloscopios, fuentes y generadores</li>
          <li><code>MED</code> medición: multímetros</li>
          <li><code>RED</code> redes</li>
          <li><code>KIT</code> kits</li>
          <li><code>COM</code> cómputo</li>
        </ul>
      </aside>
    </div>

    <section>
      <h2>Listado de equipos</h2>
      <div class="eq02-tabla-contenedor">
        <table>
          <caption>Equipos registrados en el inventario (<?= count($equipos) ?>)</caption>
          <thead>
            <tr>
              <th scope="col">Código</th>
              <th scope="col">Equipo</th>
              <th scope="col">Categoría</th>
              <th scope="col">Estado</th>
              <th scope="col">Acciones</th>
            </tr>
          </thead>
          <tbody>
<?php if (count($equipos) === 0): ?>
            <tr><td colspan="5">No hay equipos registrados.</td></tr>
<?php endif; ?>
<?php foreach ($equipos as $e): ?>
            <tr>
              <th scope="row"><?= escapar($e['codigo_inventario']) ?></th>
              <td><?= escapar($e['nombre']) ?></td>
              <td><?= escapar($e['categoria']) ?></td>
              <td><?= $e['en_reparacion'] ? 'En reparación' : 'Disponible' ?></td>
              <td>
                <a href="secundaria_formulario.php?rol=<?= escapar($sesion['rol']) ?>&amp;editar=<?= (int) $e['id_equipo'] ?>" aria-label="Editar <?= escapar($e['codigo_inventario']) ?>">Editar</a>
                ·
                <a href="secundaria_eliminar.php?rol=<?= escapar($sesion['rol']) ?>&amp;id=<?= (int) $e['id_equipo'] ?>" aria-label="Eliminar <?= escapar($e['codigo_inventario']) ?>">Eliminar</a>
              </td>
            </tr>
<?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>
<?php require_once 'includes/pie.php'; ?>
