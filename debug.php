<?php
// DEBUG FINAL DEFINITIVO - debug_final_definitivo.php
// Vamos a encontrar exactamente dónde se pierde la contraseña

session_start();
require_once __DIR__ . '/includes/functions.php';

$error = '';
$success = '';

// 🔍 FUNCIÓN DE DEBUG PARA REGISTRAR USUARIO
function registrarUsuario_debug($dni, $numero_tramite, $nombre, $apellido, $password) {
    echo "<h3>🔍 DEBUG - Dentro de registrarUsuario_debug():</h3>";
    echo "Parámetros recibidos:<br>";
    echo "- DNI: '" . $dni . "' (tipo: " . gettype($dni) . ")<br>";
    echo "- Número trámite: '" . $numero_tramite . "' (tipo: " . gettype($numero_tramite) . ")<br>";
    echo "- Nombre: '" . $nombre . "' (tipo: " . gettype($nombre) . ")<br>";
    echo "- Apellido: '" . $apellido . "' (tipo: " . gettype($apellido) . ")<br>";
    echo "- Password: '" . $password . "' (tipo: " . gettype($password) . ", longitud: " . strlen($password) . ")<br>";
    
    if (empty($password)) {
        echo "<p style='color: red;'>❌ PROBLEMA ENCONTRADO: La contraseña está vacía!</p>";
        return false;
    }
    
    try {
        $db = getDB();
        
        // Test de encriptarPassword
        echo "<br>🔍 Testeando encriptarPassword():<br>";
        $password_hash = encriptarPassword($password);
        echo "- Password original: '" . $password . "'<br>";
        echo "- Hash generado: '" . substr($password_hash, 0, 30) . "...'<br>";
        echo "- ¿Hash válido? " . (!empty($password_hash) ? 'SÍ' : 'NO') . "<br>";
        
        if (empty($password_hash)) {
            echo "<p style='color: red;'>❌ ERROR: encriptarPassword() devolvió vacío!</p>";
            return false;
        }
        
        $query = "INSERT INTO usuarios (dni, numero_tramite, nombre, apellido, password) 
                  VALUES (:dni, :numero_tramite, :nombre, :apellido, :password)";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':dni', $dni);
        $stmt->bindParam(':numero_tramite', $numero_tramite);
        $stmt->bindParam(':nombre', $nombre);
        $stmt->bindParam(':apellido', $apellido);
        $stmt->bindParam(':password', $password_hash);
        
        echo "<br>🔍 Ejecutando INSERT...<br>";
        $result = $stmt->execute();
        
        if ($result) {
            echo "<p style='color: green;'>✅ INSERT exitoso</p>";
            error_log("Usuario registrado correctamente - DNI: $dni");
        } else {
            echo "<p style='color: red;'>❌ INSERT falló</p>";
            $errorInfo = $stmt->errorInfo();
            echo "Error: " . print_r($errorInfo, true) . "<br>";
            error_log("Error al registrar usuario - DNI: $dni");
        }
        
        return $result;
    } catch (Exception $e) {
        echo "<p style='color: red;'>❌ Excepción: " . $e->getMessage() . "</p>";
        error_log("Error en registrarUsuario_debug: " . $e->getMessage());
        return false;
    }
}

