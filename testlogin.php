<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/includes/auth.php';
session_start();

echo "Iniciando test_login.php...<br>";

$auth = new Auth();
// ▼ IMPORTANTE: Pon aquí un DNI y contraseña que sepas que son correctos ▼
$dni_prueba = '49158798'; 
$pass_prueba = '123456';
// ▲====================================================================▲

echo "Intentando login para DNI: $dni_prueba...<br>";

if ($auth->loginVotante($dni_prueba, $pass_prueba)) {
    echo "¡LOGIN EXITOSO DENTRO DE LA FUNCIÓN!<br>";
    echo "Intentando redirigir ahora...";

    // Intentamos la redirección
    header('Location: vote.php');
    exit();

} else {
    echo "El login desde test_login.php FALLÓ.";
}
?>