# lifty

Tienda en línea de productos para entrenar (suplementos, bebidas, ropa y accesorios), con
administración de catálogo, inventario, pedidos y usuarios.
## Stack

- PHP sobre Apache, arquitectura MVC
- MySQL con procedimientos almacenados
- HTML5, CSS3, JavaScript y jQuery (jQuery Validate)
- Bootstrap 5.3 y Tabler Icons
- PHPMailer para el correo

## Cómo correrlo en XAMPP con MySQL Server

1. Copiar la carpeta `lifty` dentro de `htdocs`.
2. Iniciar solo **Apache** desde el panel de XAMPP. La base de datos es el MySQL Server instalado
   en la máquina, que normalmente ya corre como servicio de Windows. No se usa phpMyAdmin.
3. Abrir `lifty_bd.sql` en MySQL Workbench y ejecutarlo completo. Crea la base `lifty_bd`,
   las tablas, los procedimientos y los datos de ejemplo.
4. Abrir <http://localhost/lifty>.

La conexión usa por defecto `127.0.0.1:3307`, usuario `root` y sin contraseña. Si su MySQL Server
usa otro puerto (lo usual es 3306) o tiene contraseña, defina `DB_PORT` y `DB_PASS` en el archivo
`.env` (ver Configuración).

## Cómo correrlo con Docker

```
docker compose up -d
```

Abrir <http://localhost:8090/lifty>. Levanta PHP con Apache y su propia MySQL, y carga
`lifty_bd.sql` en el primer arranque. Si el puerto 8090 está ocupado, use la variable `WEB_PORT`.

### Reiniciar desde cero

Desde la carpeta `lifty`, en este orden:

```
docker compose down -v
```

```
docker compose up -d --wait
```

El primero borra la base de datos completa (usuarios registrados, direcciones, pedidos y
cualquier cambio). El segundo la crea de nuevo y carga `lifty_bd.sql` automáticamente, así que
quedan solo los datos de ejemplo. El código y el archivo `.env` no se tocan.

Con XAMPP y MySQL Server se logra lo mismo volviendo a ejecutar `lifty_bd.sql` en Workbench.

## Usuarios de ejemplo

| Rol | Correo | Contraseña |
|---|---|---|
| Administrador | admin@lifty.com | Admin123* |
| Cliente | cliente@lifty.com | Cliente123* |

## Configuración (.env)

El archivo `.env` es opcional. Si no existe, se usa la conexión local por defecto (`127.0.0.1:3307`,
usuario `root`, sin contraseña) y los correos se simulan: solo quedan en el log de errores de PHP.

Para cambiar algún valor se copia `.env.example` como `.env` dentro de la carpeta `lifty`. Para
enviar correos reales se llenan `MAIL_USER`, `MAIL_PASS` (contraseña de aplicación de Gmail) y
`MAIL_FROM`. Se usan en el registro, la recuperación de contraseña y la confirmación de pago.

## Estructura

```
lifty/
├── index.php          Punto de entrada (lleva al catálogo)
├── lifty_bd.sql       Base de datos completa
├── .htaccess          Impide descargar .env, el .sql y la configuración
├── Controller/        Controladores (reciben formularios, validan, llaman al Model)
├── Model/             Acceso a datos: solo llamadas a procedimientos almacenados
└── View/
    ├── layoutExterno.php   Layout de las vistas de acceso
    ├── layoutInterno.php   Layout con menú lateral (según el rol)
    ├── layoutTienda.php    Encabezado, pie y tarjetas de la tienda
    ├── Inicio/ Personal/ Catalogo/ Inventario/ Pedidos/ Reportes/
    ├── Template/           Plantillas de correo
    └── assets/             css/ y js/ propios, img/ y libs/ (la plantilla)
```

## Convenciones

- Un módulo por carpeta en `View/`, con su `Controller/XController.php` y `Model/XModel.php`.
- Funciones en PascalCase; las del Model terminan en `Model`.
- Procedimientos con prefijo `sp`, tablas con prefijo `t`, llave primaria `Consecutivo`, borrado
  lógico con la tabla `testado`.
- Botones con prefijo `btn`, campos con prefijo `txt`.
- Todo acceso a la base pasa por `Procedimiento()` de `ConfigModel.php`, que escapa los
  parámetros. Las contraseñas se guardan con `password_hash`.
- Todo formulario privado lleva `<?php CampoCsrf(); ?>`.

## Funcionalidades

- Registro, inicio y cierre de sesión, recuperación (contraseña temporal por correo) y cambio
  de contraseña; correo de bienvenida y de pago confirmado.
- Roles Cliente y Administrador con control de acceso por vista.
- Cuenta del usuario y direcciones de entrega.
- Catálogo público con filtros, detalle con presentaciones (variantes) y carrito.
- Compra con IVA de 13 %, envío fijo de ₡2.500 y pago simulado (tarjeta o SINPE Móvil);
  el pedido solo se crea, ya pagado, si hay existencias; si no, se avisa que está agotado.
- Administrador: productos, presentaciones y stock, categorías, marcas, métodos de pago,
  pedidos con cambio de estado, usuarios y reportes básicos.

## Base de datos

13 tablas y 47 procedimientos almacenados.

## Créditos

La interfaz parte de la plantilla **InApp Inventory Dashboard** (ThemeWagon, CodesCandy,
licencia MIT), adaptada al tema del proyecto: <https://themewagon.com/themes/inapp/>
