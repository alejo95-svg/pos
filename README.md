# Tolitamal — sistema de punto de venta

Aplicación web en PHP y MySQL para el restaurante **Tolitamal**. Permite iniciar sesión por rol, administrar usuarios y productos, y abrir una cuenta de mesa para agregar pedidos (hoy, principalmente tamales).

> Este proyecto no usa Composer. El repositorio **no incluye** un archivo `.sql` ni Docker; la base de datos hay que crearla a partir del esquema que espera el código (se describe más abajo).

## Características

Lo que el código implementa hoy:

- Pantalla de entrada para elegir rol: **Administrador**, **Cajero** o **Mesero**.
- Inicio de sesión con correo y contraseña (`password_verify`). Solo entran usuarios con estado activo.
- El **administrador debe iniciar sesión primero** en el dispositivo; si no, cajero y mesero ven el aviso «El administrador debe habilitar el dispositivo».
- **Administrador**
  - Inicio con listado de usuarios conectados (tabla `online`) y reloj en pantalla.
  - Menú: perfil, usuarios y productos.
  - Usuarios: agregar, buscar, actualizar y desactivar (el «borrar» pone `active = 0`; si se vuelve a crear el mismo correo, se puede reactivar). Datos: nombres, apellidos, género, tipo y número de documento, correo, celular, dirección, rol y foto.
  - Productos: agregar, buscar, actualizar y eliminar. Datos: nombre, tamaño, tipo, precio, empresa y código de barras.
  - Perfil: actualizar correo, celular, dirección y foto.
- **Mesero**
  - Ve las mesas registradas en la base de datos y abre la cuenta de una mesa.
  - Puede agregar **tamales** (con cantidades) a la mesa; se guardan en `contenidoMesa`.
  - Hay botones de categorías **Bebidas** (Jugos, Gaseosas, Bebidas calientes, Bebidas frías), **Paquetes** y **Otros**. La navegación a bebidas/jugos está empezada; **no hay** guardado de bebidas ni manejadores para paquetes, otros o gaseosas.
- **Cajero**: la pantalla de inicio está casi vacía y el menú todavía tiene enlaces de prueba («prueba»). Esta parte no está terminada.
- Cierre de sesión (intenta quitar al usuario de la tabla `online`).

Lo que **no** está hecho (aunque hay pantallas o comentarios):

- No hay cobro, total de la cuenta, facturación ni cierre de mesa en pantalla.
- «Olvidé mi contraseña» y «Email has been sent» son páginas HTML estáticas: no envían correo ni cambian la contraseña.
- PHPMailer aparece solo en un script de prueba en la raíz, no en el flujo de la aplicación.

## Stack

- PHP 8 (o 7.4+) con la extensión **mysqli**
- MySQL
- HTML, CSS y JavaScript (jQuery y Font Awesome se cargan desde CDN)
- Apache con `mod_rewrite` (archivo `.htaccess`)

La aplicación asume que se sirve en la ruta `/pos/` (por ejemplo `http://localhost/pos/`). Varias vistas comprueban `$_SERVER['REQUEST_URI']` con esa ruta.

## Estructura del proyecto

```text
pos/
├── index.php                 # Elección de rol
├── .htaccess
├── Controller/
│   ├── connection.php        # Conexión a MySQL (editar aquí)
│   ├── variables.php         # Recibe los formularios y llama al modelo
│   ├── validation_rol.php    # Clases: login, alta/edición/borrado, mesa
│   ├── funciones.php         # Helpers de sesión, mensajes y cuenta de mesa
│   ├── menu.php              # Menú según rol
│   ├── includes.php
│   └── close_session.php
├── Model/
│   ├── consulta.php          # Consultas principales
│   └── consulta_2.php … consulta_7.php  # Búsquedas de usuarios y productos
├── View/                     # Pantallas (login, homes, CRUD, cuenta de mesa, perfil)
├── Css/
├── Js/
└── img/
```

