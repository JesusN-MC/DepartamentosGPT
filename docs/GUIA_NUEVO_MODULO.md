# Guía para convertir un módulo a datos reales

Esta guía describe el proceso exacto con el que se hicieron los módulos de auth, usuarios, departamentos, mantenimientos y contratos (alta y lista). Sigue los mismos pasos para los que faltan. Las reglas generales están en `README.md`.

## 0. Reglas que no se rompen

1. **El diseño no cambia.** Se conserva el HTML y las clases de cada página. Solo se reemplazan los datos de ejemplo por datos reales.
2. **Solo procedimientos almacenados.** No hay SQL en PHP, solo `CALL ...` con el patrón de `controllers/validar_login.php`.
3. **El rol se valida en la base de datos.** Todo procedimiento que tenga restricción empieza con `CALL validar_rol(p_id_usuario_sesion, <rol>);`. Roles: 1 cliente, 2 arrendador, 3 administrador. Un rol superior puede hacer lo del inferior.
4. **En PHP el rol solo redirige.** Las páginas usan `exigir_rol(<rol>, '<raiz>')`. Los controladores usan `exigir_rol(1, ...)` (basta con tener sesión) y dejan que el procedimiento decida.
5. **Vistas sin consultas.** Los datos los carga un archivo de `controllers/<modulo>/` que se incluye desde la vista.
6. **Buscadores y filtros con JS**, un archivo por tabla: `assets/js/tabla_<modulo>.js`.
7. **Código simple y legible.** Sin abreviaturas ni código avanzado. Nombres completos en español.
8. **No modificar `controllers/validar_login.php`** salvo para arreglar un error (ya se corrigieron dos líneas).

## 1. Preparación (antes de escribir código)

1. Lista las páginas del módulo y lee su HTML. Para formularios largos usa `grep -n "<h1\|name=\|<option\|<select\|type=\"file\|button type" pagina.php` en lugar de leer todo.
2. Compara cada dato que muestra la página con las tablas de `database/schema.sql`. Si la página muestra un dato que la base no tiene, se borra de la página. Si un dato se puede calcular (por ejemplo el estado de un departamento), se calcula en el procedimiento y no se captura.
3. Decide qué procedimientos hacen falta. Reutiliza los que ya existen. Borra los que nadie use.
4. Decide la carpeta: `controllers/<modulo>/`, `pages/<modulo>/`, `assets/js/tabla_<modulo>.js`, `database/<modulo>.sql`.

Algunas páginas no pueden moverse a una carpeta de módulo porque otros archivos las referencian con rutas fijas: `pages/login.php`, `pages/registro.php`, `pages/departamentos.php`, `pages/dashboard.php` y `pages/detalle_depa.php`. Se quedan en `pages/`.

## 2. Base de datos: `database/<modulo>.sql`

Plantilla. Cada archivo se puede ejecutar varias veces:

```sql
SET NAMES utf8mb4;
USE gestion_departamentos;

DELIMITER $$

DROP PROCEDURE IF EXISTS consultar_cosas$$
CREATE PROCEDURE consultar_cosas(
    IN p_id_usuario_sesion INT UNSIGNED
)
BEGIN
    CALL validar_rol(p_id_usuario_sesion, 2);

    SELECT id, nombre FROM cosas ORDER BY nombre;
END$$

DROP PROCEDURE IF EXISTS insertar_cosa$$
CREATE PROCEDURE insertar_cosa(
    IN p_id_usuario_sesion INT UNSIGNED,
    IN p_nombre VARCHAR(100)
)
BEGIN
    CALL validar_rol(p_id_usuario_sesion, 2);

    IF EXISTS (SELECT 1 FROM cosas WHERE nombre = p_nombre) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Ya existe una cosa con ese nombre.';
    END IF;

    INSERT INTO cosas (nombre) VALUES (p_nombre);

    SELECT LAST_INSERT_ID() AS nuevo_id;
END$$

DELIMITER ;
```

