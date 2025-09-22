<?php
session_start();
// Asumo que aquí incluyes tus archivos, como en los otros scripts
require_once __DIR__ . '/../includes/auth.php'; 
require_once __DIR__ . '/../includes/functions.php'; 

$auth = new Auth(); // Debes crear el objeto

// Redirigir si ya está logueado
if ($auth->isAdmin()) {
    header('Location: dashboard.php');
    exit();
}

$error = '';

if ($_POST) {
    // Correcta limpieza de datos
    $usuario = trim($_POST['usuario']); // trim() es suficiente para el usuario
    $password = trim($_POST['password']); // SOLO trim() para la contraseña

    if (empty($usuario) || empty($password)) {
        $error = 'Por favor complete todos los campos';
    } else {
        // Llamada correcta al MÉTODO y manejo simple del resultado
        if ($auth->loginAdmin($usuario, $password)) {
            // No necesitas hacer nada aquí, el método ya creó la sesión.
            // Solo redirigir.
            header('Location: dashboard.php');
            exit();
        } else {
            $error = 'Usuario o contraseña incorrectos';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Sistema de Votación</title>
    <style>
        /* === ESTILOS UNIFICADOS (COMO EN INDEX.PHP) === */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #fdfcfe; 
            min-height: 100vh;
            position: relative;
        }

        .top-bar {
            width: 100%;
            height: 60px;
            background: white;
            border-bottom: 1px solid #e0e0e0;
            display: flex;
            align-items: center;
            justify-content: flex-start;
            padding: 0 25px;
        }

        .menu-dots {
            display: flex;
            align-items: center;
            gap: 4px;
            cursor: pointer;
        }

        .dot {
            width: 4px;
            height: 4px;
            background: #333;
            border-radius: 50%;
        }

        /* === LOGO (CORREGIDO PARA APUNTAR A LA RAÍZ) === */
        .logo-main {
             position: absolute;
             top: 100px;
             left: 50px;
             width: 50px;
             height: 50px;
             /* Ruta corregida para salir de la carpeta /admin/ */
             background-image: url('../imgs/ITEL3.PNG');
             background-size: contain;
             background-repeat: no-repeat;
             background-position: center;
        }

        .main-content {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: calc(100vh - 60px);
            padding: 20px;
        }
        
        .form-container {
            width: 100%;
            max-width: 400px;
            text-align: center;
        }

        .form-header h1 {
            color: #000;
            font-size: 2.5rem;
            font-weight: 500;
            margin-bottom: 25px;
            text-align: center;
        }

        .form-group {
            margin-bottom: 25px;
            text-align: left;
        }

        .form-group label {
            display: block;
            margin-bottom: 10px;
            color: #555;
            font-weight: 500;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.8px;
        }

        .form-group input {
            width: 100%;
            padding: 15px 16px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 16px;
            background: #fdfcfe;
            transition: all 0.3s ease;
            color: #333;
        }

        .form-group input:focus {
            outline: none;
            border-color: #4C46C7;
            background: white;
        }

        .btn-primary {
            width: auto;
            padding: 14px 45px;
            background: #4C46C7;
            color: white;
            border: none;
            border-radius: 50px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-bottom: 25px;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(76, 70, 199, 0.3);
        }

        /* Alertas (unificadas) */
        .alert {
            padding: 16px;
            border-radius: 6px;
            margin-bottom: 25px;
            font-size: 15px;
            font-weight: 500;
            text-align: left;
        }

        .alert-error {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #dc2626;
        }
        
        /* === AÑADIDO: ESTILO PARA EL AVISO DE SEGURIDAD === */
        .security-notice {
            background: #f0f4ff; /* Azul muy claro */
            border: 1px solid #d9e2ff;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 25px;
            font-size: 0.9rem;
            color: #3f51b5;
            text-align: left;
        }

        /* Enlace inferior (unificado) */
        .bottom-link {
            text-align: center;
        }

        .bottom-link a {
            color: #555;
            text-decoration: none;
            font-size: 15px;
            font-weight: 500;
        }

        .bottom-link a:hover {
            text-decoration: underline;
            color: #000;
        }

        @media (max-width: 768px) {
            .logo-main {
                display: none;
            }
            .main-content {
                align-items: flex-start;
                padding-top: 50px;
            }
        }
    </style>
</head>
<body>
    <div class="top-bar">
        <div class="menu-dots">
            <div class="dot"></div>
            <div class="dot"></div>
            <div class="dot"></div>
        </div>
    </div>

    <a href="../index.php" class="logo-main" title="Volver al sitio público"></a>

    <div class="main-content">
        <div class="form-container">
            <div class="form-header">
                <h1>⚙️ Admin-San</h1>
            </div>

            <div class="security-notice">
                <strong>Área Restringida:</strong> Solo para personal autorizado.
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="usuario">Usuario</label>
                    <input type="text" id="usuario" name="usuario" placeholder="Tu usuario" required>
                </div>
                
                <div class="form-group">
                    <label for="password">Contraseña</label>
                    <input type="password" id="password" name="password" placeholder="••••••••" required>
                </div>
                
                <button type="submit" class="btn-primary">Iniciar Sesión</button>
            </form>
            
            <div class="bottom-link">
                <a href="../index.php">← Volver al sitio público</a>
            </div>
        </div>
    </div>
    
    <script>
        // Auto-focus en el campo usuario
        document.getElementById('usuario').focus();
    </script>
</body>
</html>