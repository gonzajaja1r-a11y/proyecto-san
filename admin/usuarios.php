<?php
session_start();
require_once __DIR__ . '/../includes/functions.php';

// nos fijamos que sea admin, si no, lo rajamos
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

try {
    $db = getDB(); $error = ''; $success = '';
    // aca manejamos las acciones, como borrar un usuario
    if ($_POST && isset($_POST['action']) && $_POST['action'] == 'eliminar_usuario') {
        $usuario_id = $_POST['usuario_id'];
        $db->beginTransaction();
        // importante: antes de borrar al user, vemos si voto
        $stmt_find_vote = $db->prepare("SELECT candidato_id FROM votos WHERE usuario_id = ?");
        $stmt_find_vote->execute([$usuario_id]);
        $voto = $stmt_find_vote->fetch();
        // si voto, le restamos el voto a su candidato
        if ($voto) {
            $stmt_decrement = $db->prepare("UPDATE candidatos SET votos = GREATEST(0, votos - 1) WHERE id = ?");
            $stmt_decrement->execute([$voto['candidato_id']]);
        }
        // ahora si, borramos el voto y despues al usuario
        $db->prepare("DELETE FROM votos WHERE usuario_id = ?")->execute([$usuario_id]);
        if ($db->prepare("DELETE FROM usuarios WHERE id = ?")->execute([$usuario_id])) {
            $db->commit();
            header("Location: usuarios.php?success_msg=Usuario eliminado.");
            exit();
        } else {
            $db->rollBack();
            $error = "Error al eliminar.";
        }
    }
    if(isset($_GET['success_msg'])) { $success = htmlspecialchars($_GET['success_msg']); }

    $filtro_voto = isset($_GET['voto']) ? $_GET['voto'] : 'todos';
    $busqueda = isset($_GET['buscar']) ? trim($_GET['buscar']) : '';

    // la consulta sql ahora busca por email en vez de dni
    $sql = "SELECT u.id, u.nombre, u.apellido, u.email, u.ha_votado, u.fecha_registro,
                   c.nombre as candidato_nombre, c.apellido as candidato_apellido, v.fecha_voto
            FROM usuarios u 
            LEFT JOIN votos v ON u.id = v.usuario_id 
            LEFT JOIN candidatos c ON v.candidato_id = c.id 
            WHERE 1=1";
    $params = [];
    if ($filtro_voto !== 'todos') {
        $sql .= " AND u.ha_votado = ?";
        $params[] = ($filtro_voto === 'votaron') ? 1 : 0;
    }
    if (!empty($busqueda)) {
        // tambien busca en nombre, apellido o email
        $sql .= " AND (u.nombre LIKE ? OR u.apellido LIKE ? OR u.email LIKE ?)";
        $busqueda_param = "%$busqueda%";
        $params = array_merge($params, [$busqueda_param, $busqueda_param, $busqueda_param]);
    }
    $sql .= " ORDER BY u.fecha_registro DESC";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $usuarios = $stmt->fetchAll();

    // las estadisticas de arriba de la pagina
    $stats_query = $db->query("SELECT COUNT(*) as total_usuarios, SUM(ha_votado) as usuarios_votaron FROM usuarios");
    $stats = $stats_query->fetch();
    $stats['usuarios_no_votaron'] = $stats['total_usuarios'] - $stats['usuarios_votaron'];

} catch (PDOException $e) { $error = "Error: " . $e->getMessage(); /* ... */ }
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Votantes - Admin</title>
    <style> * { margin: 0; padding: 0; box-sizing: border-box; } body { font-family: 'Segoe UI', sans-serif; background: #fdfcfe; color: #333; } .main-content { padding: 30px 40px; } .top-bar { width: 100%; height: 60px; background: white; border-bottom: 1px solid #e0e0e0; display: flex; align-items: center; justify-content: space-between; padding: 0 25px; position: sticky; top: 0; z-index: 100; } .user-info { display: flex; align-items: center; gap: 20px; } .user-info span { color: #555; font-weight: 500; } .user-info a { color: #4C46C7; font-weight: 600; text-decoration: none; font-size: 15px; } .user-info a:hover { text-decoration: underline; } .page-header { display: flex; align-items: center; gap: 15px; margin-bottom: 30px; } .logo-main { width: 40px; height: 40px; background-image: url('../imgs/ITEL3.PNG'); background-size: contain; background-repeat: no-repeat; background-position: center; } .page-header h1 { color: #4C46C7; font-size: 2rem; font-weight: 600; } .page-header h1 span { text-decoration: underline; text-decoration-color: #4C46C7; text-decoration-thickness: 2px; text-underline-offset: 6px; } .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 25px; margin-bottom: 30px; } .stat-card { background: white; padding: 25px; border: 1px solid #e5e7eb; border-radius: 12px; } .stat-label { font-size: 1rem; color: #666; font-weight: 500; margin-bottom: 8px; } .stat-number { font-size: 2.5rem; font-weight: 700; color: #111827; } .filter-card { background: white; padding: 25px; border: 1px solid #e5e7eb; border-radius: 12px; margin-bottom: 30px; } .filters { display: flex; gap: 20px; align-items: flex-end; flex-wrap: wrap; } .filter-group { flex: 1; min-width: 150px; } .filter-group label { display: block; margin-bottom: 8px; font-weight: 500; color: #333; font-size: 0.9rem; } .filter-group select, .filter-group input { width: 100%; padding: 10px 12px; border: 1px solid #ccc; border-radius: 6px; font-size: 1rem; } .filter-group input:focus, .filter-group select:focus { outline: none; border-color: #4C46C7; } .filter-buttons { display: flex; gap: 10px; } .btn { padding: 10px 20px; border-radius: 50px; border: none; font-weight: 600; cursor: pointer; transition: all 0.3s ease; text-decoration: none; font-size: 0.9rem; } .btn-primary { background-color: #4C46C7; color: white; } .btn-secondary { background-color: #e5e7eb; color: #374151; } .btn-danger { background-color: #ef4444; color: white; } .table-card { background: white; border: 1px solid #e5e7eb; border-radius: 12px; overflow-x: auto; } .usuarios-table { width: 100%; border-collapse: collapse; } .usuarios-table th, .usuarios-table td { padding: 16px; text-align: left; border-bottom: 1px solid #e5e7eb; white-space: nowrap; } .usuarios-table th { font-weight: 600; font-size: 0.9rem; color: #6b7280; text-transform: uppercase; } .usuarios-table td { font-size: 1rem; color: #374151; vertical-align: middle; } .usuarios-table tr:last-child td { border-bottom: none; } .user-cell { display: flex; align-items: center; gap: 15px; } .user-avatar { width: 40px; height: 40px; border-radius: 50%; background-color: #e5e7eb; color: #4C46C7; display: flex; align-items: center; justify-content: center; font-weight: 600; } .user-name { font-weight: 600; } .user-email { font-size: 0.9rem; color: #6b7280; } .status-badge { padding: 5px 12px; border-radius: 50px; font-size: 0.8rem; font-weight: 600; } .status-voto { background: #dcfce7; color: #166534; } .status-no-voto { background: #fef9c3; color: #854d0e; } .alert { padding: 1rem; border-radius: 8px; margin-bottom: 2rem; } .alert-success { background: #dcfce7; color: #16a34a; } .alert-error { background: #fef2f2; color: #dc2626; }</style>
</head>
<body>
    <div class="top-bar"> <div class="user-info"><a href="dashboard.php">📊 Dashboard</a><a href="candidatos.php">📝 Candidatos</a></div><div class="user-info"><span>👋 Bienvenido, <?php echo htmlspecialchars($_SESSION['admin_nombre'] ?? 'Admin'); ?></span><a href="../logout.php">Cerrar Sesión</a></div></div>
    <div class="main-content">
        <div class="page-header">
            <div class="logo-main"></div><h1>Gestión de <span>Votantes</span></h1>
        </div>
        
        <?php if (!empty($success)): ?><div class="alert alert-success"><?php echo $success; ?></div><?php endif; ?>
        <?php if (!empty($error)): ?><div class="alert alert-error"><?php echo $error; ?></div><?php endif; ?>

        <div class="stats-grid"><div class="stat-card"><div class="stat-label">Total Votantes</div><div class="stat-number"><?php echo $stats['total_usuarios']; ?></div></div><div class="stat-card"><div class="stat-label">Han Votado</div><div class="stat-number"><?php echo $stats['usuarios_votaron']; ?></div></div><div class="stat-card"><div class="stat-label">Voto Pendiente</div><div class="stat-number"><?php echo $stats['usuarios_no_votaron']; ?></div></div></div>
        <div class="filter-card">
             <form method="GET" class="filters">
                <div class="filter-group">
                    <label>Filtrar por Voto</label>
                    <select name="voto" onchange="this.form.submit()"><option value="todos" <?php if($filtro_voto == 'todos') echo 'selected'; ?>>Todos</option><option value="votaron" <?php if($filtro_voto == 'votaron') echo 'selected'; ?>>Votaron</option><option value="no_votaron" <?php if($filtro_voto == 'no_votaron') echo 'selected'; ?>>No Votaron</option></select>
                </div>
                <div class="filter-group" style="flex-grow: 2;">
                    <label>Buscar por Nombre o Email</label>
                    <input type="text" name="buscar" placeholder="Escriba aquí..." value="<?php echo htmlspecialchars($busqueda); ?>">
                </div>
                <div class="filter-buttons">
                    <button type="submit" class="btn btn-primary">🔍 Filtrar</button>
                    <a href="usuarios.php" class="btn btn-secondary">Limpiar</a>
                </div>
            </form>
        </div>
        <div class="table-card">
            <table class="usuarios-table">
                <thead>
                    <tr>
                        <th>Votante</th>
                        <th>Email</th>
                        <th>Estado Voto</th>
                        <th>Candidato Votado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($usuarios)): ?>
                        <tr><td colspan="5" style="text-align: center; padding: 40px;">No se encontraron usuarios.</td></tr>
                    <?php else: foreach ($usuarios as $usuario): ?>
                        <tr>
                            <td>
                                <div class="user-cell">
                                    <div class="user-avatar"><?php echo strtoupper(substr($usuario['nombre'], 0, 1) . substr($usuario['apellido'], 0, 1)); ?></div>
                                    <div class="user-name"><?php echo htmlspecialchars($usuario['nombre'] . ' ' . $usuario['apellido']); ?></div>
                                </div>
                            </td>
                            <td><div class="user-email"><?php echo htmlspecialchars($usuario['email']); ?></div></td>
                            <td><span class="status-badge <?php echo $usuario['ha_votado'] ? 'status-voto' : 'status-no-voto'; ?>"><?php echo $usuario['ha_votado'] ? 'Votó' : 'Pendiente'; ?></span></td>
                            <td><?php echo $usuario['candidato_nombre'] ? htmlspecialchars($usuario['candidato_nombre'] . ' ' . $usuario['candidato_apellido']) : '—'; ?></td>
                            <td>
                                <form method="POST" onsubmit="return confirm('¿Seguro que quieres eliminar este usuario?')">
                                    <input type="hidden" name="action" value="eliminar_usuario">
                                    <input type="hidden" name="usuario_id" value="<?php echo $usuario['id']; ?>">
                                    <button type="submit" class="btn btn-danger">Eliminar</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>