Convenciones:
- Primer parámetro `p_id_usuario_sesion` en todo procedimiento con restricción de rol. Las consultas públicas no lo llevan.
- Los errores de negocio se lanzan con `SIGNAL SQLSTATE '45000'` y un mensaje en español con acentos. El controlador muestra ese mensaje tal cual.
- Los procedimientos de inserción devuelven `nuevo_id`. Los de eliminación de algo con archivos devuelven la ruta para borrar el archivo.
- Nunca usar `SELECT *`. Listar las columnas.
- Al final del archivo no se escribe nada fuera de `DELIMITER ;`.

## 3. Controladores: `controllers/<modulo>/`

Archivos habituales:

| Archivo | Para qué sirve |
|---|---|
| `listar.php` | Se incluye desde la vista y deja una lista en una variable |
| `detalle.php` | Se incluye desde vistas de detalle y edición, deja un registro. Si no existe, guarda una alerta y redirige a `$pagina_si_no_existe` |
| `leer_formulario.php` | Se incluye desde guardar y actualizar. Lee y valida `$_POST`. Deja `$datos` y `$error` |
| `guardar.php`, `actualizar.php`, `eliminar.php` | Una acción cada uno. Siempre redirigen al terminar |

Controlador de acción (plantilla; `guardar.php` de `controllers/mantenimientos/` es el ejemplo completo):

```php
<?php
session_start();

require_once __DIR__ . '/../../clases/Conexion.php';
require_once __DIR__ . '/../../components/alertas.php';
require_once __DIR__ . '/../../components/rol.php';

// Solo se necesita una sesion abierta. El procedimiento valida el rol.
exigir_rol(1, '../../');

$pagina_formulario = '../../pages/<modulo>/nuevo_x.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $pagina_formulario);
    exit;
}

require_once __DIR__ . '/leer_formulario.php';

if ($error !== '') {
    guardar_alerta('error', $error);
    header('Location: ' . $pagina_formulario);
    exit;
}

$idUsuarioSesion = $_SESSION['id'];

try {
    //preparar la conexion
    $bd = new Conexion();
    $conn = $bd->conectar();

    $sql_insertarCosa = 'CALL insertar_cosa(:id_sesion, :nombre)';
    $stmt = $conn->prepare($sql_insertarCosa);
    $stmt->bindParam(':id_sesion', $idUsuarioSesion, PDO::PARAM_INT);
    $stmt->bindParam(':nombre', $datos['nombre'], PDO::PARAM_STR);
    $stmt->execute();

    $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
    $stmt->closeCursor();

    // Registrar la accion en el log
    $mensaje = 'Se registro la cosa ' . $resultado['nuevo_id'];
    $sql_InsertarLogCosa = 'CALL insertar_log(:mensaje, :fk_usuario)';
    $stmt_InsertarLogCosa = $conn->prepare($sql_InsertarLogCosa);
    $stmt_InsertarLogCosa->bindParam(':mensaje', $mensaje, PDO::PARAM_STR);
    $stmt_InsertarLogCosa->bindParam(':fk_usuario', $idUsuarioSesion, PDO::PARAM_INT);
    $stmt_InsertarLogCosa->execute();

    guardar_alerta('success', 'Cosa registrada.');
    header('Location: ../../pages/<modulo>/lista.php');
    exit;
} catch (PDOException $excepcion) {
    guardar_alerta('error', mensaje_de_excepcion($excepcion));
    header('Location: ' . $pagina_formulario);
    exit;
}
```

Reglas de PDO que ya causaron errores:
- Después de cada `CALL` que devuelve filas, hacer `fetch` o `fetchAll` y luego `closeCursor()`.
- Los valores opcionales vacíos se guardan como `NULL` (`$valor = $texto === '' ? null : $texto;`) y se enlazan con `PDO::PARAM_STR`.
- Los decimales se enlazan como texto, formateados con `number_format($x, 2, '.', '')`.
- `bindParam` recibe variables, no expresiones.
- Los redireccionamientos usan rutas relativas desde el archivo que redirige. Los controladores están dos niveles abajo de la raíz (`../../`).

### Archivos subidos

