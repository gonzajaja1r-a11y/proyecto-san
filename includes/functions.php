<?php
require_once __DIR__ . '/../config/database.php';

// Función para validar DNI argentino
function validarDNI($dni) {
    return preg_match('/^[0-9]{7,8}$/', $dni);
}

// Función para validar número de trámite
function validarNumeroTramite($numero) {
    return preg_match('/^[0-9]{8,15}$/', $numero);
}

// Función para encriptar contraseña
function encriptarPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

// Función para verificar contraseña
function verificarPassword($password, $hash) {
    return password_verify($password, $hash);
}

// ✅ FUNCIÓN MEJORADA - NO usar para contraseñas
function limpiarInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// ✅ NUEVA FUNCIÓN - Solo para contraseñas
function limpiarPassword($password) {
    return trim($password); // Solo quitar espacios, no alterar caracteres
}

// Función para verificar si un usuario ya existe
function usuarioExiste($dni, $numero_tramite) {
    try {
        $db = getDB();
        $query = "SELECT id FROM usuarios WHERE dni = :dni OR numero_tramite = :numero_tramite";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':dni', $dni);
        $stmt->bindParam(':numero_tramite', $numero_tramite);
        $stmt->execute();
        
        return $stmt->rowCount() > 0;
    } catch (Exception $e) {
        error_log("Error en usuarioExiste: " . $e->getMessage());
        return false;
    }
}

// Función para registrar usuario
function registrarUsuario($dni, $numero_tramite, $nombre, $apellido, $password) {
    try {
        $db = getDB();
        
        // ✅ DEBUG: Verificar password antes de encriptar
        error_log("🔍 Registrando usuario - Password original: '$password' (longitud: " . strlen($password) . ")");
        
        $password_hash = encriptarPassword($password);
        error_log("🔍 Hash generado: " . substr($password_hash, 0, 30) . "...");
        
        $query = "INSERT INTO usuarios (dni, numero_tramite, nombre, apellido, password) 
                  VALUES (:dni, :numero_tramite, :nombre, :apellido, :password)";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':dni', $dni);
        $stmt->bindParam(':numero_tramite', $numero_tramite);
        $stmt->bindParam(':nombre', $nombre);
        $stmt->bindParam(':apellido', $apellido);
        $stmt->bindParam(':password', $password_hash);
        
        $result = $stmt->execute();
        
        if ($result) {
            error_log("✅ Usuario registrado correctamente - DNI: $dni");
            
            // ✅ VERIFICACIÓN INMEDIATA: Probar autenticación
            $testAuth = autenticarUsuario($dni, $password);
            if ($testAuth) {
                error_log("✅ Verificación post-registro exitosa");
            } else {
                error_log("❌ ADVERTENCIA: Usuario registrado pero autenticación falló");
            }
        } else {
            error_log("❌ Error al registrar usuario - DNI: $dni");
        }
        
        return $result;
    } catch (Exception $e) {
        error_log("Error en registrarUsuario: " . $e->getMessage());
        return false;
    }
}

// ✅ FUNCIÓN DE AUTENTICACIÓN MEJORADA
function autenticarUsuario($dni, $password) {
    try {
        $db = getDB();
        
        error_log("🔍 Intentando autenticar DNI: '$dni' con password: '$password' (longitud: " . strlen($password) . ")");
        
        $query = "SELECT id, dni, nombre, apellido, password, ha_votado FROM usuarios WHERE dni = :dni";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':dni', $dni);
        $stmt->execute();
        
        $rowCount = $stmt->rowCount();
        error_log("🔍 Usuarios encontrados con DNI '$dni': $rowCount");
        
        if ($rowCount == 1) {
            $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
            
            error_log("🔍 Hash en BD: " . substr($usuario['password'], 0, 30) . "...");
            
            // ✅ VERIFICACIÓN DETALLADA
            $passwordVerificada = password_verify($password, $usuario['password']);
            error_log("🔍 Password verify result: " . ($passwordVerificada ? 'TRUE' : 'FALSE'));
            
            // ✅ DEBUG ADICIONAL: Probar diferentes variaciones
            if (!$passwordVerificada) {
                error_log("🔍 Probando variaciones de password:");
                
                // Probar sin espacios al final/inicio
                $trimmed = trim($password);
                if (password_verify($trimmed, $usuario['password'])) {
                    error_log("✅ Password funciona con trim");
                    return $usuario;
                }
                
                // Probar con htmlspecialchars (por si acaso)
                $encoded = htmlspecialchars($password);
                if (password_verify($encoded, $usuario['password'])) {
                    error_log("✅ Password funciona con htmlspecialchars");
                    return $usuario;
                }
                
                error_log("❌ Ninguna variación funcionó");
            } else {
                error_log("✅ Autenticación exitosa para DNI: $dni");
                return $usuario;
            }
        } else {
            error_log("❌ DNI no encontrado: $dni");
        }
        
        return false;
    } catch (Exception $e) {
        error_log("Error en autenticarUsuario: " . $e->getMessage());
        return false;
    }
}

