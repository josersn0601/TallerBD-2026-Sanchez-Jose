# Control de Préstamos de Equipos

Proyecto integrador de Taller de Bases de Datos. Administra equipos tecnológicos, solicitantes, préstamos y devoluciones. Cada devolución completa el mismo folio del préstamo e identifica a quien entregó y a quien recibió el equipo.

## Tecnologías y archivos

El entorno de referencia es Debian 13 con Apache y PHP 8.4 operativos, acceso a MariaDB, `mysqli` con el controlador `mysqlnd` y sesiones PHP habilitadas para confirmar el borrado de equipos. La validación UTF-8 usa PCRE, incluido en PHP. Publica en el entorno asignado con esos componentes ya disponibles, sin instalar paquetes ni cambiar servicios. La interfaz usa HTML, CSS y confirmaciones de JavaScript.

| Archivos | Función |
|---|---|
| `index.php`, `encabezado.php`, `estilos.css` | Inicio, navegación y presentación |
| `equipos.php` | Alta, consulta, edición, baja y eliminación de equipos de baja sin historial |
| `solicitantes.php` | Alta, consulta y edición. El identificador institucional se conserva |
| `usuarios.php` | Alta, consulta, edición, cambio de contraseña, activación y desactivación. Guarda hashes y protege al último administrador activo |
| `prestamos.php`, `devoluciones.php` | Registro y consulta de préstamos y devoluciones |
| `historial.php` | Préstamos vencidos e historial filtrado por equipo y solicitante |
| `conexion.php`, `config.php`, `funciones.php` | Conexión, datos de conexión y utilidades |
| `base_datos.sql` | Script de instalación con esquema y datos de ejemplo |
| `manual_instalacion.pdf` | Manual de instalación de tres páginas |

## Instalación

1. Pide al administrador una base vacía y aislada, por ejemplo `control_equipos_prueba`. La cuenta de importación necesita permisos para crear tablas, rutinas y triggers, además de ejecutar los ejemplos DML. Importa desde una terminal Debian:

   ```bash
   read -r -p 'Usuario MariaDB para importar: ' usuario_db
   mariadb -u "$usuario_db" -p control_equipos_prueba < base_datos.sql
   mariadb -u "$usuario_db" -p control_equipos_prueba -e "SHOW TABLES; SHOW TRIGGERS;"
   ```

   Selecciona siempre la base aislada para este script. `db_inventario` es la base de prácticas existente. Una segunda importación conserva las filas de ejemplo y las definiciones existentes. El script sirve para reconstrucción y demostración en la base aislada.

2. Completa `password` en `config.php` con la contraseña asignada y verifica `servidor`, `nombre` y `usuario`. Para usar la base aislada del paso anterior, cambia `nombre` en tu copia de pruebas. La cuenta de MariaDB de la aplicación necesita `SELECT`, `INSERT` y `UPDATE` para operar, y `DELETE` sobre `Equipo` para el borrado físico.
3. Coloca los PHP de la aplicación y `estilos.css` en la carpeta pública asignada, por ejemplo `/var/www/html/control-equipos`. Publica `config.php` junto a `conexion.php`. Conserva `base_datos.sql` y el manual fuera de la raíz web. Comprueba la sintaxis y abre la aplicación.

   ```bash
   php -v
   php -m | grep -E '^(mysqli|mysqlnd|session)$'
   for f in *.php; do php -l "$f" || exit 1; done
   php -n -r 'require "funciones.php"; if (extension_loaded("mbstring") || longitud_utf8("áñ😀") !== 3 || !cabe_en_varchar(str_repeat("é", 80), 80) || cabe_en_varchar(str_repeat("é", 81), 80) || cabe_en_varchar("\xFF", 80)) exit(1); echo "UTF-8 OK\n";'
   ```

   Abre `http://IP-DEL-SERVIDOR/control-equipos/` para comprobar también el PHP que atiende las solicitudes web. En tu base de pruebas, guarda un equipo con una marca de 80 letras acentuadas y verifica que una de 81 se rechace. En Solicitantes y Usuarios, registra nombres con acentos. Para probar la contraseña, usa siete y después ocho caracteres acentuados con sus respectivas confirmaciones. El mínimo es de ocho caracteres y bcrypt admite hasta 72 bytes. Registra un administrador activo antes de prestar un equipo. El usuario ficticio del historial está inactivo.

## Datos y operaciones

`Equipo`, `Solicitante` y `Usuario` tienen una relación de uno a muchos con `Historial_Prestamo_Devolucion`. El historial referencia dos veces a `Usuario`. Las tablas InnoDB usan claves primarias, claves foráneas, `NOT NULL`, valores únicos de inventario y de login, y `CHECK` para estados, roles, condiciones y fechas.

Los módulos usan `SELECT` para listas, búsquedas y filtros, e `INSERT` y `UPDATE` para altas y cambios. El historial y los listados de préstamos y devoluciones usan `JOIN`. Los préstamos bloquean la fila del equipo y rechazan préstamos activos y fechas anteriores a su última devolución. Las devoluciones completan la fila del historial y dejan el equipo disponible o en mantenimiento si se devolvió dañado. Cada operación confirma ambos cambios juntos.

Para probar `DELETE` en la base aislada, registra un equipo temporal, elige **Dar de baja** y después **Eliminar**. La consulta preparada solo elimina equipos de baja sin filas en el historial. Las claves foráneas protegen las referencias y el servidor valida el token del formulario. Para retirar un equipo con préstamos previos, usa la baja lógica después de que se devuelva.

## Rutinas, trigger y transacciones

Abre el cliente con `mariadb -u "$usuario_db" -p control_equipos_prueba` y ejecuta:

```sql
CALL consultar_historial_equipo('DEMO-EQUIPO-01');
SELECT dias_retraso_prestamo('2026-01-11 09:00:00', NULL, '2026-01-12 09:00:00');
```

El procedimiento debe mostrar el préstamo ficticio devuelto con un día completo de retraso. La función devuelve un entero de días completos, con mínimo cero. Ambas rutinas son de consulta y las páginas PHP pueden seguir usando su SQL actual.

Para probar el trigger, ejecuta por separado estas sentencias en la misma sesión interactiva. El `UPDATE` debe emitir SQLSTATE `45000` y el préstamo debe seguir devuelto.

```sql
START TRANSACTION;
UPDATE Historial_Prestamo_Devolucion h
JOIN Equipo e ON e.id_equipo = h.id_equipo
SET h.fecha_devolucion = NULL, h.condicion_devolucion = NULL,
    h.id_usuario_recepcion = NULL
WHERE e.id_inventario = 'DEMO-EQUIPO-01' AND h.fecha_prestamo = '2026-01-10 09:00:00';
ROLLBACK;
CALL consultar_historial_equipo('DEMO-EQUIPO-01');
```

Al importar, el bloque de `COMMIT` debe mostrar una fila eliminada y cero filas restantes para su equipo temporal. El bloque de `ROLLBACK` debe mostrar una fila antes de deshacer el cambio y cero después. Las secuencias autonuméricas pueden avanzar aunque las filas temporales desaparezcan.

## Limitaciones conocidas

- El sitio carece de inicio de sesión y autorización por rol. Úsalo en el entorno de prácticas con acceso limitado.
- Los formularios que redirigen tras un error pueden requerir volver a introducir datos.
- Mantén `password` vacío en cualquier versión de `config.php` que guardes en Git. Versiones anteriores de Git aún pueden contener las credenciales que se habían guardado en `config.php`.
