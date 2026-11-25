# TallerBD-2026-Sanchez-Jose

## Proyecto Integrador — Taller de Bases de Datos

**Proyecto:** Sistema de Control de Préstamos de Equipo Tecnológico
**Avance:** Integración de PHP con MariaDB (27 de noviembre de 2026)
**Base de datos en la máquina virtual oficial:** `db_inventario`

---

## 1. Descripción

Aplicación web para administrar el inventario, los préstamos y las devoluciones de los equipos tecnológicos de una institución.

Cada equipo se identifica por su código de inventario. Cada préstamo queda ligado al equipo, a la persona que lo solicita y al usuario que lo registra. Al devolver el equipo se completa el mismo registro, así que el historial nunca se pierde.

## 2. Tecnologías utilizadas

| Componente | Tecnología |
|---|---|
| Sistema operativo del servidor | Debian 13 (Linux) |
| Servidor web | Apache |
| Lenguaje | PHP 8.4, con la extensión `mysqli` |
| Gestor de bases de datos | MariaDB 11.8 |
| Interfaz | HTML y CSS, más una línea de JavaScript (`confirm()`) para confirmar acciones |
| Control de versiones | Git y GitHub |

No se utilizan frameworks ni bibliotecas externas.

## 3. Módulos implementados

| Página | Qué permite hacer |
|---|---|
| `index.php` | Página de inicio con enlaces a los módulos |
| `equipos.php` | Registrar, consultar y editar equipos, y **darlos de baja** (cambia el estado a `baja`; no se borran) |
| `solicitantes.php` | Registrar, consultar y editar solicitantes. El número institucional no se puede modificar |
| `usuarios.php` | Registrar usuarios (con contraseña cifrada), editarlos, cambiar su contraseña y activarlos o desactivarlos |
| `prestamos.php` | Registrar préstamos de equipos disponibles y consultar todos los préstamos con su estado |
| `devoluciones.php` | Registrar la devolución de préstamos pendientes o vencidos, y consultar las devoluciones |
| `historial.php` | Consultar los **préstamos vencidos** y el **historial** completo, filtrado por equipo o por solicitante |

Archivos de apoyo:

| Archivo | Función |
|---|---|
| `encabezado.php` | Menú de navegación compartido por todas las páginas |
| `conexion.php` | Abre la conexión con MariaDB (`mysqli`) usando los datos de `config.php` |
| `funciones.php` | Funciones comunes: `leer_texto()`, `convertir_fecha()` y `leer_ahora()` |
| `config.php` | Datos de conexión de la máquina virtual oficial (servidor, base, usuario y contraseña de MariaDB). **Se incluye en el repositorio** para la evaluación |
| `config.ejemplo.php` | Plantilla para instalar el sistema en otro servidor, **sin contraseñas reales** |
| `estilos.css` | Estilos sencillos, incluido el menú para celulares |
| `db.sql` | Script que crea las cuatro tablas |

## 4. Estructura de la base de datos

El archivo [`db.sql`](db.sql) crea cuatro tablas con `ENGINE=InnoDB` y `utf8mb4`.

### Equipo

- `id_equipo`: clave primaria autonumérica (identificador interno).
- `id_inventario`: código institucional, **único**.
- `descripcion`, `categoria`, `marca`, `modelo`.
- `condicion`: `bueno`, `regular` o `danado`.
- `estado`: `disponible`, `prestado`, `mantenimiento` o `baja`. Su valor inicial es `disponible`.

### Solicitante

- `id_solicitante`: clave primaria (número institucional o de empleado).
- `nombre` y `departamento`.

### Usuario

- `id_usuario`: clave primaria autonumérica.
- `nombre` y `usuario_login` (este último es **único**).
- `password_hash`: el *hash* de la contraseña (nunca la contraseña).
- `rol`: `administrador` o `consulta`.
- `activo`: 1 = activo, 0 = desactivado.

### Historial_Prestamo_Devolucion

Cada fila es **un préstamo**. Al devolver el equipo, se completa esa misma fila.

- `id_historial`: clave primaria autonumérica (es el **folio**).
- `id_equipo`, `id_solicitante`, `id_usuario`: equipo, solicitante y usuario que entregó.
- `fecha_prestamo`, `fecha_prev_dev`, `condicion_prestamo`: datos del préstamo.
- `fecha_devolucion`, `condicion_devolucion`, `id_usuario_recepcion`: datos de la devolución. Valen `NULL` mientras el equipo no se devuelve.

### Relaciones e integridad

- Relaciones **1:N** desde `Equipo`, `Solicitante` y `Usuario` hacia el historial. Hay cuatro claves foráneas, dos de ellas hacia `Usuario` (quien entrega y quien recibe).
- `CHECK` para condiciones, estados, roles y orden de las fechas. También exige que los tres datos de la devolución se registren juntos.
- `UNIQUE` para códigos de inventario y nombres de usuario.
- Como las claves foráneas no tienen `ON DELETE`, MariaDB **impide borrar** registros que ya tienen historial. Por eso el sistema nunca borra: da de baja o desactiva.

