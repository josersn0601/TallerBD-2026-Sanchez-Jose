# TallerBD-2026-Sanchez-Jose

## Proyecto Integrador — Taller de Bases de Datos

**Proyecto:** Sistema de Control de Préstamos de Equipo Tecnológico  
**Etapa:** Primera entrega — Diseño de la base de datos (DDL)  
**Base de datos de la máquina virtual oficial:** `db_inventario`

## 1. Descripción

Este proyecto tiene como finalidad desarrollar una aplicación web para administrar el inventario, los préstamos y las devoluciones de equipos tecnológicos de una institución. El sistema busca identificar cada equipo por su código de inventario, relacionar los préstamos con sus solicitantes y conservar el historial de movimientos.

En esta primera etapa se presenta el diseño relacional y el script SQL para crear las tablas, claves e integridad básica de la base de datos.

## 2. Tecnologías previstas

- **Sistema operativo del servidor:** Debian 13 (Linux).
- **Servidor web:** Apache.
- **Lenguaje del aplicativo:** PHP 8.4.
- **Gestor de bases de datos:** MariaDB 11.8.6.
- **Interfaz:** HTML, CSS y JavaScript cuando sea necesario.
- **Control de versiones:** Git y GitHub.

En esta entrega se incluye el script DDL; el aplicativo web se desarrollará en etapas posteriores.

## 3. Estructura de la base de datos

El archivo [`db.sql`](db.sql) define cuatro tablas:

### Equipo

Registra los equipos tecnológicos y sus características:

- `id_equipo`: clave primaria autonumérica.
- `id_inventario`: identificación institucional única.
- `descripcion`, `categoria`, `marca`, `modelo`: información descriptiva del equipo.
- `condicion`: `bueno`, `regular` o `danado`.
- `estado`: `disponible`, `prestado`, `mantenimiento` o `baja`.

### Solicitante

Registra a las personas que solicitan equipos:

- `id_solicitante`: clave primaria; número institucional o de empleado.
- `nombre`: nombre completo.
- `departamento`: área a la que pertenece.

### Usuario

Registra al personal que utilizará la aplicación:

- `id_usuario`: clave primaria autonumérica.
- `nombre`: nombre completo.
- `usuario_login`: nombre de acceso único.
- `password_hash`: espacio para almacenar un hash de contraseña, no la contraseña en texto plano.
- `rol`: `administrador` o `consulta` (rol previsto para la aplicación).
- `activo`: indicador de cuenta activa o desactivada.

Los roles de esta tabla no sustituyen los roles y privilegios de MariaDB que solicita el proyecto completo.

### Historial_Prestamo_Devolucion

Conserva cada préstamo y su eventual devolución:

- `id_historial`: clave primaria autonumérica.
- `id_equipo`: equipo prestado.
- `id_solicitante`: persona que recibe el equipo.
- `id_usuario`: usuario que registra el préstamo.
- `id_usuario_recepcion`: usuario que registra la recepción, opcional mientras no haya devolución.
- `fecha_prestamo`: fecha y hora de entrega.
- `fecha_prev_dev`: fecha prevista de devolución.
- `fecha_devolucion`: fecha real de devolución, inicialmente opcional.
- `condicion_prestamo`: condición del equipo al entregarlo.
- `condicion_devolucion`: condición al recibirlo, inicialmente opcional.

Cada fila representa un préstamo individual. Al completar la devolución se pueden actualizar los datos correspondientes sin eliminar el registro histórico.

## 4. Relaciones e integridad

Las relaciones son de **uno a muchos (1:N)** desde `Equipo`, `Solicitante` y `Usuario` hacia `Historial_Prestamo_Devolucion`. La tabla de historial contiene cuatro claves foráneas: una hacia `Equipo`, una hacia `Solicitante` y dos hacia `Usuario` (entrega y recepción).

El diseño utiliza:

- `PRIMARY KEY` para identificar cada registro.
- `FOREIGN KEY` para mantener referencias válidas entre tablas.
- `NOT NULL` en los datos obligatorios y `NULL` en los datos de devolución aún no registrados.
- `UNIQUE KEY` para evitar códigos de inventario y nombres de acceso repetidos.
- `CHECK` para limitar condiciones, estados y roles, validar el orden de las fechas y exigir que la información de una devolución se complete conjuntamente.
- `DEFAULT` y `AUTO_INCREMENT` para valores predeterminados e identificadores.
- Índices sobre las columnas relacionadas del historial para facilitar búsquedas y relaciones.
- `ENGINE=InnoDB` para soportar claves foráneas y transacciones.

Estas restricciones no impiden por sí solas que dos usuarios presten simultáneamente el mismo equipo. Esa regla se implementará con transacciones, control de estado y bloqueo de registros.

## 5. Ejecución del script

En la máquina virtual oficial, la base `db_inventario` ya está creada y el usuario de MariaDB proporcionado para las prácticas tiene permisos asignados sobre ella. Por ello, el script **utiliza** esa base y no intenta crear otra.

1. Copiar `db.sql` a una ruta accesible de la máquina virtual, por ejemplo `/home/usradmin/db.sql`.
2. Abrir MariaDB con el usuario autorizado (sin escribir la contraseña directamente en el comando):

   ```bash
   mariadb -u usrdb-01 -p
   ```

3. Desde el cliente MariaDB, ejecutar:

   ```sql
   SOURCE /home/usradmin/db.sql;
   ```

4. Comprobar las tablas:

   ```sql
   USE db_inventario;
   SHOW TABLES;
   ```

   Deben aparecer `Equipo`, `Solicitante`, `Usuario` y `Historial_Prestamo_Devolucion`.

5. Para revisar las relaciones y restricciones:

   ```sql
   SHOW CREATE TABLE Historial_Prestamo_Devolucion\G
   ```

**Importante:** ejecutar el script sobre una base donde ya existan estas tablas producirá errores de “tabla existente”. Está preparado para su ejecución inicial en `db_inventario` sin esas cuatro tablas. Antes de limpiar o reemplazar tablas, se debe revisar si contienen información que deba conservarse.

## 6. Alcance de la primera entrega

La entrega contiene el diseño y creación de las cuatro tablas, sus relaciones, índices y restricciones de integridad. Se verificó la creación de las cuatro tablas en MariaDB 11.8.6 dentro de la máquina virtual de práctica.

Para las siguientes etapas quedan pendientes la aplicación web, operaciones de préstamos y devoluciones con transacciones, consultas de seguimiento, control de acceso, los dos roles propios de MariaDB, procedimiento almacenado, función, trigger y documentación de uso e instalación final.

## 7. Archivos del repositorio

- **`db.sql`**: script de creación de la estructura de la base de datos.
- **`README.md`**: descripción del proyecto y guía básica de ejecución del DDL.

## Configuración del entorno

Repositorio recuperado y configurado en Windows 11.