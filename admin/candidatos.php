<?php
session_start();
// Se necesita functions.php que ya incluye la base de datos.
require_once __DIR__ . '/../includes/functions.php';

// Verificar si es admin
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

try {
    // Obtenemos la conexión a la base de datos.
    $db = getDB();
    $error = '';
    $success = '';

    // --- ACCIÓN: AGREGAR CANDIDATO (Mejorada) ---
    if ($_POST && isset($_POST['action']) && $_POST['action'] == 'agregar') {
        $nombre = trim($_POST['nombre']);
        $apellido = trim($_POST['apellido']); // <-- CAMBIO: Capturamos el apellido.
        $partido = trim($_POST['partido']);
        $descripcion = trim($_POST['descripcion']);
        
        if (!empty($nombre) && !empty($apellido) && !empty($partido)) {
            // CAMBIO: La consulta INSERT ahora incluye el apellido.
            $stmt = $db->prepare("INSERT INTO candidatos (nombre, apellido, partido, descripcion, fecha_creacion) VALUES (?, ?, ?, ?, NOW())");
            if ($stmt->execute([$nombre, $apellido, $partido, $descripcion])) {
                // Redirigimos para limpiar el formulario POST y evitar reenvíos.
                header("Location: candidatos.php?success=1");
                exit();
            } else {
                $error = "Error al agregar candidato";
            }
        } else {
            $error = "Nombre, Apellido y Partido son obligatorios";
        }
    }

    // --- ACCIÓN: ELIMINAR CANDIDATO (Sin cambios, ya era segura) ---
    if ($_POST && isset($_POST['action']) && $_POST['action'] == 'eliminar') {
        $candidato_id = $_POST['candidato_id'];
        
        $stmt = $db->prepare("SELECT COUNT(*) FROM votos WHERE candidato_id = ?");
        $stmt->execute([$candidato_id]);
        $votos_count = $stmt->fetchColumn();
        
        if ($votos_count > 0) {
            $error = "No se puede eliminar un candidato que ya tiene votos";
        } else {
            $stmt = $db->prepare("DELETE FROM candidatos WHERE id = ?");
            if ($stmt->execute([$candidato_id])) {
                header("Location: candidatos.php?success=2");
                exit();
            } else {
                $error = "Error al eliminar candidato";
            }
        }
    }

    // Comprobamos si hay mensajes de éxito en la URL (por las redirecciones)
    if(isset($_GET['success']) && $_GET['success'] == 1) $success = "Candidato agregado exitosamente.";
    if(isset($_GET['success']) && $_GET['success'] == 2) $success = "Candidato eliminado exitosamente.";

    // Obtener todos los candidatos
    $stmt = $db->query("SELECT c.*, COUNT(v.id) as total_votos FROM candidatos c LEFT JOIN votos v ON c.id = v.candidato_id GROUP BY c.id ORDER BY c.fecha_creacion DESC");
    $candidatos = $stmt->fetchAll();

} catch (PDOException $e) {
    $error = "Error de base de datos: " . $e->getMessage();
    $candidatos = []; 
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Candidatos - Admin</title>
    <style>
        /* === ESTILOS BASE UNIFICADOS === */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background: #fdfcfe; color: #333; }
        .main-content { padding: 30px 40px; }

        /* === BARRA SUPERIOR === */
        .top-bar { width: 100%; height: 60px; background: white; border-bottom: 1px solid #e0e0e0; display: flex; align-items: center; justify-content: space-between; padding: 0 25px; position: sticky; top: 0; z-index: 100; }
        .user-info { display: flex; align-items: center; gap: 20px; }
        .user-info span { color: #555; font-weight: 500; }
        .user-info a { color: #4C46C7; font-weight: 600; text-decoration: none; font-size: 15px; }
        .user-info a:hover { text-decoration: underline; }

        /* === ENCABEZADO DE PÁGINA === */
        .page-header { display: flex; align-items: center; gap: 15px; margin-bottom: 30px; }
        .logo-main { width: 40px; height: 40px; background-image: url('../imgs/ITEL3.PNG'); background-size: contain; background-repeat: no-repeat; background-position: center; }
        .page-header h1 { color: #4C46C7; font-size: 2rem; font-weight: 600; }
        .page-header h1 span { text-decoration: underline; text-decoration-color: #4C46C7; text-decoration-thickness: 2px; text-underline-offset: 6px; }

        /* === TARJETAS DE ESTADÍSTICAS === */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 25px; margin-bottom: 30px; }
        .stat-card { background: white; padding: 25px; border: 1px solid #e5e7eb; border-radius: 12px; }
        .stat-label { font-size: 1rem; color: #666; font-weight: 500; margin-bottom: 8px; }
        .stat-number { font-size: 2.5rem; font-weight: 700; color: #111827; }

        /* === CONTENEDOR PRINCIPAL DE 2 COLUMNAS === */
        .content-grid { display: grid; grid-template-columns: 1fr 2fr; gap: 30px; align-items: flex-start; }
        .content-card { background: white; padding: 30px; border: 1px solid #e5e7eb; border-radius: 12px; }
        .content-card h2 { font-size: 1.3rem; font-weight: 600; margin-bottom: 25px; }

        /* === FORMULARIO === */
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 500; color: #333; font-size: 0.9rem; }
        .form-group input, .form-group textarea { width: 100%; padding: 10px 12px; border: 1px solid #ccc; border-radius: 6px; font-size: 1rem; }
        .form-group input:focus, .form-group textarea:focus { outline: none; border-color: #4C46C7; }
        .form-group textarea { resize: vertical; min-height: 80px; }
        
        /* === BOTONES === */
        .btn { padding: 12px 25px; border-radius: 50px; border: none; font-weight: 600; cursor: pointer; transition: all 0.3s ease; text-decoration: none; font-size: 1rem; }
        .btn-primary { background-color: #4C46C7; color: white; }
        .btn-primary:hover { background-color: #3730a3; }
        .btn-danger { background-color: #ef4444; color: white; padding: 8px 16px; font-size: 0.9rem;}
        .btn-danger:hover { background-color: #dc2626; }
        
        /* === TABLA DE CANDIDATOS === */
        .candidatos-table { width: 100%; border-collapse: collapse; }
        .candidatos-table th, .candidatos-table td { padding: 16px; text-align: left; border-bottom: 1px solid #e5e7eb; }
        .candidatos-table th { font-weight: 600; font-size: 0.9rem; color: #6b7280; text-transform: uppercase; }
        .candidatos-table td { font-size: 1rem; color: #374151; vertical-align: middle; }
        .candidatos-table tr:last-child td { border-bottom: none; }
        .no-delete-text { font-size: 0.9rem; color: #9ca3af; }

        /* === ALERTAS === */
        .alert { padding: 1rem; border-radius: 8px; margin-bottom: 2rem; }
        .alert-success { background: #dcfce7; color: #16a34a; }
        .alert-error { background: #fef2f2; color: #dc2626; }

        /* === RESPONSIVE === */
        @media (max-width: 1024px) {
            .content-grid { grid-template-columns: 1fr; }
        }
        @media (max-width: 768px) {
            .main-content { padding: 20px; }
            .form-row { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="top-bar">
        <div class="user-info">
            <a href="dashboard.php">📊 Dashboard</a>
            <a href="usuarios.php">👥 Votantes</a>
        </div>
        <div class="user-info">
            <span>👋 Bienvenido, <?php echo htmlspecialchars($_SESSION['admin_nombre'] ?? 'Admin'); ?></span>
            <a href="../logout.php">Cerrar Sesión</a>
        </div>
    </div>

    <div class="main-content">
        <div class="page-header">
            <div class="logo-main"></div>
            <h1>Gestión de <span>Candidatos</span></h1>
        </div>

        <?php if (!empty($success)): ?><div class="alert alert-success"><?php echo $success; ?></div><?php endif; ?>
        <?php if (!empty($error)): ?><div class="alert alert-error"><?php echo $error; ?></div><?php endif; ?>

        <div class="stats-grid">
             <div class="stat-card">
                <div class="stat-label">Total Candidatos</div>
                <div class="stat-number"><?php echo count($candidatos); ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Total Votos Emitidos</div>
                <div class="stat-number"><?php echo empty($candidatos) ? 0 : array_sum(array_column($candidatos, 'total_votos')); ?></div>
            </div>
        </div>

        <div class="content-grid">
            <div class="content-card form-card">
                <h2>➕ Agregar Nuevo Candidato</h2>
                <form method="POST" action="candidatos.php">
                    <input type="hidden" name="action" value="agregar">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="nombre">Nombre</label>
                            <input type="text" id="nombre" name="nombre" required>
                        </div>
                        <div class="form-group">
                            <label for="apellido">Apellido</label>
                            <input type="text" id="apellido" name="apellido" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="partido">Partido Político</label>
                        <input type="text" id="partido" name="partido" required>
                    </div>
                    <div class="form-group">
                        <label for="descripcion">Descripción Breve</label>
                        <textarea id="descripcion" name="descripcion"></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary">Agregar Candidato</button>
                </form>
            </div>

            <div class="content-card list-card">
                <h2>📋 Lista de Candidatos</h2>
                <table class="candidatos-table">
                    <thead>
                        <tr>
                            <th>Candidato</th>
                            <th>Partido</th>
                            <th>Votos</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($candidatos)): ?>
                            <tr><td colspan="4" style="text-align: center; padding: 40px;">Aún no hay candidatos registrados.</td></tr>
                        <?php else: ?>
                            <?php foreach ($candidatos as $candidato): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($candidato['nombre'] . ' ' . $candidato['apellido']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($candidato['partido']); ?></td>
                                    <td><strong style="font-size: 1.2rem;"><?php echo $candidato['total_votos']; ?></strong></td>
                                    <td>
                                        <?php if ($candidato['total_votos'] == 0): ?>
                                            <form method="POST" action="candidatos.php" onsubmit="return confirm('¿Estás seguro de eliminar este candidato?')">
                                                <input type="hidden" name="action" value="eliminar">
                                                <input type="hidden" name="candidato_id" value="<?php echo $candidato['id']; ?>">
                                                <button type="submit" class="btn btn-danger">Eliminar</button>
                                            </form>
                                        <?php else: ?>
                                            <span class="no-delete-text">No eliminable</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>