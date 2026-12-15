-- SIGEL · Hito #3 · Esquema de la base de datos
-- Motor: MySQL 8 o MariaDB (XAMPP). Codificación utf8mb4.
-- Orden de instalación: schema.sql -> procedimientos.sql -> seed.sql -> cambio_requerimiento.sql.
-- usuario.sql (usuario de la aplicación) puede ejecutarse en cualquier momento.
-- AVISO: este script borra las tablas si ya existen (solo para desarrollo).

CREATE DATABASE IF NOT EXISTS sigel CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sigel;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS auditoria;
DROP TABLE IF EXISTS prestamo_accesorio;
DROP TABLE IF EXISTS prestamos;
DROP TABLE IF EXISTS accesorios;
DROP TABLE IF EXISTS equipos;
DROP TABLE IF EXISTS categorias;
DROP TABLE IF EXISTS usuarios;
SET FOREIGN_KEY_CHECKS = 1;

-- Personas que usan el sistema. El rol se guarda como lista cerrada.
-- La contraseña se guarda solo como hash (password_hash en PHP).
CREATE TABLE usuarios (
  id_usuario      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre          VARCHAR(100) NOT NULL,
  correo          VARCHAR(120) NOT NULL,
  contrasena_hash VARCHAR(255) NOT NULL,
  rol             ENUM('estudiante','docente','laboratorista','administrador') NOT NULL,
  activo          TINYINT(1) NOT NULL DEFAULT 1,
  creado_en       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_usuario),
  UNIQUE KEY uq_usuarios_correo (correo),
  CONSTRAINT chk_usuarios_correo CHECK (correo LIKE '%@utp.ac.pa'),
  CONSTRAINT chk_usuarios_activo CHECK (activo IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Catálogo de categorías (tabla propia para no repetir texto en equipos).
CREATE TABLE categorias (
  id_categoria INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre       VARCHAR(40) NOT NULL,
  PRIMARY KEY (id_categoria),
  UNIQUE KEY uq_categorias_nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Inventario de equipos. El código tiene formato AAA-00000.
CREATE TABLE equipos (
  id_equipo         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  codigo_inventario CHAR(9) NOT NULL,
  nombre            VARCHAR(120) NOT NULL,
  id_categoria      INT UNSIGNED NOT NULL,
  en_reparacion     TINYINT(1) NOT NULL DEFAULT 0,
  lugar_retiro      VARCHAR(120) NOT NULL DEFAULT 'Pasillo de laboratorios, edificio 3, piso 4',
  marca             VARCHAR(60) NULL,
  numero_serie      VARCHAR(40) NULL,
  fecha_adquisicion DATE NULL,
  url_manual        VARCHAR(200) NULL,
  PRIMARY KEY (id_equipo),
  UNIQUE KEY uq_equipos_codigo (codigo_inventario),
  CONSTRAINT chk_equipos_codigo CHECK (codigo_inventario REGEXP '^[A-Z]{3}-[0-9]{5}$'),
  CONSTRAINT chk_equipos_reparacion CHECK (en_reparacion IN (0, 1)),
  CONSTRAINT fk_equipos_categoria FOREIGN KEY (id_categoria)
    REFERENCES categorias (id_categoria) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Accesorios que pueden acompañar un préstamo (cables, fuentes, sondas).
CREATE TABLE accesorios (
  id_accesorio INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre       VARCHAR(80) NOT NULL,
  PRIMARY KEY (id_accesorio),
  UNIQUE KEY uq_accesorios_nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Un préstamo une a una persona con un equipo.
-- El estado de la devolución (bueno, dañado o perdido) lo agrega sql/cambio_requerimiento.sql.
CREATE TABLE prestamos (
  id_prestamo       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_usuario        INT UNSIGNED NOT NULL,
  id_equipo         INT UNSIGNED NOT NULL,
  tipo_item         ENUM('equipo','kit') NOT NULL,
  fecha_prestamo    DATE NOT NULL,
  fecha_devolucion  DATE NOT NULL,
  motivo            VARCHAR(300) NOT NULL,
  estado            ENUM('Activo','Reservado','Vencido','Devuelto') NOT NULL DEFAULT 'Activo',
  PRIMARY KEY (id_prestamo),
  KEY idx_prestamos_equipo_estado (id_equipo, estado),
  KEY idx_prestamos_usuario_estado (id_usuario, estado),
  CONSTRAINT chk_prestamos_fechas CHECK (
    fecha_devolucion >= fecha_prestamo AND DATEDIFF(fecha_devolucion, fecha_prestamo) <= 3
  ),
  CONSTRAINT chk_prestamos_motivo CHECK (CHAR_LENGTH(motivo) BETWEEN 10 AND 300),
  CONSTRAINT fk_prestamos_usuario FOREIGN KEY (id_usuario)
    REFERENCES usuarios (id_usuario) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_prestamos_equipo FOREIGN KEY (id_equipo)
    REFERENCES equipos (id_equipo) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Relación N:M entre préstamos y accesorios (un préstamo puede llevar varios accesorios
-- y un accesorio aparece en varios préstamos).
CREATE TABLE prestamo_accesorio (
  id_prestamo  INT UNSIGNED NOT NULL,
  id_accesorio INT UNSIGNED NOT NULL,
  cantidad     TINYINT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (id_prestamo, id_accesorio),
  CONSTRAINT chk_pa_cantidad CHECK (cantidad BETWEEN 1 AND 10),
  CONSTRAINT fk_pa_prestamo FOREIGN KEY (id_prestamo)
    REFERENCES prestamos (id_prestamo) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_pa_accesorio FOREIGN KEY (id_accesorio)
    REFERENCES accesorios (id_accesorio) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bitácora: registra inicios de sesión y cambios hechos en la aplicación.
CREATE TABLE auditoria (
  id_auditoria BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_usuario   INT UNSIGNED NULL,
  accion       ENUM('login','insertar','actualizar','eliminar') NOT NULL,
  tabla        VARCHAR(40) NOT NULL,
  id_registro  INT UNSIGNED NULL,
  detalle      VARCHAR(255) NULL,
  creado_en    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_auditoria),
  KEY idx_auditoria_usuario (id_usuario),
  CONSTRAINT fk_auditoria_usuario FOREIGN KEY (id_usuario)
    REFERENCES usuarios (id_usuario) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
