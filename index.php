<?php
session_start();
require_once __DIR__ . '/includes/auth.php';

$auth = new Auth();
$error = '';
$success = '';

// para mostrar un mensaje de exito si viene de registrarse o de cerrar sesion
if (isset($_GET['registered'])) {
    $success = '¡Registro exitoso! Ya puedes iniciar sesión.';
}
if (isset($_GET['logout'])) {
    $success = 'Has cerrado sesión correctamente.';
}

// aca empieza la cosa cuando el user le da a 'enviar'
if ($_POST) {
    // agarramos el mail y la pass
    $email = $auth->sanitizeInput($_POST['email']);
    $password = trim($_POST['password']);

    // chequeamos que no esten vacios
    if (empty($email) || empty($password)) {
        $error = 'Por favor complete todos los campos';
    } else if ($auth->loginVotante($email, $password)) {
        // si sale bien, lo mandamos a la pagina de votar
        header('Location: vote.php');
        exit();
    } else {
        // si no, le tiramos un error
        $error = 'Email o contraseña incorrectos';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Votación - Iniciar Sesión</title>
    <style> * { margin: 0; padding: 0; box-sizing: border-box; } body { font-family: 'Segoe UI', sans-serif; background: #fdfcfe; min-height: 100vh; position: relative; } .top-bar { width: 100%; height: 60px; background: white; border-bottom: 1px solid #e0e0e0; display: flex; align-items: center; justify-content: flex-start; padding: 0 25px; } .menu-dots { display: flex; align-items: center; gap: 4px; } .dot { width: 4px; height: 4px; background: #333; border-radius: 50%; } .logo-main { position: absolute; top: 100px; left: 50px; width: 50px; height: 50px; background-image: url('imgs/ITEL3.PNG'); background-size: contain; background-repeat: no-repeat; background-position: center; } .main-content { display: flex; align-items: center; justify-content: center; min-height: calc(100vh - 60px); padding: 20px; } .form-container { width: 100%; max-width: 400px; text-align: center; } .form-header h1 { color: #000; font-size: 2.5rem; font-weight: 500; margin-bottom: 40px; text-align: center; } .form-group { margin-bottom: 25px; text-align: left; } .form-group label { display: block; margin-bottom: 10px; color: #555; font-weight: 500; font-size: 14px; text-transform: uppercase; letter-spacing: 0.8px; } .form-group input { width: 100%; padding: 15px 16px; border: 1px solid #ccc; border-radius: 6px; font-size: 16px; background: #fdfcfe; transition: all 0.3s ease; color: #333; } .form-group input:focus { outline: none; border-color: #4C46C7; background: white; } .btn-primary { width: auto; padding: 14px 45px; background: #4C46C7; color: white; border: none; border-radius: 50px; font-size: 16px; font-weight: 600; cursor: pointer; transition: all 0.3s ease; margin-bottom: 25px; } .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(76, 70, 199, 0.3); } .alert { padding: 16px; border-radius: 6px; margin-bottom: 25px; font-size: 15px; font-weight: 500; text-align: left; } .alert-error { background: #fef2f2; border: 1px solid #fecaca; color: #dc2626; } .alert-success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #16a34a; } .bottom-link { text-align: center; } .bottom-link a { color: #555; text-decoration: none; font-size: 15px; font-weight: 500; } .bottom-link a:hover { text-decoration: underline; color: #000; } @media (max-width: 768px) { .logo-main { display: none; } .main-content { align-items: flex-start; padding-top: 50px; } }</style>
</head>
<body>
    <div class="top-bar"><div class="menu-dots"><div class="dot"></div><div class="dot"></div><div class="dot"></div></div></div>
    <a href="admin/login.php" class="logo-main"></a>
    <div class="main-content">
        <div class="form-container">
            <div class="form-header"><h1>Iniciar Sesion</h1></div>

            <?php if ($error): ?><div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
            <?php if ($success): ?><div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" placeholder="Tu correo electrónico" required>
                </div>
                <div class="form-group">
                    <label for="password">Contraseña</label>
                    <input type="password" id="password" name="password" placeholder="******" required>
                </div>
                <button type="submit" class="btn-primary">Enviar</button>
            </form>
            <div class="bottom-link"><a href="register.php">¿No tienes una cuenta? Regístrate</a></div>
        </div>
    </div>
</body>
</html>