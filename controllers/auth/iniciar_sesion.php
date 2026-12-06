<?php
session_start();

require_once __DIR__ . '/../../clases/Conexion.php';
require_once __DIR__ . '/../../components/alertas.php';
require_once __DIR__ . '/../../components/rol.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../../pages/login.php');
    exit;
}

$correo = trim($_POST['correo'] ?? '');
$contrasena = $_POST['contrasena'] ?? '';

// Validaciones sencillas
if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || $contrasena === '') {
    guardar_alerta('error', 'Escribe un correo válido y tu contraseña.');
    header('Location: ../../pages/login.php');
    exit;
}

try {
    //preparar la conexion
    $bd = new Conexion();
    $conn = $bd->conectar();

    //preparar y ejecutar la consulta
    $sql_login = 'CALL buscar_credenciales(:correo)';
    $stmt = $conn->prepare($sql_login);
    $stmt->bindParam(':correo', $correo, PDO::PARAM_STR);
    $stmt->execute();

    //obtener el resultado de la consulta
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    $stmt->closeCursor();

    // Los usuarios que se registraron con Google no tienen contraseña
    if (!$user || !$user['contrasena'] || !password_verify($contrasena, $user['contrasena'])) {
        guardar_alerta('error', 'Correo o contraseña incorrectos.');
        header('Location: ../../pages/login.php');
        exit;
    }

    if ($user['estado'] == 0) {
        guardar_alerta('error', 'El usuario no se encuentra activo.');
        header('Location: ../../pages/login.php');
        exit;
    }

    $mensaje = 'Usuario inicio sesion correctamente';
    $idUsuario = $user['id'];

    $sql_InsertarLogLogin = 'CALL insertar_log(:mensaje, :fk_usuario)';
    $sql_InsertarLogLogin = $conn->prepare($sql_InsertarLogLogin);
    $sql_InsertarLogLogin->bindParam(':mensaje', $mensaje, PDO::PARAM_STR);
    $sql_InsertarLogLogin->bindParam(':fk_usuario', $idUsuario, PDO::PARAM_INT);
    $sql_InsertarLogLogin->execute();
} catch (PDOException $excepcion) {
    guardar_alerta('error', mensaje_de_excepcion($excepcion));
    header('Location: ../../pages/login.php');
    exit;
}

session_regenerate_id(true);

$_SESSION['correo'] = $user['correo'];
$_SESSION['nombre'] = $user['nombre'];
$_SESSION['rol'] = $user['rol'];
$_SESSION['id'] = $user['id'];

header('Location: ' . pagina_inicio((int) $user['rol'], '../../'), true, 303);
exit;
