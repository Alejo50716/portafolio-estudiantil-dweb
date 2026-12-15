-- SIGEL · Hito #3 · Procedimientos almacenados
-- Ejecutar después de schema.sql y seed.sql.
-- Cada procedimiento hace sus cambios dentro de una transacción: si una regla falla,
-- se revierte todo y el error llega a PHP con un mensaje claro.

USE sigel;

DELIMITER $$

DROP PROCEDURE IF EXISTS sp_registrar_prestamo$$
-- Registra la solicitud de un préstamo con todas las reglas del sistema.
-- Bloquea la fila del equipo (FOR UPDATE) para que dos solicitudes no tomen el mismo equipo.
CREATE PROCEDURE sp_registrar_prestamo(
  IN  p_id_usuario       INT UNSIGNED,
  IN  p_id_equipo        INT UNSIGNED,
  IN  p_tipo             VARCHAR(10),
  IN  p_fecha_prestamo   DATE,
  IN  p_fecha_devolucion DATE,
  IN  p_motivo           VARCHAR(300),
  OUT p_id_prestamo      INT UNSIGNED
)
BEGIN
  DECLARE v_reparacion TINYINT(1);
  DECLARE v_ocupado    INT DEFAULT 0;
  DECLARE v_vencidos   INT DEFAULT 0;
  DECLARE v_activos    INT DEFAULT 0;
  DECLARE v_limite     INT DEFAULT 3;

  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;
  END;
  DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_reparacion = NULL;

  SET p_id_prestamo = NULL;
  START TRANSACTION;

  SELECT en_reparacion INTO v_reparacion
    FROM equipos WHERE id_equipo = p_id_equipo FOR UPDATE;
  IF v_reparacion IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El código de inventario no existe.';
  END IF;
  IF v_reparacion = 1 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Equipo no disponible.';
  END IF;

  SELECT COUNT(*) INTO v_ocupado FROM prestamos
    WHERE id_equipo = p_id_equipo AND estado <> 'Devuelto';
  IF v_ocupado > 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Equipo no disponible: ya está prestado.';
  END IF;

  SELECT COUNT(*) INTO v_vencidos FROM prestamos
    WHERE id_usuario = p_id_usuario
      AND (estado = 'Vencido' OR (estado = 'Activo' AND fecha_devolucion < CURDATE()));
  IF v_vencidos > 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Tienes un préstamo vencido. No puedes solicitar otro hasta devolverlo.';
  END IF;

  SELECT COUNT(*) INTO v_activos FROM prestamos
    WHERE id_usuario = p_id_usuario AND estado <> 'Devuelto';
  IF v_activos >= v_limite THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Ya tienes el máximo de 3 equipos prestados.';
  END IF;

  IF DATEDIFF(p_fecha_devolucion, p_fecha_prestamo) < 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La devolución no puede ser anterior al préstamo.';
  END IF;
  IF DATEDIFF(p_fecha_devolucion, p_fecha_prestamo) > 3 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La devolución no puede ser más de 3 días después del préstamo.';
  END IF;

  INSERT INTO prestamos (id_usuario, id_equipo, tipo_item, fecha_prestamo, fecha_devolucion, motivo, estado)
    VALUES (p_id_usuario, p_id_equipo, p_tipo, p_fecha_prestamo, p_fecha_devolucion, p_motivo, 'Activo');
  SET p_id_prestamo = LAST_INSERT_ID();

  INSERT INTO auditoria (id_usuario, accion, tabla, id_registro, detalle)
    VALUES (p_id_usuario, 'insertar', 'prestamos', p_id_prestamo, 'Solicitud de préstamo');

  COMMIT;
END$$

DROP PROCEDURE IF EXISTS sp_devolver_equipo$$
-- Registra la devolución de un préstamo. Si el equipo vuelve dañado, queda en reparación
-- y deja de aparecer como disponible (cambio de requerimiento).
CREATE PROCEDURE sp_devolver_equipo(
  IN p_id_prestamo INT UNSIGNED,
  IN p_estado      VARCHAR(10)
)
BEGIN
  DECLARE v_id_equipo INT UNSIGNED;
  DECLARE v_id_usuario INT UNSIGNED;
  DECLARE v_estado    VARCHAR(10);

  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;
  END;
  DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_id_equipo = NULL;

  START TRANSACTION;

  SELECT id_equipo, id_usuario, estado INTO v_id_equipo, v_id_usuario, v_estado
    FROM prestamos WHERE id_prestamo = p_id_prestamo FOR UPDATE;
  IF v_id_equipo IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El préstamo no existe.';
  END IF;
  IF v_estado = 'Devuelto' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El préstamo ya fue devuelto.';
  END IF;
  IF p_estado NOT IN ('Bueno', 'Dañado') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El estado de devolución no es válido.';
  END IF;

  UPDATE prestamos
    SET estado = 'Devuelto', estado_devolucion = p_estado
    WHERE id_prestamo = p_id_prestamo;

  IF p_estado = 'Dañado' THEN
    UPDATE equipos SET en_reparacion = 1 WHERE id_equipo = v_id_equipo;
  END IF;

  INSERT INTO auditoria (id_usuario, accion, tabla, id_registro, detalle)
    VALUES (v_id_usuario, 'actualizar', 'prestamos', p_id_prestamo, CONCAT('Devolución: ', p_estado));

  COMMIT;
END$$

DELIMITER ;
