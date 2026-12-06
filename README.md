<div align="center">

# DepartamentosGPT

<img src="./assets/images/preview.png" alt="Vista previa de DepartamentosGPT" width="900">

</div>

## Instalación

1. Clona el repositorio en `htdocs/proyecto_departamentos` (el nombre de la carpeta debe ser ese por la URL de Google).
2. Instala las dependencias con `composer install`.
3. Copia `.env.example` como `.env` y escribe las credenciales de la base de datos y de Google.
4. Importa en MySQL, en este orden, `database/schema.sql` (base, tablas y procedimientos de auth y usuarios), `database/departamentos.sql`, `database/mantenimientos.sql`, `database/contratos.sql`, `database/pagos.sql`, `database/contratos_cliente.sql` y `database/dashboard.sql`. Cada módulo nuevo agrega su propio archivo `.sql` en `database/`.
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
  formulario_contrato.php  Formulario por pasos de nuevo y editar contrato
  selector_buscador.php    Select con buscador (lo usa el formulario de contrato)
  fechas.php               nombre_periodo(), fecha_larga(), fecha_abreviada()
  estado_contrato.php      etiqueta_estado_contrato(), clase_estado_contrato()
  alertas.php              guardar_alerta(), mostrar_alerta(), mensaje_de_excepcion()
controllers/
  validar_login.php        Login con Google (no se modifica)
  auth/                    iniciar_sesion, registrar, cerrar_sesion
  usuarios/                listar, cambiar_rol, cambiar_estado, eliminar
  departamentos/           listar, detalle, guardar, actualizar, eliminar, imágenes
  mantenimientos/          listar, detalle, guardar, actualizar, eliminar
  contratos/               listar, opciones, detalle, leer_formulario, subir_archivo, guardar, actualizar, cancelar
database/schema.sql        Tablas y procedimientos de auth y usuarios
database/departamentos.sql Procedimientos del módulo de departamentos
database/mantenimientos.sql Procedimientos del módulo de mantenimientos
database/contratos.sql     Procedimientos del módulo de contratos
database/pagos.sql         Procedimientos del módulo de pagos de renta
database/dashboard.sql     Procedimientos del dashboard
database/contratos_cliente.sql  Procedimientos de "Mis contratos" del cliente
docs/GUIA_NUEVO_MODULO.md  Proceso para convertir un módulo, estado y pendientes
pages/                     Vistas
  usuarios/                Vistas del módulo de usuarios
  departamentos/           Vistas de gestión de departamentos
  mantenimientos/          Formularios de registrar y actualizar mantenimiento
  contratos/               Lista, alta, detalle, edición y cancelación de contratos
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

Funcionan, para arrendador y administrador, la lista, el alta, el detalle (con calendario de rentas y mantenimientos del departamento), la edición y la cancelación. Lo que falta (pagos, vistas del cliente y dashboard) y cómo hacerlo está en `docs/GUIA_NUEVO_MODULO.md`.

- **El folio no se captura.** Lo genera la base de datos con el formato `DEP-AAAA-NNN` y no se puede modificar.
- **La renta y el depósito son los del departamento por defecto.** El formulario los llena al elegir el departamento y se pueden cambiar; si se dejan vacíos, la base usa los del departamento.
- **La fecha de salida se calcula** con la fecha de inicio y la duración.
- Departamento e inquilino se eligen con un selector con buscador (`components/selector_buscador.php`).

Para continuar el trabajo con otra persona o con una IA, empieza por esa guía.
