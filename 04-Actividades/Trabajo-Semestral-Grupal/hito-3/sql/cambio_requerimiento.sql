-- SIGEL · Hito #3 · Cambio de requerimiento (dictado en clase)
-- Enunciado: "Al devolver un equipo se registra su estado (bueno, dañado o perdido) y se listan
-- los equipos dañados con su último solicitante."
-- Pruebas: el préstamo devuelto RED-50202 puede marcarse como dañado y aparecer en la lista.
--
-- Orden de instalación: schema.sql -> procedimientos.sql -> seed.sql -> cambio_requerimiento.sql
-- Este archivo se ejecuta una sola vez, sobre una base que ya tiene datos.

USE sigel;

-- 1. Nueva columna en prestamos: NULL hasta que el equipo se devuelve.
ALTER TABLE prestamos
  ADD COLUMN estado_devolucion ENUM('Bueno','Dañado','Perdido') NULL DEFAULT NULL AFTER estado;

-- 2. Registrar la devolución con su estado. Un préstamo ya devuelto sin estado registrado
--    sí puede recibir su estado (así se marca como dañado el préstamo de RED-50202).
--    Dañado o perdido dejan el equipo en reparación, para que no vuelva a prestarse.
DELIMITER $$

DROP PROCEDURE IF EXISTS sp_devolver_equipo$$
CREATE PROCEDURE sp_devolver_equipo(
  IN p_id_prestamo INT UNSIGNED,
  IN p_estado      VARCHAR(10)
)
BEGIN
  DECLARE v_id_equipo  INT UNSIGNED;
  DECLARE v_id_usuario INT UNSIGNED;
  DECLARE v_estado     VARCHAR(10);
  DECLARE v_estado_dev VARCHAR(10);

  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;
  END;
  DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_id_equipo = NULL;

  START TRANSACTION;

  SELECT id_equipo, id_usuario, estado, estado_devolucion
    INTO v_id_equipo, v_id_usuario, v_estado, v_estado_dev
    FROM prestamos WHERE id_prestamo = p_id_prestamo FOR UPDATE;

  IF v_id_equipo IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El préstamo no existe.';
  END IF;
  IF v_estado = 'Devuelto' AND v_estado_dev IS NOT NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El préstamo ya fue devuelto.';
  END IF;
  IF p_estado NOT IN ('Bueno', 'Dañado', 'Perdido') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El estado de devolución no es válido.';
  END IF;

  UPDATE prestamos
    SET estado = 'Devuelto', estado_devolucion = p_estado
    WHERE id_prestamo = p_id_prestamo;

  IF p_estado IN ('Dañado', 'Perdido') THEN
    UPDATE equipos SET en_reparacion = 1 WHERE id_equipo = v_id_equipo;
  END IF;

  INSERT INTO auditoria (id_usuario, accion, tabla, id_registro, detalle)
    VALUES (v_id_usuario, 'actualizar', 'prestamos', p_id_prestamo, CONCAT('Devolución: ', p_estado));

  COMMIT;
END$$

DELIMITER ;
