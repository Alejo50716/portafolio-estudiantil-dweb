-- SIGEL · Hito #3 · Datos semilla
USE sigel;

INSERT INTO categorias (nombre) VALUES
  ('Redes'),
  ('Medición'),
  ('Electrónica'),
  ('Kit'),
  ('Cómputo');

INSERT INTO accesorios (nombre) VALUES
  ('Cable de red'),
  ('Fuente de poder'),
  ('Sonda de prueba');

-- Cuentas de demostración, una por rol.
INSERT INTO usuarios (nombre, correo, contrasena_hash, rol) VALUES
  ('Demo Estudiante', 'demo.estudiante@utp.ac.pa',
   '$2y$10$UkWROiUInax/FcHVZ2xDFu0YVTsKDbhykQS6SActHmPUUItkoxxaC', 'estudiante'),
  ('Demo Laboratorista', 'demo.laboratorista@utp.ac.pa',
   '$2y$10$KNSSKnwD8V2srBq9fuSIjepZVgQLEXpN2PpC.G3WORfdc9G9igHQ2', 'laboratorista'),
  ('Demo Docente', 'demo.docente@utp.ac.pa',
   '$2y$10$ATf5luGvEL9xTFl1SQq2TuQ5JHpYGXy7OOnn310mdDUjYtyDY.J1u', 'docente'),
  ('Demo Administrador', 'demo.administrador@utp.ac.pa',
   '$2y$10$3GBpnhtIG/kAx7qm1wgpb.0VFub9AZ3Ct5zPsbhGyLQP65ab5KzAy', 'administrador');

-- Solicitantes de los registros semilla (dictados en clase).
INSERT INTO usuarios (nombre, correo, contrasena_hash, rol) VALUES
  ('Nicolás Barría-Quintero', 'nicolas.barria@utp.ac.pa',
   '$2y$10$5KUyxyi8M4FdZ.im6Sx8Oucrj8Q/ocZkP40YerKrQ0zKAZMcPz2XS', 'estudiante'),
  ('Prof. Iris Valdivieso', 'iris.valdivieso@utp.ac.pa',
   '$2y$10$6ZEyV.0CGq7tLvpcN/wiJ.iiIVOsSg5NEipdKmEc1VEnvwRjCJCBO', 'docente'),
  ('Mª José Peña-D''Alessandro', 'mjose.pena@utp.ac.pa',
   '$2y$10$25pO3a/PdHulnSf3sxRmrOvprAkOKNP7AQrDn0NlZDBHWFcMPLvca', 'estudiante'),
  ('Ángel Núñez-Ibáñez', 'angel.nunez@utp.ac.pa',
   '$2y$10$1DyrgmV5X8WYxhIfIfdIqej4AlAAgO1.g13xoI/GRVy9RI21kjyhe', 'estudiante');

-- Equipos semilla (dictados en clase). RED-50205 está en reparación.
INSERT INTO equipos (codigo_inventario, nombre, id_categoria, en_reparacion) VALUES
  ('RED-50201', 'Router 2911',            (SELECT id_categoria FROM categorias WHERE nombre = 'Redes'), 0),
  ('RED-50202', 'Switch Catalyst 2960',   (SELECT id_categoria FROM categorias WHERE nombre = 'Redes'), 0),
  ('RED-50203', 'Kit de cableado Cat6',   (SELECT id_categoria FROM categorias WHERE nombre = 'Kit'),   0),
  ('RED-50204', 'Access Point & antena',  (SELECT id_categoria FROM categorias WHERE nombre = 'Redes'), 0),
  ('RED-50205', 'Router <i>1941</i>',     (SELECT id_categoria FROM categorias WHERE nombre = 'Redes'), 1);

-- Préstamos semilla (dictados en clase). El estado de devolución lo agrega cambio_requerimiento.sql.
INSERT INTO prestamos (id_usuario, id_equipo, tipo_item, fecha_prestamo, fecha_devolucion, motivo, estado) VALUES
  ((SELECT id_usuario FROM usuarios WHERE correo = 'nicolas.barria@utp.ac.pa'),
   (SELECT id_equipo FROM equipos WHERE codigo_inventario = 'RED-50201'),
   'equipo', '2026-12-01', '2026-12-03', 'Práctica de enrutamiento en el laboratorio.', 'Activo'),
  ((SELECT id_usuario FROM usuarios WHERE correo = 'iris.valdivieso@utp.ac.pa'),
   (SELECT id_equipo FROM equipos WHERE codigo_inventario = 'RED-50202'),
   'equipo', '2026-11-30', '2026-12-02', 'Demostración de VLAN para el curso de redes.', 'Devuelto'),
  ((SELECT id_usuario FROM usuarios WHERE correo = 'mjose.pena@utp.ac.pa'),
   (SELECT id_equipo FROM equipos WHERE codigo_inventario = 'RED-50203'),
   'kit', '2026-11-25', '2026-11-27', 'Montaje de cableado en la práctica de redes.', 'Vencido'),
  ((SELECT id_usuario FROM usuarios WHERE correo = 'angel.nunez@utp.ac.pa'),
   (SELECT id_equipo FROM equipos WHERE codigo_inventario = 'RED-50204'),
   'equipo', '2026-12-02', '2026-12-04', 'Reserva para la práctica de Wi-Fi.', 'Reservado');