if ($_POST) {
    echo "<h2>🔍 DEBUG PASO A PASO</h2>";
    
    // 1. Mostrar datos RAW
    echo "<h3>1️⃣ Datos RAW del POST:</h3>";
    echo "<pre>";
    print_r($_POST);
    echo "</pre>";
    
    // 2. Procesar con limpiarInput
    echo "<h3>2️⃣ Procesando con limpiarInput:</h3>";
    $dni = limpiarInput($_POST['dni']);
    $numero_tramite = limpiarInput($_POST['numero_tramite']);
    $nombre = limpiarInput($_POST['nombre']);
    $apellido = limpiarInput($_POST['apellido']);
    $password = limpiarInput($_POST['password']);
    $confirm_password = limpiarInput($_POST['confirm_password']);
    
    echo "- DNI: '" . $dni . "' (longitud: " . strlen($dni) . ")<br>";
    echo "- Número trámite: '" . $numero_tramite . "' (longitud: " . strlen($numero_tramite) . ")<br>";
    echo "- Nombre: '" . $nombre . "' (longitud: " . strlen($nombre) . ")<br>";
    echo "- Apellido: '" . $apellido . "' (longitud: " . strlen($apellido) . ")<br>";
    echo "- Password: '" . $password . "' (longitud: " . strlen($password) . ")<br>";
    echo "- Confirm Password: '" . $confirm_password . "' (longitud: " . strlen($confirm_password) . ")<br>";
    
    // 3. Test específico de limpiarInput con la contraseña
    echo "<h3>3️⃣ Test específico de limpiarInput con contraseña:</h3>";
    $password_original = $_POST['password'];
    $password_limpia = limpiarInput($password_original);
    echo "- Password ANTES: '" . $password_original . "'<br>";
    echo "- Password DESPUÉS: '" . $password_limpia . "'<br>";
    echo "- ¿Son iguales? " . ($password_original === $password_limpia ? 'SÍ' : 'NO') . "<br>";
    
    // 4. Validaciones básicas
    echo "<h3>4️⃣ Validaciones básicas:</h3>";
    $errores = [];
    
    if (empty($dni)) $errores[] = "DNI vacío";
    if (empty($numero_tramite)) $errores[] = "Número trámite vacío";
    if (empty($nombre)) $errores[] = "Nombre vacío";
    if (empty($apellido)) $errores[] = "Apellido vacío";
    if (empty($password)) $errores[] = "Password vacío";
    if (empty($confirm_password)) $errores[] = "Confirm password vacío";
    
    if (!empty($errores)) {
        echo "<p style='color: red;'>❌ Errores encontrados: " . implode(', ', $errores) . "</p>";
        $error = 'Por favor complete todos los campos';
    } else if (!validarDNI($dni)) {
        echo "<p style='color: red;'>❌ DNI inválido</p>";
        $error = 'DNI inválido. Debe tener 7 u 8 dígitos';
    } else if (!validarNumeroTramite($numero_tramite)) {
        echo "<p style='color: red;'>❌ Número de trámite inválido</p>";
        $error = 'Número de trámite inválido. Debe tener entre 8 y 15 dígitos';
    } else if (strlen($password) < 6) {
        echo "<p style='color: red;'>❌ Contraseña muy corta</p>";
        $error = 'La contraseña debe tener al menos 6 caracteres';
    } else if ($password !== $confirm_password) {
        echo "<p style='color: red;'>❌ Contraseñas no coinciden</p>";
        $error = 'Las contraseñas no coinciden';
    } else if (usuarioExiste($dni, $numero_tramite)) {
        echo "<p style='color: red;'>❌ Usuario ya existe</p>";
        $error = 'El DNI o número de trámite ya están registrados';
    } else {
        echo "<p style='color: green;'>✅ Todas las validaciones OK</p>";
        
        // 5. Test de llamada a función
        echo "<h3>5️⃣ Test de llamada a registrarUsuario:</h3>";
        echo "Parámetros que vamos a pasar:<br>";
        echo "- dni: '" . $dni . "'<br>";
        echo "- numero_tramite: '" . $numero_tramite . "'<br>";
        echo "- nombre: '" . $nombre . "'<br>";
        echo "- apellido: '" . $apellido . "'<br>";
        echo "- password: '" . $password . "'<br>";
        
        // Test con función debug
        $resultado = registrarUsuario_debug($dni, $numero_tramite, $nombre, $apellido, $password);
        
        if ($resultado) {
            $success = 'Registro exitoso con función debug!';
            
            // 6. Verificación inmediata
            echo "<h3>6️⃣ Verificación inmediata:</h3>";
            try {
                $db = getDB();
                $stmt = $db->prepare("SELECT dni, nombre, apellido, password FROM usuarios WHERE dni = ?");
                $stmt->execute([$dni]);
                $usuario_guardado = $stmt->fetch();
                
                if ($usuario_guardado) {
                    echo "<p style='color: green;'>✅ Usuario encontrado en BD</p>";
                    echo "- DNI: '" . $usuario_guardado['dni'] . "'<br>";
                    echo "- Nombre: '" . $usuario_guardado['nombre'] . "'<br>";
                    echo "- Hash: " . substr($usuario_guardado['password'], 0, 30) . "...<br>";
                    
                    // Test de autenticación
                    echo "<br>🔍 Test de autenticación:<br>";
                    $auth_test = autenticarUsuario($dni, $password);
                    if ($auth_test) {
                        echo "<p style='color: green;'>✅ Autenticación exitosa</p>";
                    } else {
                        echo "<p style='color: red;'>❌ Autenticación falló</p>";
                    }
                } else {
                    echo "<p style='color: red;'>❌ Usuario no encontrado en BD</p>";
                }
            } catch (Exception $e) {
                echo "<p style='color: red;'>❌ Error verificando: " . $e->getMessage() . "</p>";
            }
        } else {
            $error = 'Error en el registro con función debug';
        }
    }
    
    echo "<hr>";
    echo "<h3>📋 RESUMEN FINAL:</h3>";
    echo "- Error: " . ($error ?: 'Ninguno') . "<br>";
    echo "- Success: " . ($success ?: 'Ninguno') . "<br>";
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DEBUG FINAL - Sistema de Votación</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 900px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box; }
        button { background: #007bff; color: white; padding: 12px 24px; border: none; border-radius: 4px; cursor: pointer; font-size: 16px; }
        button:hover { background: #0056b3; }
        .alert { padding: 15px; margin: 15px 0; border-radius: 4px; }
        .alert-error { background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; }
        .alert-success { background: #d4edda; border: 1px solid #c3e6cb; color: #155724; }
        .debug-section { background: #f8f9fa; border: 1px solid #dee2e6; padding: 15px; margin: 10px 0; border-radius: 4px; }
        h3 { color: #495057; border-bottom: 2px solid #dee2e6; padding-bottom: 5px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 DEBUG FINAL DEFINITIVO</h1>
        <div class="debug-section">
            <strong>🎯 Objetivo:</strong> Encontrar exactamente dónde y por qué se pierde la contraseña.<br>
            <strong>🔍 Estado:</strong> Usando función de registro con debug completo.
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-group">
                <label for="dni">DNI *</label>
                <input type="text" id="dni" name="dni" placeholder="Ej: 87654321" maxlength="8" 
                       value="<?php echo isset($_POST['dni']) ? $_POST['dni'] : ''; ?>" required>
            </div>
            
            <div class="form-group">
                <label for="numero_tramite">Número de Trámite *</label>
                <input type="text" id="numero_tramite" name="numero_tramite" placeholder="Ej: 98765432101" maxlength="15"
                       value="<?php echo isset($_POST['numero_tramite']) ? $_POST['numero_tramite'] : ''; ?>" required>
            </div>
            
            <div class="form-group">
                <label for="nombre">Nombre *</label>
                <input type="text" id="nombre" name="nombre" placeholder="Juan"
                       value="<?php echo isset($_POST['nombre']) ? $_POST['nombre'] : ''; ?>" required>
            </div>
            
            <div class="form-group">
                <label for="apellido">Apellido *</label>
                <input type="text" id="apellido" name="apellido" placeholder="Pérez"
                       value="<?php echo isset($_POST['apellido']) ? $_POST['apellido'] : ''; ?>" required>
            </div>
            
            <div class="form-group">
                <label for="password">Contraseña *</label>
                <input type="password" id="password" name="password" placeholder="Mínimo 6 caracteres" required>
            </div>
            
            <div class="form-group">
                <label for="confirm_password">Confirmar Contraseña *</label>
                <input type="password" id="confirm_password" name="confirm_password" placeholder="Repita la contraseña" required>
            </div>
            
            <button type="submit">🔍 REGISTRAR CON DEBUG COMPLETO</button>
        </form>
        
        <hr>
        <div class="debug-section">
            <p><strong>💡 Instrucciones:</strong></p>
            <ul>
                <li>Usa datos nuevos (DNI y número de trámite que no existan)</li>
                <li>Observa cada paso del debug para ver dónde se pierde la contraseña</li>
                <li>Si todo funciona aquí, el problema está en el archivo original register.php</li>
            </ul>
        </div>
        
        <p><a href="index.php">← Volver al login</a></p>
    </div>
    
    <script>
        // Validar que solo se ingresen números en DNI y número de trámite
        document.getElementById('dni').addEventListener('input', function(e) {
            this.value = this.value.replace(/[^0-9]/g, '');
        });
        
        document.getElementById('numero_tramite').addEventListener('input', function(e) {
            this.value = this.value.replace(/[^0-9]/g, '');
        });
        
        // Mostrar fortaleza de contraseña
        document.getElementById('password').addEventListener('input', function(e) {
            const password = this.value;
            const strength = document.getElementById('password-strength') || document.createElement('div');
            strength.id = 'password-strength';
            strength.style.marginTop = '5px';
            strength.style.fontSize = '12px';
            
            if (password.length < 6) {
                strength.style.color = 'red';
                strength.textContent = 'Muy corta (mínimo 6 caracteres)';
            } else if (password.length < 8) {
                strength.style.color = 'orange';
                strength.textContent = 'Aceptable';
            } else {
                strength.style.color = 'green';
                strength.textContent = 'Buena';
            }
            
            if (!this.parentNode.contains(strength)) {
                this.parentNode.appendChild(strength);
            }
        });
    </script>
</body>
</html>