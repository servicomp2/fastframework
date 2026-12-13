# FastFramework

Miniframework MVC en PHP, sin Composer ni dependencias. Ofrece enrutamiento por URL, controladores, modelos, vistas, acceso a MySQL/MariaDB con PDO y un cliente SMTP propio. Está pensado para proyectos pequeños y medianos en los que se quiere entender y controlar todo el código.

## Contenido

- [Requisitos](#requisitos)
- [Instalación](#instalación)
- [Configuración](#configuración)
- [Estructura](#estructura)
- [Cómo funciona una petición](#cómo-funciona-una-petición)
- [Enrutamiento](#enrutamiento)
- [Ejemplo completo](#ejemplo-completo)
- [Controladores](#controladores)
- [Vistas](#vistas)
- [Modelos y base de datos](#modelos-y-base-de-datos)
- [Envío de correo](#envío-de-correo)
- [Limitaciones conocidas](#limitaciones-conocidas)
- [Licencia](#licencia)

## Requisitos

- PHP 7.2 o superior (probado el enrutamiento, las vistas y las respuestas JSON con PHP 8.4).
- Extensiones `pdo_mysql` (base de datos) y `openssl` (correo).
- MySQL o MariaDB, si se usan modelos.
- Apache con `mod_rewrite` y `AllowOverride All`.

## Instalación

```bash
git clone https://github.com/servicomp2/fastframework.git
cd fastframework
```

Copia el proyecto en la raíz de tu sitio. El `.htaccess` principal envía todas las peticiones a `public/`.

`public/.htaccess` declara `RewriteBase /public`. Si instalas el proyecto en una subcarpeta, ajústalo, por ejemplo:

```apache
RewriteBase /mi-proyecto/public
```

Lo más seguro es apuntar el `DocumentRoot` del servidor a `public/` y usar `RewriteBase /`. Así `app/` queda fuera del alcance del navegador.

Para probar sin Apache:

```bash
cd public
php -S 127.0.0.1:8000
```

El servidor integrado no lee `.htaccess`, así que la ruta se pasa por parámetro: `http://127.0.0.1:8000/index.php?url=saludo/hola/Ana`.

## Configuración

Edita `app/config/config.php`:

| Constante | Uso |
|---|---|
| `RUTA_APP` | Ruta de la carpeta `app/`. Se calcula sola. |
| `BASE_URL` | Dirección pública de la aplicación. |
| `NOMBRE_APP` | Nombre de la aplicación. |
| `DB_HOST` | Servidor de la base de datos. |
| `DB_USER` | Usuario. |
| `DB_PASS` | Contraseña. |
| `DB_DATA` | Nombre de la base de datos. |
| `DB_PORT` | Puerto (ver [limitaciones](#limitaciones-conocidas)). |

La zona horaria se define en `app/iniciador.php` (por defecto, `America/Caracas`). La dirección base para JavaScript está en `public/js/main.js`.

No subas contraseñas reales al repositorio.

## Estructura

```text
.
├── .htaccess               Redirige todo a public/
├── app/
│   ├── iniciador.php       Cabeceras, sesión, zona horaria, configuración y autocarga
│   ├── config/config.php   Constantes de la aplicación
│   ├── librerias/
│   │   ├── Core.php        Enrutador
│   │   ├── Controlador.php Clase base de los controladores
│   │   ├── Base.php        Acceso a datos con PDO
│   │   └── Email.php       Cliente SMTP
│   ├── controladores/      Login.php, E404.php
│   ├── modelos/            LoginModel.php
│   └── vistas/             layout/ y login/
└── public/
    ├── index.php           Punto de entrada
    ├── .htaccess           Reescritura de URL
    ├── css/estilos.css
    └── js/main.js
```

`Login` y las vistas incluidas son plantillas vacías para empezar.

## Cómo funciona una petición

1. Apache reescribe la URL a `public/index.php?url=...`.
2. `index.php` carga `app/iniciador.php`.
3. El iniciador envía las cabeceras CORS, abre la sesión, carga la configuración y registra la autocarga de `app/librerias/`.
4. `Core` divide la URL, carga el controlador y llama al método con sus parámetros.

## Enrutamiento

El formato es:

```text
/controlador/metodo/parametro1/parametro2
```

| URL | Se ejecuta |
|---|---|
| `/` | `Login->index()` |
| `/saludo` | `Saludo->index()` |
| `/saludo/hola/Ana` | `Saludo->hola('Ana')` |
| `/noexiste` | `E404->index()` |

- El nombre del controlador se escribe con la primera letra en mayúscula, igual que su archivo: `saludo` corresponde a `controladores/Saludo.php`.
- Sin controlador se usa `Login`; sin método, `index`.
- Todo método público de un controlador es accesible desde la URL, incluidos los heredados de `Controlador`.

## Ejemplo completo

`app/controladores/Saludo.php`:

```php
<?php
class Saludo extends Controlador
{
    public function index()
    {
        $this->vista('saludo/index', ['nombre' => 'mundo']);
    }

    public function hola(string $nombre = 'mundo')
    {
        $this->respuesta(['saludo' => "Hola, $nombre"]);
    }
}
```

`app/vistas/saludo/index.php`:

```php
<h1>Hola, <?= htmlspecialchars($nombre) ?></h1>
```

Resultado:

- `/saludo` muestra `<h1>Hola, mundo</h1>`.
- `/saludo/hola/Ana` devuelve `{"saludo":"Hola, Ana"}`.

## Controladores

Heredan de `Controlador`, que ofrece:

| Método | Descripción |
|---|---|
| `modelo(string $modelo): object` | Carga `modelos/<modelo>.php` y devuelve una instancia. Lanza una excepción si no existe. |
| `vista(string $vista, array $datos = [])` | Carga `vistas/<vista>.php`. Cada clave de `$datos` queda como variable. |
| `respuesta(array $respuesta)` | Imprime el arreglo en formato JSON. |
| `generarClave($min = 8, $max = 12)` | Devuelve una clave aleatoria con mayúsculas, minúsculas, números y símbolos. |

## Vistas

Son archivos PHP dentro de `app/vistas/`. Se indican sin la extensión: `'login/index'`.

- Escapa siempre los datos con `htmlspecialchars()`.
- Si una clave coincide con una variable ya existente, se crea con el prefijo `acg_`.
- Cada vista se carga una sola vez por petición (`require_once`).

## Modelos y base de datos

Un modelo usa la clase `Base`:

```php
<?php
class UsuarioModel
{
    private $db;

    public function __construct()
    {
        $this->db = new Base;
    }

    public function porId(int $id): array
    {
        $this->db->query('SELECT id, nombre FROM usuarios WHERE id = :id');
        $this->db->bind(':id', $id);
        return $this->db->fetchArray();
    }

    public function crear(string $nombre): bool
    {
        $this->db->query('INSERT INTO usuarios (nombre) VALUES (:nombre)');
        $this->db->bind(':nombre', $nombre);
        return $this->db->execute();
    }
}
```

Desde un controlador:

```php
$usuarios = $this->modelo('UsuarioModel');
$this->respuesta($usuarios->porId(1));
```

| Método | Descripción |
|---|---|
| `query($sql)` | Prepara la consulta. |
| `bind($parametro, $valor, $tipo = null)` | Asigna un valor; el tipo PDO se deduce si no se indica. |
| `execute()` | Ejecuta la consulta. |
| `fetchArray()` | Ejecuta y devuelve todas las filas como arreglos asociativos. |
| `rowsCount()` | Ejecuta y devuelve las filas afectadas. |

`fetchArray()` y `rowsCount()` ya ejecutan la consulta: no llames antes a `execute()`, porque una escritura se haría dos veces.

Usa siempre parámetros con `bind()`; nunca concatenes datos del usuario en el SQL.

## Envío de correo

`app/librerias/Email.php` habla SMTP directamente, con STARTTLS y autenticación `AUTH LOGIN` (habitualmente, puerto 587). Completa `$smtpServer`, `$port`, `$username` y `$password` en su constructor.

```php
$correo = new Email;

try {
    $correo->send('destino@ejemplo.com', 'Bienvenido', '<p>Tu cuenta está lista.</p>');
} catch (Exception $e) {
    error_log($e->getMessage());
}
```

El mensaje se envía como HTML en UTF-8. No pases al destinatario ni al asunto datos sin validar.

## Limitaciones conocidas

- Un método inexistente en un controlador válido produce un error fatal, en lugar de una página 404.
- `DB_PORT` no se aplica: falta el signo `=` en la cadena de conexión, así que se usa el puerto por defecto.
- Si falla la conexión a la base de datos, el mensaje de error se muestra en pantalla.
- CORS está abierto a cualquier origen (`Access-Control-Allow-Origin: *`).
- No incluye protección CSRF, autenticación ni validación de datos.
- `Email` solo admite STARTTLS, no codifica asuntos con acentos ni trata las líneas que empiezan por punto.

## Licencia

GNU General Public License v3.0. Consulta el archivo `LICENSE`.
