<?php
// Componente de alertas
// Tipos disponibles: success, error, warning, info

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Guarda una alerta para mostrarla en la siguiente pagina que se cargue
function guardar_alerta(string $tipo, string $mensaje): void
{
    $_SESSION['alerta'] = ['tipo' => $tipo, 'mensaje' => $mensaje];
}

// Imprime la alerta guardada (si existe) y la elimina
function mostrar_alerta(): void
{
    if (!isset($_SESSION['alerta'])) {
        return;
    }

    $tipo = $_SESSION['alerta']['tipo'];
    $mensaje = htmlspecialchars($_SESSION['alerta']['mensaje']);
    unset($_SESSION['alerta']);

    echo '
    <div id="alerta" class="toast toast-top toast-end z-50">
        <div role="alert" class="alert alert-soft alert-' . $tipo . '">
            <span>' . $mensaje . '</span>
        </div>
    </div>
    <script>
        setTimeout(function () {
            document.getElementById("alerta").remove();
        }, 5000);
    </script>
    ';
}

// Convierte un error de la base de datos en un mensaje para el usuario.
// Los procedimientos almacenados usan el codigo 45000 para sus mensajes propios.
function mensaje_de_excepcion(PDOException $excepcion): string
{
    if ($excepcion->getCode() === '45000') {
        return $excepcion->errorInfo[2];
    }

    error_log($excepcion->getMessage());

    return 'Ocurrió un error al procesar la acción.';
}