Ejemplos completos: `controllers/departamentos/agregar_imagen.php` (imágenes) y `controllers/contratos/guardar.php` (PDF y Word). Reglas: validar tamaño (máximo 2 MB, el límite normal de PHP), extensión y tipo con `mime_content_type`, guardar con nombre aleatorio (`bin2hex(random_bytes(16))`) en `assets/uploads/<modulo>/` y guardar en la base solo la ruta relativa. Si el procedimiento falla, borrar el archivo. Agregar la carpeta con su `.gitkeep` y su regla en `.gitignore`.

## 4. Vistas: `pages/<modulo>/`

Cabecera de toda página protegida (ajusta los `../` si la página no está en una subcarpeta):

```php
<?php
require_once __DIR__ . '/../../components/rol.php';
require_once __DIR__ . '/../../components/head.php';
require_once __DIR__ . '/../../components/navbar.php';
require_once __DIR__ . '/../../components/alertas.php';

exigir_rol(2, '../../');                       // rol minimo de la pagina

require_once __DIR__ . '/../../controllers/<modulo>/listar.php';   // carga los datos

encabezado('Titulo de la pagina', '../../');
?>

<body class="bg-base-200 font-[family-name:Inter,sans-serif]">
    <?php
    layout('r-2', '../../');
    mostrar_alerta();
    ?>
```

Y la página termina con `<script src="../../assets/js/tabla_<modulo>.js"></script>` y `</body></html>`.

**Cómo convertir una página existente sin cambiar su diseño.** No se reescribe el HTML. Se usa un script de Python que lee el archivo, conserva desde `<body` y hace reemplazos exactos con una función que falla si el texto no aparece el número esperado de veces:

```python
def cuerpo(archivo):
    t = open(archivo, encoding='utf-8').read()
    return t[t.index('<body '):]

def cambiar(t, viejo, nuevo, veces=1):
    assert t.count(viejo) == veces, (viejo, t.count(viejo))
    return t.replace(viejo, nuevo)
```

Reemplazos típicos (ver `pages/mantenimientos/` y `pages/contratos/nuevo_contrato.php`):
- La línea `<?php include '../components/navbar.php'; layout('r-2'); ?>` por el bloque con `layout('r-2', '../../')` y `mostrar_alerta()`.
- `<form class="flex flex-1 flex-col">` por el mismo formulario con `action="../../controllers/<modulo>/guardar.php" method="post"` (y `enctype="multipart/form-data"` si sube archivos).
- Datos de ejemplo por `<?= htmlspecialchars($registro['campo']) ?>`. Siempre escapar con `htmlspecialchars`.
- `<button type="button"` del último paso por `<button type="submit"`.
- Listas de opciones fijas de ejemplo por un `foreach` sobre los datos reales.
- Enlaces entre páginas por la ruta nueva (`../departamentos/detalle_depa_gestion.php?id=...`).
- Los filtros `<form method="get">` se vuelven `<div>` sin botón, con `id` en cada control. Las filas llevan `data-texto`, `data-estado`, etc., y una fila oculta `#fila-vacia`.

Después se borra el archivo viejo de `pages/`.

Los formularios por pasos con carrusel tienen ejemplo reutilizable en `components/formulario_departamento.php`. Úsalo solo si el formulario de crear y el de editar son iguales. Si difieren (como mantenimientos), conserva cada HTML.

## 5. JavaScript de tabla

Plantilla: `assets/js/tabla_contratos.js` (buscador más un select) o `assets/js/tabla_usuarios.js` (dos selects y modal de eliminar). Los modales de confirmación llevan un `<dialog>` en la vista y un botón con `data-eliminar` y `data-id`.

## 6. Enlaces y guardas en otras páginas

1. Busca quién enlaza a las páginas movidas: `grep -rn "nombre_pagina.php" pages components index.php`.
2. Actualiza el enlace de `components/navbar.php` si la página principal del módulo cambió de ruta (función `enlace_navbar`).
3. Páginas de cliente piden `exigir_rol(1)`, páginas de gestión `exigir_rol(2)`, y solo gestión de usuarios `exigir_rol(3)`. Las páginas todavía no migradas tienen una primera línea `<?php require_once __DIR__ . '/../components/rol.php'; exigir_rol(N); ?>`.

## 7. Verificación (obligatoria)

