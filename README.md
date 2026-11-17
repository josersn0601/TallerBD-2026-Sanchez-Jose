# TallerBD-2026-Sanchez-Jose

## Proyecto Integrador - Taller de Base de Datos

**Nombre del proyecto:** Sistema de Control de Préstamos de Equipo Tecnológico.

### Descripción del proyecto

El proyecto consiste en desarrollar una aplicación web para administrar los préstamos y devoluciones de equipos tecnológicos de una institución educativa.

El sistema permitirá registrar equipos, solicitantes y usuarios, así como llevar un historial de los préstamos y devoluciones realizados.

Su objetivo es mejorar el control del inventario, conocer la disponibilidad de los equipos y evitar préstamos duplicados.

### Tecnologías utilizadas

- MariaDB 11.8.6
- PHP 8.4
- Apache
- HTML, CSS y JavaScript
- Git y GitHub

### Modelo de base de datos

La base de datos se llama `control_prestamos` y está diseñada con cuatro tablas:

**1. Equipo**

Almacena la información de los equipos tecnológicos, como su identificador, número de inventario, descripción, categoría, marca, modelo y estado.

**2. Solicitante**

Almacena la información de las personas que solicitan equipos, incluyendo su identificador, nombre y departamento.

**3. Usuario**

Registra los usuarios encargados de utilizar el sistema, incluyendo su identificador, nombre y rol.

**4. Historial_Prestamo_Devolucion**

Almacena los registros de préstamos y devoluciones, incluyendo el equipo, solicitante, usuario responsable, fechas y condiciones del equipo.

### Relaciones entre tablas

- Equipo → Historial_Prestamo_Devolucion (1:N).
- Solicitante → Historial_Prestamo_Devolucion (1:N).
- Usuario → Historial_Prestamo_Devolucion (1:N).

Las relaciones se establecen mediante claves primarias y foráneas para mantener la integridad referencial.

### Archivo SQL

El archivo `db.sql` contiene las instrucciones DDL para crear la base de datos, sus cuatro tablas y las relaciones correspondientes en MariaDB.

### Estado del proyecto

Primera etapa: diseño y estructura inicial de la base de datos.