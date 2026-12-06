<?php
session_start();

require_once __DIR__ . '/../../clases/Conexion.php';
require_once __DIR__ . '/../../components/alertas.php';
require_once __DIR__ . '/../../components/rol.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../../pages/registro.php');
    exit;
}

$nombre = trim($_POST['nombre'] ?? '');
$correo = trim($_POST['correo'] ?? '');
$contrasena = $_POST['contrasena'] ?? '';
$confirmacion = $_POST['confirmacion'] ?? '';

// Validaciones sencillas
$error = '';

if ($nombre === '' || mb_strlen($nombre) > 100) {
    $error = 'Escribe tu nombre (máximo 100 caracteres).';
} elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL) || strlen($correo) > 254) {
    $error = 'Escribe un correo electrónico válido.';
} elseif (strlen($contrasena) < 8 || strlen($contrasena) > 72) {
    $error = 'La contraseña debe tener entre 8 y 72 caracteres.';
} elseif ($contrasena !== $confirmacion) {
    $error = 'Las contraseñas no coinciden.';
}

if ($error !== '') {
    guardar_alerta('error', $error);
    header('Location: ../../pages/registro.php');
    exit;
}

try {
    //preparar la conexion
    $bd = new Conexion();
    $conn = $bd->conectar();

    $contrasena_cifrada = password_hash($contrasena, PASSWORD_DEFAULT);
    $token_usuario = bin2hex(random_bytes(32));

    $sql_registrar = 'CALL registrar_usuario(:nombre, :correo, :contrasena, :token_usuario)';
    $stmt = $conn->prepare($sql_registrar);
    $stmt->bindParam(':nombre', $nombre, PDO::PARAM_STR);
    $stmt->bindParam(':correo', $correo, PDO::PARAM_STR);
    $stmt->bindParam(':contrasena', $contrasena_cifrada, PDO::PARAM_STR);
    $stmt->bindParam(':token_usuario', $token_usuario, PDO::PARAM_STR);
    $stmt->execute();

    $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
    $stmt->closeCursor();

    $idUsuario = $resultado['nuevo_id'];
    $mensaje = 'Usuario registrado correctamente e inicio de sesion correcto';

    $sql_InsertarLogRegistro = 'CALL insertar_log(:mensaje, :fk_usuario)';
    $sql_InsertarLogRegistro = $conn->prepare($sql_InsertarLogRegistro);
    $sql_InsertarLogRegistro->bindParam(':mensaje', $mensaje, PDO::PARAM_STR);
    $sql_InsertarLogRegistro->bindParam(':fk_usuario', $idUsuario, PDO::PARAM_INT);
    $sql_InsertarLogRegistro->execute();
} catch (PDOException $excepcion) {
    guardar_alerta('error', mensaje_de_excepcion($excepcion));
    header('Location: ../../pages/registro.php');
    exit;
}

session_regenerate_id(true);

// Todo usuario nuevo es cliente (rol 1)
$_SESSION['correo'] = $correo;
$_SESSION['nombre'] = $nombre;
$_SESSION['rol'] = 1;
$_SESSION['id'] = $idUsuario;

header('Location: ' . pagina_inicio(1, '../../'), true, 303);
exit;