## Instalación local

### Requisitos

- PHP 8 con extensión `mysqli`
- MySQL
- Apache con `mod_rewrite` (XAMPP, Laragon o similar). El servidor embebido `php -S` no aplica el `.htaccess` y las rutas `/pos/` pueden fallar.

### 1. Copiar el proyecto

Coloca la carpeta del repo dentro del directorio web con el nombre **`pos`**, de modo que la URL sea:

`http://localhost/pos/index.php`

### 2. Crear la base de datos

En MySQL:

```sql
CREATE DATABASE tolitamal CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

El repositorio **no trae un script SQL**. Hay que crear las tablas que usa el código. Esquema inferido de las consultas:

- `rol` (`Id_rol`, `name`) — al menos `Administrador`, `Cajero`, `Mesero`. El selector de roles omite un valor `root` si existe.
- `genre` (`Id_genre`, `name`)
- `documenttype` (`Id_documentType` / `Id_documenttype`, `name`)
- `users` (`Id_user`, `name_1`, `name_2`, `lastName_1`, `lastName_2`, `Id_genre`, `Id_documentType`, `document`, `email`, `pwd`, `phoneNumber`, `address`, `image`, `Id_rol`, `active`)
- `size` (`Id_size`, `name`) — aparece el valor `Estandar`
- `type` (`Id_type`, `name`) — para tamales el código busca el tipo `tamal`
- `companyname` (`Id_companyName`, y el nombre de la empresa)
- `product` (`Id_product`, `name`, `Id_size`, `Id_type`, `price`, `Id_companyName`, `barCode`)
- `mesa` (`Id_mesa`, `numero`, `name`)
- `contenidoMesa` (`Id_product`, `cantidad`, `Id_mesa`, `fecha`, `status`)
- `online` (`Id_user`, `nombre`, `apellido`, `email`, `rol`, `hora_conexion`)

`users.pwd` guarda un hash de `password_hash`. `users.active` es `1` (activo) o `0` (inactivo). `users.image` almacena la foto en la base de datos.

Carga datos de catálogo (roles, géneros, tipos de documento, tamaños, tipos de producto, empresas y mesas) antes de usar los formularios. Crea al menos un usuario administrador activo. La contraseña inicial de los usuarios dados de alta en la app está definida en la función `random_pwd()` de `Model/consulta.php` (hoy está fija en el código; conviene cambiarla y no dejarla escrita en el archivo).

### 3. Configurar la conexión

Edita `Controller/connection.php`:

- `$host` — por defecto `localhost`
- `$dbname` — por defecto `tolitamal`
- `$user` — por defecto `root`
- `$password` — por defecto vacío (entorno local)

Usa solo credenciales locales. No dejes contraseñas de un servidor real en ese archivo ni en comentarios.

### 4. PHPMailer (no hace falta para correr la app)

La recuperación de contraseña **no está conectada** a ningún envío de correo. El archivo `testphpmailer.php` de la raíz es un script de prueba aislado: exige `vendor/autoload.php`, pero **este repo no incluye Composer ni la carpeta `vendor/`**. Además contiene credenciales de correo en texto plano: no lo uses tal cual, elimínalo del repositorio y cambia esas claves.

### 5. Abrir la aplicación

En el navegador: `http://localhost/pos/`

1. Elige **Administrador** e inicia sesión con un usuario de ese rol.
2. Después podrás entrar como cajero o mesero en el mismo dispositivo.

## Capturas

<!-- Agregar capturas cuando las tengas: pantalla de roles, login, panel de administrador, CRUD de usuarios/productos y cuenta de mesa. -->

- [ ] Pantalla de elección de rol
- [ ] Inicio de sesión
- [ ] Inicio del administrador (usuarios conectados)
- [ ] Gestión de usuarios y de productos
- [ ] Mesas y cuenta de mesa (agregar tamales)
