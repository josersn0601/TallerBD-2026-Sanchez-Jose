# TallerBD-2026-Sanchez-Jose

## Proyecto Integrador - Taller de Base de Datos

**Nombre del proyecto:** Sistema de Control de Préstamos de Equipo Tecnológico

**Base de datos:** `control_prestamos_corregido`

**Etapa del proyecto:** Primera entrega - Diseño y estructura de la base de datos (DDL).

## 1. Descripción del proyecto

El proyecto consiste en desarrollar una aplicación web para administrar los préstamos y devoluciones de equipos tecnológicos pertenecientes a una institución educativa.

El sistema permitirá llevar un registro de los equipos, solicitantes y usuarios, así como conservar el historial de préstamos y devoluciones realizados.

Su objetivo principal es mejorar el control del inventario, identificar los equipos disponibles, prevenir préstamos duplicados y mantener la integridad de la información.

## 2. Tecnologías utilizadas

Para el desarrollo del proyecto se utilizarán las siguientes tecnologías:

- **Sistema operativo:** Debian 13 (Linux).
- **Servidor web:** Apache.
- **Lenguaje de programación:** PHP 8.4.
- **Base de datos:** MariaDB 11.8.6.
- **Interfaz web:** HTML y CSS.
- **JavaScript:** para funciones interactivas cuando sea necesario.
- **Control de versiones:** Git y GitHub.

## 3. Modelo de base de datos

La base de datos está diseñada con cuatro tablas principales, relacionadas mediante claves primarias y foráneas.

### 3.1. Equipo

Almacena la información de los equipos tecnológicos registrados en el inventario de la institución.

Sus campos son:

- `id_equipo`: identificador único del equipo.
- `id_inventario`: código de inventario institucional.
- `descripcion`: descripción del equipo.
- `categoria`: categoría a la que pertenece.
- `marca`: fabricante del equipo.
- `modelo`: modelo del dispositivo.
- `condicion`: condición física actual.
- `estado`: disponibilidad del equipo.

Los estados contemplados son `disponible`, `prestado`, `mantenimiento` y `baja`.

### 3.2. Solicitante

Almacena la información de las personas que solicitan equipos tecnológicos.

Sus campos son:

- `id_solicitante`: número institucional o de empleado.
- `nombre`: nombre completo del solicitante.
- `departamento`: departamento o área institucional.

Un solicitante puede realizar múltiples préstamos a lo largo del tiempo.

### 3.3. Usuario

Registra la información del personal autorizado para utilizar la aplicación.

Sus campos son:

- `id_usuario`: identificador único.
- `nombre`: nombre completo.
- `usuario_login`: nombre de usuario para iniciar sesión.
- `password_hash`: hash de la contraseña.
- `rol`: nivel de acceso dentro de la aplicación.
- `activo`: indica si la cuenta está habilitada.

Los roles contemplados para la aplicación son `administrador` y `consulta`.

### 3.4. Historial_Prestamo_Devolucion

Almacena los registros de los préstamos de equipos y sus correspondientes devoluciones.

Sus campos son:

- `id_historial`: identificador único del movimiento.
- `id_equipo`: equipo prestado.
- `id_solicitante`: persona que solicita el equipo.
- `id_usuario`: usuario encargado de registrar el préstamo.
- `id_usuario_recepcion`: usuario encargado de recibir la devolución.
- `fecha_prestamo`: fecha y hora del préstamo.
- `fecha_prev_dev`: fecha prevista de devolución.
- `fecha_devolucion`: fecha real de devolución.
- `condicion_prestamo`: condición física del equipo al prestarlo.
- `condicion_devolucion`: condición física del equipo al devolverlo.

Cada registro representa un préstamo y su eventual devolución. Los campos relacionados con la devolución permiten valores `NULL` mientras el préstamo permanezca activo.

## 4. Relaciones entre tablas

La base de datos establece las siguientes relaciones:

- **Equipo → Historial_Prestamo_Devolucion:** relación uno a muchos (1:N).
- **Solicitante → Historial_Prestamo_Devolucion:** relación uno a muchos (1:N).
- **Usuario → Historial_Prestamo_Devolucion:** relación uno a muchos (1:N), mediante el usuario que registra el préstamo.
- **Usuario → Historial_Prestamo_Devolucion:** relación uno a muchos (1:N), mediante el usuario que recibe la devolución.

Las relaciones se implementan mediante claves foráneas para mantener la integridad referencial.

## 5. Restricciones de la base de datos

Para garantizar la integridad de los registros se utilizan las siguientes restricciones:

- `PRIMARY KEY`: identifica de manera única cada registro.
- `FOREIGN KEY`: establece relaciones entre las tablas.
- `NOT NULL`: define los campos obligatorios.
- `NULL`: permite valores no registrados en campos opcionales.
- `UNIQUE`: evita duplicar números de inventario y nombres de usuario.
- `CHECK`: controla los estados, condiciones físicas, roles y fechas permitidos.
- `DEFAULT`: establece valores predeterminados.
- `AUTO_INCREMENT`: genera identificadores numéricos automáticamente.

También se incluyen restricciones para validar las fechas de los préstamos y evitar que una devolución se registre con información incompleta.

## 6. Archivo SQL

El archivo `db.sql` contiene las instrucciones DDL necesarias para crear la base de datos, las cuatro tablas, sus claves primarias, claves foráneas, índices y restricciones.

El script está diseñado para ejecutarse en MariaDB 11.8.6 utilizando el motor de almacenamiento `InnoDB`.

## 7. Alcance de la primera entrega

Esta primera etapa comprende el diseño y la estructura inicial de la base de datos relacional.

Incluye:

- Definición de las cuatro tablas.
- Identificación de claves primarias y foráneas.
- Establecimiento de relaciones entre tablas.
- Definición de tipos de datos.
- Incorporación de restricciones de integridad.
- Elaboración del script SQL.
- Documentación del modelo de datos.

Las funciones de registro de préstamos, devoluciones, consultas, transacciones y control de permisos se desarrollarán en las siguientes etapas del proyecto.

## 8. Estado del proyecto

**Primera entrega: diseño y estructura DDL de la base de datos.**

La estructura inicial está definida para servir como base del desarrollo de la aplicación web de control de préstamos de equipo tecnológico.