// Función para autenticar admin
function autenticarAdmin($usuario, $password) {
    try {
        $db = getDB();
        $query = "SELECT id, usuario, nombre, password FROM administradores WHERE usuario = :usuario";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':usuario', $usuario);
        $stmt->execute();
        
        if ($stmt->rowCount() == 1) {
            $admin = $stmt->fetch(PDO::FETCH_ASSOC);
            if (verificarPassword($password, $admin['password'])) {
                return $admin;
            }
        }
        return false;
    } catch (Exception $e) {
        error_log("Error en autenticarAdmin: " . $e->getMessage());
        return false;
    }
}

// Función para obtener candidatos activos
function obtenerCandidatos() {
    try {
        $db = getDB();
        $query = "SELECT * FROM candidatos WHERE activo = 1 ORDER BY nombre";
        $stmt = $db->prepare($query);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log("Error en obtenerCandidatos: " . $e->getMessage());
        return [];
    }
}

// Función para registrar voto
function registrarVoto($usuario_id, $candidato_id) {
    try {
        $db = getDB();
        $db->beginTransaction();
        
        // Verificar que el usuario no haya votado
        $query = "SELECT ha_votado FROM usuarios WHERE id = :usuario_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':usuario_id', $usuario_id);
        $stmt->execute();
        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($usuario['ha_votado']) {
            throw new Exception("El usuario ya ha votado");
        }
        
        // Registrar el voto
        $query = "INSERT INTO votos (usuario_id, candidato_id) VALUES (:usuario_id, :candidato_id)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':usuario_id', $usuario_id);
        $stmt->bindParam(':candidato_id', $candidato_id);
        $stmt->execute();
        
        // Incrementar contador de votos del candidato
        $query = "UPDATE candidatos SET votos = votos + 1 WHERE id = :candidato_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':candidato_id', $candidato_id);
        $stmt->execute();
        
        // Marcar usuario como votado
        $query = "UPDATE usuarios SET ha_votado = 1 WHERE id = :usuario_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':usuario_id', $usuario_id);
        $stmt->execute();
        
        $db->commit();
        return true;
        
    } catch (Exception $e) {
        $db->rollback();
        error_log("Error en registrarVoto: " . $e->getMessage());
        return false;
    }
}

// Función para obtener estadísticas
function obtenerEstadisticas() {
    try {
        $db = getDB();
        $stats = array();
        
        // Total de usuarios registrados
        $query = "SELECT COUNT(*) as total FROM usuarios";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $stats['total_usuarios'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        // Total de votos emitidos
        $query = "SELECT COUNT(*) as total FROM usuarios WHERE ha_votado = 1";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $stats['total_votos'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        // Votos por candidato
        $query = "SELECT c.nombre, c.apellido, c.partido, c.votos 
                  FROM candidatos c 
                  WHERE c.activo = 1 
                  ORDER BY c.votos DESC";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $stats['votos_candidatos'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        return $stats;
    } catch (Exception $e) {
        error_log("Error en obtenerEstadisticas: " . $e->getMessage());
        return [
            'total_usuarios' => 0,
            'total_votos' => 0,
            'votos_candidatos' => []
        ];
    }
}

// ✅ NUEVA FUNCIÓN DE DIAGNÓSTICO
function diagnosticarUsuario($dni) {
    try {
        $db = getDB();
        $query = "SELECT dni, nombre, apellido, password FROM usuarios WHERE dni = :dni";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':dni', $dni);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
            error_log("=== DIAGNÓSTICO USUARIO $dni ===");
            error_log("Nombre: " . $usuario['nombre'] . " " . $usuario['apellido']);
            error_log("Hash: " . substr($usuario['password'], 0, 30) . "...");
            error_log("Hash completo: " . $usuario['password']);
            return $usuario;
        } else {
            error_log("Usuario no encontrado: $dni");
            return false;
        }
    } catch (Exception $e) {
        error_log("Error en diagnóstico: " . $e->getMessage());
        return false;
    }
}
?>