## 5. Funcionamiento general

### Patrón de cada página

1. `require 'conexion.php'` abre la conexión.
2. Si llegó un formulario (POST), PHP lee los datos, los **valida** y ejecuta una **consulta preparada** (`prepare` + `bind_param`).
3. Después de guardar, la página **redirige** a sí misma con un código de mensaje (patrón POST → Redirect → GET). Así, si se presiona F5, el registro no se duplica.
4. Se consultan los datos (`SELECT`) y se dibujan con un ciclo `while`. Todo texto que viene de la base se muestra con `htmlspecialchars()`.

### Reglas importantes

- **Préstamos sin duplicados:** el préstamo se registra dentro de una **transacción**. Primero se bloquea el equipo con `SELECT ... FOR UPDATE` y se comprueba que esté `disponible` y que no tenga un préstamo activo. Después se guarda el préstamo y el equipo pasa a `prestado`. Si dos personas prestan el mismo equipo al mismo tiempo, la segunda espera y luego recibe un error.
- **Devoluciones:** también dentro de una transacción. Se completa la fila del préstamo (fecha, condición y usuario que recibe) y el equipo vuelve a `disponible`, o pasa a **`mantenimiento`** si se devolvió `danado`. Un préstamo no se puede devolver dos veces.
- **Estados de un préstamo:** se calculan en MariaDB con `CASE`.
  - **Devuelto:** tiene `fecha_devolucion`.
  - **Vencido:** no se ha devuelto y su `fecha_prev_dev` ya pasó.
  - **Pendiente:** en los demás casos.
- **Un solo reloj:** en el servidor, PHP está en UTC y MariaDB en hora de México. Por eso todas las fechas y horas "actuales" se toman de `NOW()` de MariaDB.
- **Contraseñas:** se guardan con `password_hash()`. Ninguna consulta de la interfaz lee el hash.
- **Último administrador:** no se puede desactivar ni quitar el rol al último administrador activo.
- **Validación en el servidor:** todo lo que llega del navegador se valida en PHP (campos obligatorios, longitudes según `db.sql`, listas de valores permitidos y fechas). Las restricciones del HTML (`required`, `readonly`, `max`) son solo una ayuda para el usuario.

## 6. Instalación y ejecución

### 6.1 Crear las tablas

En la máquina virtual oficial, la base `db_inventario` ya existe, y el usuario de MariaDB tiene permisos sobre ella. `db.sql` **no crea ni selecciona** ninguna base: se ejecuta sobre la base que se indique.

```bash
mariadb -u usrdb-01 -p db_inventario < db.sql
```

La contraseña se escribe cuando aparece `Enter password:`, nunca dentro del comando.

Para comprobar el resultado:

```bash
mariadb -u usrdb-01 -p db_inventario -e "SHOW TABLES;"
```

Deben aparecer `Equipo`, `Historial_Prestamo_Devolucion`, `Solicitante` y `Usuario`.

> Si las tablas ya existen, el script se detiene con el error "Table already exists" y no borra nada. No lo vuelvas a ejecutar sobre una base que ya tiene datos.

### 6.2 Configurar la conexión

- **En la máquina virtual oficial:** no hay que hacer nada. `config.php` ya contiene la conexión (`localhost`, `db_inventario`, `usrdb-01` y su contraseña).
- **En otro servidor:** editar las 4 variables de `config.php` con los datos de ese servidor. También se puede partir de `config.ejemplo.php`, copiándolo con el nombre `config.php`.

### 6.3 Publicar los archivos

1. Con FileZilla, subir los archivos `.php` y `estilos.css` a la carpeta del proyecto en el servidor (`/control-equipos`).
2. Revisar la sintaxis en Debian, dentro de esa carpeta:

   ```bash
   for f in *.php; do php -l "$f"; done
   ```

3. Abrir en el navegador `http://<IP-del-servidor>/control-equipos/`.

### 6.4 Orden recomendado para el primer uso

1. Registrar al menos un **usuario administrador** (`usuarios.php`).
2. Registrar **equipos** y **solicitantes**.
3. Registrar un **préstamo**.
4. Registrar su **devolución**.
5. Consultar el **historial**.

## 7. Limitaciones conocidas y pendientes

- Todavía **no hay inicio de sesión**: cualquier persona que abra la página puede usarla. Los roles (`administrador` / `consulta`) ya se guardan, para usarlos cuando se agregue el login con `password_verify()`.
- Cuando un formulario tiene un error, los datos escritos se pierden al redirigir, y hay que volver a escribirlos.
- Pendientes para etapas posteriores del proyecto: control de acceso, los dos roles propios de MariaDB, un procedimiento almacenado, una función y un trigger.
