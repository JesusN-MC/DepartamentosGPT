<div align="center">

# DepartamentosGPT

<img src="./assets/images/preview.png" alt="Vista previa de DepartamentosGPT" width="900">

</div>

## Instalación

1. Clona el repositorio en `htdocs/proyecto_departamentos` (el nombre de la carpeta debe ser ese por la URL de Google).
2. Instala las dependencias con `composer install`.
3. Copia `.env.example` como `.env` y escribe las credenciales de la base de datos y de Google.
4. Importa en MySQL, en este orden, `database/schema.sql` (base, tablas y procedimientos de auth y usuarios), `database/departamentos.sql`, `database/mantenimientos.sql` y `database/contratos.sql`. Cada módulo nuevo agrega su propio archivo `.sql` en `database/`.
5. Inicia Apache y MySQL y abre el proyecto en el navegador.

## Estructura

```
assets/
  css/style.css            Estilos
  js/auth.js               Navegación y envío de Google en login y registro
  js/tabla_<modulo>.js     Un archivo por tabla: buscador, filtros y modales
  uploads/                 Archivos subidos: departamentos/ y contratos/ (no se versionan)
clases/Conexion.php        Conexión PDO
components/
  head.php                 encabezado($titulo, $raiz, $con_google)
  navbar.php               layout($pantalla, $raiz)
  rol.php                  exigir_rol($rol_minimo, $raiz), nombre_rol(), pagina_inicio()
  formulario_departamento.php  Formulario por pasos de nuevo y editar departamento
  alertas.php              guardar_alerta(), mostrar_alerta(), mensaje_de_excepcion()
controllers/
  validar_login.php        Login con Google (no se modifica)
  auth/                    iniciar_sesion, registrar, cerrar_sesion
  usuarios/                listar, cambiar_rol, cambiar_estado, eliminar
  departamentos/           listar, detalle, guardar, actualizar, eliminar, imágenes
  mantenimientos/          listar, detalle, guardar, actualizar, eliminar
  contratos/               listar, opciones, leer_formulario, guardar
database/schema.sql        Tablas y procedimientos de auth y usuarios
database/departamentos.sql Procedimientos del módulo de departamentos
database/mantenimientos.sql Procedimientos del módulo de mantenimientos
database/contratos.sql     Procedimientos del módulo de contratos
docs/GUIA_NUEVO_MODULO.md  Proceso para convertir un módulo, estado y pendientes
pages/                     Vistas
  usuarios/                Vistas del módulo de usuarios
  departamentos/           Vistas de gestión de departamentos
  mantenimientos/          Formularios de registrar y actualizar mantenimiento
  contratos/               Lista y alta de contratos
```

Cada módulo nuevo se crea como `controllers/<modulo>/`, `pages/<modulo>/` y `assets/js/tabla_<modulo>.js`.

## Reglas del proyecto

1. **Las vistas no tienen consultas.** Una vista solo muestra datos. Los datos los carga un archivo de `controllers/<modulo>/` y las acciones (guardar, editar, eliminar) van en su propio controlador.
2. **Solo procedimientos almacenados.** No se escribe SQL en PHP, solo `CALL nombre_del_procedimiento(...)` con el mismo patrón de `validar_login.php`: `prepare`, `bindParam`, `execute`, `fetch`, `closeCursor`.
3. **Todo procedimiento con restricción de rol recibe el ID del usuario de la sesión como primer parámetro** y empieza con `CALL validar_rol(p_id_usuario_sesion, <rol requerido>);`. Los errores se lanzan con `SIGNAL SQLSTATE '45000'` y el controlador los muestra con `mensaje_de_excepcion()`.
4. **En PHP el rol solo sirve para redirigir.** Cada página protegida empieza con `exigir_rol(<rol mínimo>)`.
5. **Buscadores y filtros se hacen con JavaScript** en el archivo `assets/js/tabla_<modulo>.js` de la tabla.
6. **Las páginas usan los componentes**: `encabezado()` para el head, `layout()` para el navbar y `mostrar_alerta()` para los mensajes. Los controladores avisan con `guardar_alerta()` antes de redirigir.
7. Sin procedimientos ni datos de relleno que la base de datos no tenga.

## Roles

| Rol | Nombre        | Puede                                                    |
|-----|---------------|----------------------------------------------------------|
| 1   | Cliente       | Ver departamentos y sus contratos                        |
| 2   | Arrendador    | Todo lo del cliente más la gestión de departamentos y contratos |
| 3   | Administrador | Todo lo del arrendador más la gestión de usuarios        |

`validar_rol` acepta a los usuarios con un rol igual o superior al que exige el procedimiento.

## Departamentos

El estado de un departamento no se captura: se calcula en la base de datos. Es *En renta* si tiene un contrato vigente, *En Mantenimiento* si tiene un mantenimiento pendiente, programado o en proceso, y *Disponible* en cualquier otro caso. Las imágenes se suben a `assets/uploads/departamentos/` (JPG, PNG o WEBP de máximo 2 MB).

## Mantenimientos

Se registran desde el detalle de gestión de un departamento. Un mantenimiento pendiente, programado o en proceso pone el departamento en *En Mantenimiento* y lo quita de la lista pública.

## Contratos

Por ahora funcionan la lista y el alta (con sus rentas mensuales y archivo opcional). Lo que falta y cómo hacerlo está en `docs/GUIA_NUEVO_MODULO.md`.

Para continuar el trabajo con otra persona o con una IA, empieza por esa guía.
