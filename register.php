<?php
session_start();
require_once __DIR__ . '/includes/auth.php';

$auth = new Auth();
$error = '';
$success = '';

// aca empieza la joda cuando el usuario toca 'enviar'
if ($_POST) {
    // agarramos los datos del form y los limpiamos un poco
    $nombre = $auth->sanitizeInput($_POST['nombre']);
    $apellido = $auth->sanitizeInput($_POST['apellido']);
    $email = $auth->sanitizeInput($_POST['email']);
    $password = trim($_POST['password']);
    $confirm_password = trim($_POST['confirm_password']);

    // aca chequeamos que este todo bien, que no falte nada
    if (empty($nombre) || empty($apellido) || empty($email) || empty($password) || empty($confirm_password)) {
        $error = 'Por favor complete todos los campos';
    } else if (!$auth->validateEmail($email)) {
        $error = 'El formato del email no es válido';
    } else if (strlen($password) < 6) {
        $error = 'La contraseña debe tener al menos 6 caracteres';
    } else if ($password !== $confirm_password) {
        $error = 'Las contraseñas no coinciden';
    } else {
        // si todo esta joya, intentamos registrarlo
        if ($auth->registerVotante($nombre, $apellido, $email, $password)) {
            // si sale todo bien, ponemos un mensajito de exito
            $success = 'Registro exitoso. Ya puede iniciar sesión.';
            $_POST = array();
        } else {
            // si algo sale mal, le decimos que el mail puede que ya este en uso
            $error = 'Error al registrar el usuario. El email ya podría estar en uso.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Votación - Registro</title>
    <style> * { margin: 0; padding: 0; box-sizing: border-box; } body { font-family: 'Segoe UI', sans-serif; background: #fdfcfe; min-height: 100vh; position: relative; } .top-bar { width: 100%; height: 60px; background: white; border-bottom: 1px solid #e0e0e0; display: flex; align-items: center; justify-content: flex-start; padding: 0 25px; } .menu-dots { display: flex; align-items: center; gap: 4px; } .dot { width: 4px; height: 4px; background: #333; border-radius: 50%; } .logo-main { position: absolute; top: 100px; left: 50px; width: 50px; height: 50px; background-image: url('imgs/ITEL3.PNG'); background-size: contain; background-repeat: no-repeat; background-position: center; } .main-content { display: flex; align-items: center; justify-content: center; min-height: calc(100vh - 60px); padding: 40px 20px; } .form-container { width: 100%; max-width: 450px; text-align: center; } .form-header h1 { color: #000; font-size: 2.5rem; font-weight: 500; margin-bottom: 40px; text-align: center; } .form-group { margin-bottom: 25px; text-align: left; } .form-group label { display: block; margin-bottom: 10px; color: #555; font-weight: 500; font-size: 14px; text-transform: uppercase; letter-spacing: 0.8px; } .form-group input { width: 100%; padding: 15px 16px; border: 1px solid #ccc; border-radius: 6px; font-size: 16px; background: #fdfcfe; transition: all 0.3s ease; color: #333; } .form-group input:focus { outline: none; border-color: #4C46C7; background: white; } .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 25px; } .form-row .form-group { margin-bottom: 0; } .btn-primary { width: auto; padding: 14px 45px; background: #4C46C7; color: white; border: none; border-radius: 50px; font-size: 16px; font-weight: 600; cursor: pointer; transition: all 0.3s ease; margin-top: 10px; margin-bottom: 25px; } .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(76, 70, 199, 0.3); } .alert { padding: 16px; border-radius: 6px; margin-bottom: 25px; font-size: 15px; font-weight: 500; text-align: left; } .alert-error { background: #fef2f2; border: 1px solid #fecaca; color: #dc2626; } .alert-success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #16a34a; } .bottom-link { text-align: center; } .bottom-link a { color: #555; text-decoration: none; font-size: 15px; font-weight: 500; } .bottom-link a:hover { text-decoration: underline; color: #000; } @media (max-width: 768px) { .logo-main { display: none; } .main-content { align-items: flex-start; padding-top: 50px; } .form-row { grid-template-columns: 1fr; gap: 0; } .form-row .form-group { margin-bottom: 25px; } }</style>
</head>
<body>
    <div class="top-bar"><div class="menu-dots"><div class="dot"></div><div class="dot"></div><div class="dot"></div></div></div>
    <div class="logo-main"></div>
    <div class="main-content">
        <div class="form-container">
            <div class="form-header"><h1>Crea tu cuenta</h1></div>
            
            <?php if (!empty($error)): ?><div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
            <?php if (!empty($success)): ?><div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-row">
                    <div class="form-group">
                        <label for="nombre">Nombre</label>
                        <input type="text" id="nombre" name="nombre" placeholder="Tu nombre" value="<?php echo isset($_POST['nombre']) ? htmlspecialchars($_POST['nombre']) : ''; ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="apellido">Apellido</label>
                        <input type="text" id="apellido" name="apellido" placeholder="Tu apellido" value="<?php echo isset($_POST['apellido']) ? htmlspecialchars($_POST['apellido']) : ''; ?>" required>
                    </div>
                </div>
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" placeholder="gruposan@itel.edu.ar" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required>
                </div>
                <div class="form-group">
                    <label for="password">Contraseña</label>
                    <input type="password" id="password" name="password" placeholder="Mínimo 6 caracteres" required>
                </div>
                <div class="form-group">
                    <label for="confirm_password">Confirmar Contraseña</label>
                    <input type="password" id="confirm_password" name="confirm_password" placeholder="Repite tu contraseña" required>
                </div>
                <button type="submit" class="btn-primary">Crear Cuenta</button>
            </form>
            <div class="bottom-link"><a href="index.php">¿Ya tienes una cuenta? Inicia sesión</a></div>
        </div>
    </div>
</body>
</html>