1. `php -l` a todos los archivos PHP: `for f in $(find . -name "*.php" -not -path "./vendor/*"); do php -l $f | grep -v "^No syntax"; done`
2. Prueba de flujos sin MySQL: copia el proyecto a `/tmp/prueba`, reemplaza `clases/Conexion.php` por una base falsa en PHP que simule solo los procedimientos del módulo (una clase con `prepare`, `bindParam`, `execute`, `fetch`, `fetchAll`, `closeCursor`, que lance un `PDOException` con `errorInfo = ['45000', 1644, 'mensaje']` y código `'45000'` para simular los `SIGNAL`), agrega un `login_falso.php` que escriba `$_SESSION['id']` y `$_SESSION['rol']`, levanta `php -S 127.0.0.1:PUERTO` y prueba con `curl` (con cookies): redirecciones por rol, validaciones, alta, edición, borrado, permisos por POST directo y subida de archivos. Esto no sustituye probar los procedimientos en MySQL.
3. Revisar el log del servidor: no debe haber `Warning`, `Notice` ni `Deprecated`.

## 8. Entrega

Se entrega un zip con solo los archivos nuevos y los que reemplazan, con las mismas rutas del proyecto, más la lista de archivos a borrar y los archivos `.sql` a importar. Actualizar `README.md` (estructura y lista de `.sql`).

## 9. Errores que ya ocurrieron

- `$rol` indefinido en el login con Google para usuarios nuevos (corregido en `validar_login.php`).
- IDs de input repetidos en el registro (`password`).
- Aritmética con `TINYINT UNSIGNED` y valores negativos en un procedimiento: declarar las variables como `INT`.
- Los mensajes con acentos en `SIGNAL` necesitan `SET NAMES utf8mb4;` al inicio del `.sql`.
- Crear procedimientos con el mismo nombre de uno viejo falla: por eso todos llevan `DROP PROCEDURE IF EXISTS`.
- Un redirect relativo mal calculado manda a una página que no existe: contar los niveles de carpeta.
- Las alertas se guardan en sesión, así que un error guardado se muestra en la siguiente página que llame a `mostrar_alerta()`.

---

# Estado del proyecto y siguientes pasos

## Hecho (datos reales)

| Módulo | Archivos principales |
|---|---|
| Auth | `pages/login.php`, `pages/registro.php`, `controllers/auth/*`, `controllers/validar_login.php` (Google) |
| Usuarios | `pages/usuarios/`, `controllers/usuarios/`, `assets/js/tabla_usuarios.js` |
| Departamentos | `pages/departamentos/`, `pages/departamentos.php`, `pages/detalle_depa.php`, `controllers/departamentos/`, `database/departamentos.sql` |
| Mantenimientos | `pages/mantenimientos/`, `controllers/mantenimientos/`, `database/mantenimientos.sql` |
| Contratos (parte 1) | `pages/contratos/gestion_contratos.php`, `pages/contratos/nuevo_contrato.php`, `controllers/contratos/` (`listar`, `opciones`, `leer_formulario`, `guardar`), `database/contratos.sql` (`consultar_contratos`, `consultar_inquilinos`, `insertar_contrato`) |

Orden de importación de SQL: `schema.sql`, `departamentos.sql`, `mantenimientos.sql`, `contratos.sql`.

Detalles del alta de contrato: genera una renta por mes (`rentas.periodo` con formato `AAAA-MM`, estado `pendiente`); si no se indica la fecha de salida la calcula; solo permite inquilinos con rol 1 activos; no permite dos contratos vigentes en el mismo departamento; el archivo opcional se guarda en `assets/uploads/contratos/`. Un contrato vigente pone el departamento en "En renta" (se calcula en `buscar_departamento` y `consultar_departamentos`).

## Falta, en este orden

### A. Contratos, parte 2 (arrendador y administrador)

Páginas por convertir (todavía en `pages/` con datos de ejemplo): `detalle_contrato_gestion.php`, `editar_contrato.php`, `cancelar_contrato.php`. Moverlas a `pages/contratos/` y actualizar los enlaces (`gestion_contratos.php` ya enlaza a `../detalle_contrato_gestion.php?id=`; al mover la página cambiarlo a `./detalle_contrato_gestion.php?id=`).

