# TechnoCR: instalación

Sistema de facturación e inventario para una tienda de equipo de cómputo. La lógica de negocio vive en Oracle
(PL/SQL) y una aplicación web en Java la consume.

## Contenido

| Archivo o carpeta | Contenido |
|---|---|
| `sql/` | Scripts 01 a 04 de la base de datos |
| `app/` | Aplicación web (código fuente; el `.jar` se compila en el primer inicio, necesita internet) |

## Cómo probarla (2 pasos)

### Paso 1: preparar la base de datos (una sola vez)

Con SQL Developer conectado a una base Oracle (Autonomous Database), ejecute los scripts de `sql/` **en orden**, cada
uno con la cuenta que dice su primera línea:

| Script | Cuenta con la que se ejecuta |
|---|---|
| `01-admin-seguridad.sql` | `ADMIN` (borra y vuelve a crear las cuentas del proyecto) |
| `02-own-modelo-y-datos.sql` | `TECHNO_OWN` |
| `03-dev-logica.sql` | `TECHNO_DEV` |
| `04-app-carga-y-pruebas.sql` | `TECHNO_APP` |

Las claves de esas cuentas están en la tabla de abajo.

### Paso 2: iniciar la aplicación

Necesita **Java 25** instalado (https://adoptium.net) y el **wallet** de su base Oracle (el `.zip` que se descarga de
la consola de Oracle Cloud; no hace falta descomprimirlo).

1. **Copie el `.zip` del wallet dentro de la carpeta `app`** (el nombre debe llevar la palabra "wallet").
2. Haga **doble clic en `app\iniciar.cmd`**.
3. El navegador se abre solo en http://127.0.0.1:8080. Ingrese con un usuario de prueba.

No pregunta nada: usa ese wallet, la conexión terminada en `_tp` y la clave de demostración de `TECHNO_APP`. Para
cerrar la aplicación, cierre la ventana negra.

Si necesita cambiar algo (otra ruta de wallet, otra conexión o clave, otro puerto), se escribe en el archivo
`app\.env`.

Si al ingresar dice "no hay conexión con la base de datos", revise que los scripts del paso 1 estén ejecutados y que
la clave de `TECHNO_APP` en `.env` (o la de demostración) sea la correcta.

## Usuarios de prueba

Son credenciales de demostración: el proyecto no se publica en producción.

| Usuario de la aplicación | Rol | Clave |
|---|---|---|
| `admin` | Administrador | `Demo#TechnoCR2026` |
| `vendedor1` | Vendedor | `Demo#TechnoCR2026` |
| `bodeguero1` | Bodeguero | `Demo#TechnoCR2026` |

| Cuenta de base de datos | Uso | Clave |
|---|---|---|
| `TECHNO_OWN` | Dueño de las tablas (script 02) | `Techno#2026A` |
| `TECHNO_DEV` | Lógica PL/SQL (script 03) | `Techno#2026B` |
| `TECHNO_APP` | Aplicación (script 04 y `iniciar.cmd`) | `Techno#2026C` |
