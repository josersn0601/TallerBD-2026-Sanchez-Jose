
CREATE DATABASE IF NOT EXISTS control_prestamos;
USE control_prestamos;

-- TABLA 1: EQUIPO
CREATE TABLE Equipo (
    id_equipo INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_inventario VARCHAR(30) UNIQUE,
    descripcion VARCHAR(255),
    categoria VARCHAR(80),
    marca VARCHAR(80),
    modelo VARCHAR(80),
    estado VARCHAR(20)
) ENGINE=InnoDB;

-- TABLA 2: SOLICITANTE
CREATE TABLE Solicitante (
    id_solicitante VARCHAR(30) PRIMARY KEY,
    nombre VARCHAR(120),
    departamento VARCHAR(100)
) ENGINE=InnoDB;

-- TABLA 3: USUARIO
CREATE TABLE Usuario (
    id_usuario INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(120),
    rol VARCHAR(20)
) ENGINE=InnoDB;

-- TABLA 4: HISTORIAL DE PRESTAMOS Y DEVOLUCIONES
CREATE TABLE Historial_Prestamo_Devolucion (
    id_historial INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_equipo INT UNSIGNED,
    id_solicitante VARCHAR(30),
    id_usuario INT UNSIGNED,
    id_prestamo INT UNSIGNED,
    id_devolucion INT UNSIGNED,
    fecha_prestamo DATETIME,
    fecha_prev_dev DATETIME,
    fecha_devolucion DATETIME,
    condicion_prestamo VARCHAR(30),
    condicion_devolucion VARCHAR(30),

    FOREIGN KEY (id_equipo)
        REFERENCES Equipo(id_equipo),

    FOREIGN KEY (id_solicitante)
        REFERENCES Solicitante(id_solicitante),

    FOREIGN KEY (id_usuario)
        REFERENCES Usuario(id_usuario)
) ENGINE=InnoDB;