Procedimientos a crear en `database/contratos.sql` (todos con `validar_rol(..., 2)`):
- `buscar_contrato(p_id_usuario_sesion, p_id)`: el contrato con departamento e inquilino.
- `consultar_rentas_contrato(p_id_usuario_sesion, p_id_contrato)`: sus rentas y el estado del pago de cada una.
- `actualizar_contrato(...)`: mismos campos del alta. No cambiar el folio si ya hay pagos. Si el estado nuevo es `vigente`, aplicar la misma regla de un solo contrato vigente por departamento. Si cambia `cantidad_meses` o `fecha_inicio`, regenerar solo las rentas pendientes.
- `cancelar_contrato(p_id_usuario_sesion, p_id, p_observaciones)`: pone el estado `cancelado` y agrega el motivo a las observaciones, sin borrar rentas ni pagos (así lo dice la página de cancelar).
- Reutilizar `consultar_departamentos` y `consultar_inquilinos` para los selects del formulario de edición. Al editar, el departamento actual puede ser uno que ya está en renta.

Controladores nuevos: `detalle.php`, `actualizar.php`, `cancelar.php`. El formulario de edición tiene el mismo HTML que el de alta con valores precargados; usar el script de reemplazo (sección 4) sobre `editar_contrato.php`. `cancelar_contrato.php` tiene dos pasos y debe enviar `id` y `observaciones`. Fechas de la base (`Y-m-d`) van tal cual en los `input type="date"`.

### B. Pagos de renta

Tablas `rentas` y `pagos` (ya existen). Páginas: `pago_renta_gestion.php` y `revision_pago.php` (arrendador), `pago_renta.php` (cliente). Procedimientos sugeridos:
- Cliente (rol 1): `registrar_pago(p_id_usuario_sesion, p_id_renta, fecha_pago, monto, metodo_pago, referencia, comprobante)`. Debe comprobar que la renta pertenece a un contrato del usuario de la sesión (`contratos.id_inquilino`), no solo el rol. Dejar el pago en `pendiente`.
- Arrendador (rol 2): `consultar_pagos_pendientes`, `revisar_pago(p_id_usuario_sesion, p_id_pago, p_estado, p_observaciones)` que guarda `id_usuario_revisor` y, si se aprueba, pone la renta en `completado`.
- Actualización de rentas vencidas: calcularla al consultar (renta `pendiente` con periodo y día de pago pasados se muestra como `vencido`) o con un procedimiento que se llame al abrir la lista.
- El comprobante se sube a `assets/uploads/pagos/` con las reglas de la sección 3.

### C. Contratos y detalle del cliente

`contratos.php`, `detalle_contrato.php` (están en `pages/`, ya con `exigir_rol(1)`). Procedimientos con rol 1 que filtren siempre por `id_inquilino = p_id_usuario_sesion`: `consultar_mis_contratos`, `buscar_mi_contrato`, `consultar_mis_rentas`. Moverlas a `pages/contratos/` y actualizar `enlace_navbar` en `components/navbar.php` para la pantalla `r-1`.

### D. Dashboard

`pages/dashboard.php` solo tiene cifras de ejemplo. Hacerlo al final con un procedimiento `consultar_resumen(p_id_usuario_sesion)` (rol 2) que cuente departamentos por estado, contratos vigentes, pagos pendientes de revisar y mantenimientos abiertos. Los gráficos o tarjetas de ejemplo que no tengan dato real en la base se borran.

### E. Pendientes menores

- Columna `departamentos.estado` sin uso. Se puede eliminar con `ALTER TABLE departamentos DROP COLUMN estado;` (y quitarla de `schema.sql`).
- Un usuario desactivado conserva su sesión abierta hasta cerrarla. Sus acciones sí se bloquean porque `validar_rol` revisa `estado`.
- Los archivos subidos (`assets/uploads/`) son públicos por URL, aunque con nombre aleatorio. Si se necesita privacidad estricta, servirlos desde un controlador que valide rol y dueño.
- El botón de Google en `login.php` y `registro.php` apunta a `localhost/proyecto_departamentos/controllers/validar_login.php`. La carpeta del proyecto debe llamarse así o hay que cambiar esa URL (y la autorizada en Google Cloud).
