-- Sistema de Control de Prestamos de Equipo Tecnologico
-- Script DDL: crea las cuatro tablas del sistema.
--
-- Este script NO crea ni selecciona una base de datos.
-- Debe ejecutarse sobre la base asignada, por ejemplo:
--   mariadb -u usrdb-01 -p db_inventario < db.sql

-- 1. Inventario. Cada equipo tiene un codigo institucional unico.
CREATE TABLE Equipo (
  id_equipo INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_inventario VARCHAR(30) NOT NULL,
  descripcion VARCHAR(255) NOT NULL,
  categoria VARCHAR(80) NOT NULL,
  marca VARCHAR(80) NOT NULL,
  modelo VARCHAR(80) NOT NULL,
  condicion VARCHAR(30) NOT NULL DEFAULT 'bueno',
  estado VARCHAR(20) NOT NULL DEFAULT 'disponible',
  PRIMARY KEY (id_equipo),
  UNIQUE KEY uq_equipo_inventario (id_inventario),
  CONSTRAINT chk_equipo_condicion
    CHECK (condicion IN ('bueno', 'regular', 'danado')),
  CONSTRAINT chk_equipo_estado
    CHECK (estado IN ('disponible', 'prestado', 'mantenimiento', 'baja'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Solicitantes. id_solicitante es su numero institucional o de empleado.
CREATE TABLE Solicitante (
  id_solicitante VARCHAR(30) NOT NULL,
  nombre VARCHAR(120) NOT NULL,
  departamento VARCHAR(100) NOT NULL,
  PRIMARY KEY (id_solicitante)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Personal que opera o consulta la aplicacion.
CREATE TABLE Usuario (
  id_usuario INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre VARCHAR(120) NOT NULL,
  usuario_login VARCHAR(80) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  rol VARCHAR(20) NOT NULL,
  activo BOOLEAN NOT NULL DEFAULT TRUE, -- 1 = activo, 0 = desactivado
  PRIMARY KEY (id_usuario),
  UNIQUE KEY uq_usuario_login (usuario_login),
  CONSTRAINT chk_usuario_rol
    CHECK (rol IN ('administrador', 'consulta'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Historial de prestamos y devoluciones.
CREATE TABLE Historial_Prestamo_Devolucion (
  id_historial INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_equipo INT UNSIGNED NOT NULL,
  id_solicitante VARCHAR(30) NOT NULL,
  id_usuario INT UNSIGNED NOT NULL,
  id_usuario_recepcion INT UNSIGNED NULL,
  fecha_prestamo DATETIME NOT NULL, -- Fecha real de entrega del equipo
  fecha_prev_dev DATETIME NOT NULL, -- Fecha prevista de devolucion
  fecha_devolucion DATETIME NULL, -- Fecha real de devolucion
  condicion_prestamo VARCHAR(30) NOT NULL, -- Condicion al prestar el equipo
  condicion_devolucion VARCHAR(30) NULL, -- Condicion al devolver el equipo
  PRIMARY KEY (id_historial),
  KEY idx_historial_equipo (id_equipo),
  KEY idx_historial_solicitante (id_solicitante),
  KEY idx_historial_usuario (id_usuario),
  KEY idx_historial_usuario_recepcion (id_usuario_recepcion),
  CONSTRAINT fk_historial_equipo
    FOREIGN KEY (id_equipo) REFERENCES Equipo(id_equipo),
  CONSTRAINT fk_historial_solicitante
    FOREIGN KEY (id_solicitante) REFERENCES Solicitante(id_solicitante),
  CONSTRAINT fk_historial_usuario
    FOREIGN KEY (id_usuario) REFERENCES Usuario(id_usuario),
  CONSTRAINT fk_historial_usuario_recepcion
    FOREIGN KEY (id_usuario_recepcion) REFERENCES Usuario(id_usuario),
  CONSTRAINT chk_historial_fechas
    CHECK (fecha_prev_dev >= fecha_prestamo),
  CONSTRAINT chk_historial_devolucion_fecha
    CHECK (fecha_devolucion IS NULL OR fecha_devolucion >= fecha_prestamo),
  CONSTRAINT chk_historial_condicion_prestamo
    CHECK (condicion_prestamo IN ('bueno', 'regular', 'danado')),
  CONSTRAINT chk_historial_condicion_devolucion
    CHECK (condicion_devolucion IS NULL OR condicion_devolucion IN ('bueno', 'regular', 'danado')),
  CONSTRAINT chk_historial_devolucion_completa
    CHECK (
      (fecha_devolucion IS NULL AND condicion_devolucion IS NULL AND id_usuario_recepcion IS NULL)
      OR
      (fecha_devolucion IS NOT NULL AND condicion_devolucion IS NOT NULL AND id_usuario_recepcion IS NOT NULL)
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
