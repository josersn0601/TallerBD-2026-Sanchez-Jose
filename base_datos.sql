-- Instalacion completa para una base de pruebas vacia y autorizada.
-- Crear y seleccionar la base desde el cliente antes de importar.
-- Ejemplo: mariadb -u USUARIO -p control_equipos_prueba < base_datos.sql
-- No importar en db_inventario. Los CREATE IF NOT EXISTS no migran tablas.
SET NAMES utf8mb4;

-- 1. Inventario. Cada equipo tiene un codigo institucional unico.
CREATE TABLE IF NOT EXISTS Equipo (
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
CREATE TABLE IF NOT EXISTS Solicitante (
  id_solicitante VARCHAR(30) NOT NULL,
  nombre VARCHAR(120) NOT NULL,
  departamento VARCHAR(100) NOT NULL,
  PRIMARY KEY (id_solicitante)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Personal que opera o consulta la aplicacion.
CREATE TABLE IF NOT EXISTS Usuario (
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
CREATE TABLE IF NOT EXISTS Historial_Prestamo_Devolucion (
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

DELIMITER //

CREATE FUNCTION IF NOT EXISTS dias_retraso_prestamo(
    p_fecha_prevista DATETIME, p_fecha_devolucion DATETIME, p_fecha_corte DATETIME
)
RETURNS INT
DETERMINISTIC
NO SQL
RETURN GREATEST(0, TIMESTAMPDIFF(
    DAY, p_fecha_prevista, COALESCE(p_fecha_devolucion, p_fecha_corte)
))//

CREATE PROCEDURE IF NOT EXISTS consultar_historial_equipo(IN p_inventario VARCHAR(30))
READS SQL DATA
SQL SECURITY INVOKER
BEGIN
    SELECT h.id_historial, e.id_inventario, s.nombre AS solicitante,
           u.usuario_login AS registra, r.usuario_login AS recibe,
           h.fecha_prestamo, h.fecha_prev_dev, h.fecha_devolucion,
           CASE
               WHEN h.fecha_devolucion IS NOT NULL THEN 'Devuelto'
               WHEN h.fecha_prev_dev < NOW() THEN 'Vencido'
               ELSE 'Pendiente'
           END AS estado,
           dias_retraso_prestamo(h.fecha_prev_dev, h.fecha_devolucion, NOW()) AS dias_retraso
    FROM Historial_Prestamo_Devolucion h
    JOIN Equipo e ON e.id_equipo = h.id_equipo
    JOIN Solicitante s ON s.id_solicitante = h.id_solicitante
    JOIN Usuario u ON u.id_usuario = h.id_usuario
    LEFT JOIN Usuario r ON r.id_usuario = h.id_usuario_recepcion
    WHERE e.id_inventario = p_inventario
    ORDER BY h.fecha_prestamo DESC, h.id_historial DESC;
END//

-- Una devolucion confirmada no se puede reabrir ni alterar.
-- El primer UPDATE de devoluciones.php parte de una fecha NULL y se permite.
CREATE TRIGGER IF NOT EXISTS proteger_devolucion_registrada
BEFORE UPDATE ON Historial_Prestamo_Devolucion
FOR EACH ROW
BEGIN
    IF OLD.fecha_devolucion IS NOT NULL AND (
        NOT (NEW.fecha_devolucion <=> OLD.fecha_devolucion)
        OR NOT (NEW.condicion_devolucion <=> OLD.condicion_devolucion)
        OR NOT (NEW.id_usuario_recepcion <=> OLD.id_usuario_recepcion)
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La devolucion ya fue registrada';
    END IF;
END//

DELIMITER ;

-- Datos ficticios. Los codigos DEMO-* se reservan para este ejemplo.
-- El usuario historico esta inactivo y tiene un marcador de hash inutilizable.
START TRANSACTION;

INSERT INTO Equipo (id_inventario, descripcion, categoria, marca, modelo)
VALUES ('DEMO-EQUIPO-01', 'Proyector de demostracion', 'Proyeccion', 'Marca demo', 'Modelo demo')
ON DUPLICATE KEY UPDATE id_equipo = id_equipo;

INSERT INTO Solicitante (id_solicitante, nombre, departamento)
VALUES ('DEMO-SOL-01', 'Solicitante de prueba', 'Laboratorio')
ON DUPLICATE KEY UPDATE id_solicitante = id_solicitante;

INSERT INTO Usuario (nombre, usuario_login, password_hash, rol, activo)
VALUES ('Operador historico de prueba', 'demo_historico', '!', 'consulta', FALSE)
ON DUPLICATE KEY UPDATE id_usuario = id_usuario;

INSERT INTO Historial_Prestamo_Devolucion
    (id_equipo, id_solicitante, id_usuario, id_usuario_recepcion,
     fecha_prestamo, fecha_prev_dev, fecha_devolucion, condicion_prestamo, condicion_devolucion)
SELECT e.id_equipo, s.id_solicitante, u.id_usuario, u.id_usuario,
       '2026-01-10 09:00:00', '2026-01-11 09:00:00', '2026-01-12 09:00:00', 'bueno', 'bueno'
FROM Equipo e
JOIN Solicitante s ON s.id_solicitante = 'DEMO-SOL-01'
JOIN Usuario u ON u.usuario_login = 'demo_historico'
WHERE e.id_inventario = 'DEMO-EQUIPO-01'
  AND NOT EXISTS (
      SELECT 1 FROM Historial_Prestamo_Devolucion h
      WHERE h.id_equipo = e.id_equipo AND h.fecha_prestamo = '2026-01-10 09:00:00'
  );

COMMIT;

SELECT e.id_inventario, s.nombre, h.fecha_devolucion
FROM Historial_Prestamo_Devolucion h
JOIN Equipo e ON e.id_equipo = h.id_equipo
JOIN Solicitante s ON s.id_solicitante = h.id_solicitante
WHERE e.id_inventario = 'DEMO-EQUIPO-01';

-- Demostracion de INSERT, UPDATE, DELETE y COMMIT. El equipo descartable
-- se crea y se elimina en la misma transaccion y nunca tiene historial.
START TRANSACTION;
SET @codigo_commit = CONCAT('TX-', LEFT(REPLACE(UUID(), '-', ''), 27));
INSERT INTO Equipo (id_inventario, descripcion, categoria, marca, modelo)
VALUES (@codigo_commit, 'Equipo descartable', 'Prueba', 'Demo', 'Demo');
SET @equipo_commit = LAST_INSERT_ID();
UPDATE Equipo SET estado = 'baja' WHERE id_equipo = @equipo_commit;
DELETE FROM Equipo
WHERE id_equipo = @equipo_commit AND estado = 'baja'
  AND NOT EXISTS (
      SELECT 1 FROM Historial_Prestamo_Devolucion h WHERE h.id_equipo = Equipo.id_equipo
  );
SELECT ROW_COUNT() AS eliminados_esperado_1;
COMMIT;
SELECT COUNT(*) AS filas_commit_esperado_0 FROM Equipo WHERE id_inventario = @codigo_commit;

-- Demostracion de ROLLBACK. Se ve la insercion dentro de la transaccion.
START TRANSACTION;
SET @codigo_rollback = CONCAT('TX-', LEFT(REPLACE(UUID(), '-', ''), 27));
INSERT INTO Equipo (id_inventario, descripcion, categoria, marca, modelo)
VALUES (@codigo_rollback, 'Equipo de rollback', 'Prueba', 'Demo', 'Demo');
SELECT COUNT(*) AS antes_esperado_1 FROM Equipo WHERE id_inventario = @codigo_rollback;
ROLLBACK;
SELECT COUNT(*) AS despues_esperado_0 FROM Equipo WHERE id_inventario = @codigo_rollback;
