<?php
session_start();

// 1. Incluimos solo functions.php. Este archivo ya se encarga de incluir la base de datos.
require_once __DIR__ . '/../includes/functions.php';

// 2. Verificamos que el admin esté logueado.
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// 3. ¡MÁS SIMPLE! Llamamos a la función que ya hace casi todo el trabajo.
$stats = obtenerEstadisticas();

// 4. Para evitar errores si la base de datos falla, verificamos que $stats no sea nulo.
if (!$stats) {
    // Si hay un error, creamos un array vacío para que la página no se rompa.
    $stats = [
        'total_usuarios' => 0,
        'total_votos' => 0,
        'votos_candidatos' => []
    ];
}

// 5. "Desempaquetamos" el array de estadísticas en las variables que tu HTML espera.
$total_usuarios = $stats['total_usuarios'];
$total_votos = $stats['total_votos'];
// La consulta de resultados por candidato ahora viene de la función.
$resultados = $stats['votos_candidatos'];
// Contamos los candidatos desde el array de resultados para no hacer otra consulta.
$total_candidatos = count($resultados);

// 6. La única consulta que faltaba en obtenerEstadisticas() era la de votos por fecha.
//    La hacemos aquí, pero de la forma CORRECTA.
try {
    $db = getDB(); // Obtenemos la conexión a la BD.
    $stmt = $db->query("
        SELECT DATE(fecha_voto) as fecha, COUNT(*) as votos 
        FROM votos 
        WHERE fecha_voto >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        GROUP BY DATE(fecha_voto) 
        ORDER BY fecha ASC
    ");
    $votos_fecha = $stmt->fetchAll();
} catch (Exception $e) {
    // Si hay un error, creamos un array vacío para que el gráfico no falle.
    $votos_fecha = [];
    error_log("Error en dashboard al obtener votos por fecha: " . $e->getMessage());
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Sistema de Votación</title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js"></script>
    <style>
        /* === ESTILOS BASE UNIFICADOS === */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #fdfcfe; 
            min-height: 100vh;
            color: #333;
        }
        
        /* === BARRA SUPERIOR CON INFO DE USUARIO === */
        .top-bar {
            width: 100%;
            height: 60px;
            background: white;
            border-bottom: 1px solid #e0e0e0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 25px;
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .user-info span {
            color: #555;
            font-weight: 500;
        }

        .user-info a {
            color: #4C46C7;
            font-weight: 600;
            text-decoration: none;
            font-size: 15px;
        }

        .user-info a:hover {
            text-decoration: underline;
        }

        /* === CONTENIDO PRINCIPAL === */
        .main-content {
            padding: 30px 40px;
        }

        .page-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 30px;
        }
        
        .logo-main {
            width: 40px;
            height: 40px;
            background-image: url('../imgs/ITEL3.PNG');
            background-size: contain;
            background-repeat: no-repeat;
            background-position: center;
        }
        
        .page-header h1 {
            color: #4C46C7;
            font-size: 2rem;
            font-weight: 600;
        }

        .page-header h1 span {
            text-decoration: underline;
            text-decoration-color: #4C46C7;
            text-decoration-thickness: 2px;
            text-underline-offset: 6px;
        }

        /* === TARJETAS DE ESTADÍSTICAS === */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
        }
        
        .stat-label {
            font-size: 1rem;
            color: #666;
            font-weight: 500;
            margin-bottom: 8px;
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: #111827;
        }

        /* === CUERPO DEL DASHBOARD (2 COLUMNAS) === */
        .dashboard-body {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px;
            align-items: flex-start;
        }
        
        .main-column {
            display: flex;
            flex-direction: column;
            gap: 30px;
        }

        .side-column {
            position: sticky;
            top: 90px; /* 60px de la barra + 30px de espacio */
        }
        
        /* === TARJETAS PARA GRÁFICOS Y TABLAS === */
        .content-card {
            background: white;
            padding: 30px;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
        }
        
        .content-title {
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: 25px;
        }

        /* === PANEL DE NAVEGACIÓN LATERAL === */
        .navigation-panel a {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 20px;
            margin-bottom: 15px;
            border-radius: 12px;
            background-color: #4C46C7;
            color: white;
            text-decoration: none;
            font-size: 1.2rem;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .navigation-panel a:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(76, 70, 199, 0.3);
        }

        .navigation-panel a.secondary {
            background-color: #3730a3;
        }

        .navigation-panel a .icon {
            font-size: 1.5rem;
        }

        /* === TABLA DE RESULTADOS RE-DISEÑADA === */
        .results-table table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .results-table th, .results-table td {
            padding: 15px 10px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }
        
        .results-table th {
            font-weight: 600;
            font-size: 0.9rem;
            color: #6b7280;
            text-transform: uppercase;
        }
        
        .results-table td {
            font-size: 1rem;
            color: #374151;
        }

        .progress-bar {
            width: 100%;
            height: 8px;
            background-color: #e5e7eb;
            border-radius: 4px;
            overflow: hidden;
        }
        
        .progress-fill {
            height: 100%;
            background-color: #4C46C7;
            border-radius: 4px;
        }
        
        /* === RESPONSIVE === */
        @media (max-width: 1024px) {
            .dashboard-body {
                grid-template-columns: 1fr;
            }
            .side-column {
                position: static;
                order: -1; /* Mueve los botones arriba en móvil */
            }
            .navigation-panel {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 15px;
            }
        }
        @media (max-width: 768px) {
            .main-content {
                padding: 20px;
            }
            .navigation-panel {
                grid-template-columns: 1fr;
            }
        }

    </style>
</head>
<body>
    <div class="top-bar">
        <div class="user-info">
            <span>👋 Bienvenido, <?php echo htmlspecialchars($_SESSION['admin_nombre'] ?? 'Admin'); ?></span>
        </div>
        <div class="user-info">
            <a href="../logout.php">Cerrar Sesión 🚪</a>
        </div>
    </div>

    <div class="main-content">
        <div class="page-header">
            <div class="logo-main"></div>
            <h1>Porcentaje de <span>Votos</span></h1>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-label">Total Usuarios</div>
                <div class="stat-number"><?php echo number_format($total_usuarios); ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Total Candidatos</div>
                <div class="stat-number"><?php echo number_format($total_candidatos); ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Votos Emitidos</div>
                <div class="stat-number"><?php echo number_format($total_votos); ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">% Participación</div>
                <div class="stat-number"><?php echo $total_usuarios > 0 ? round(($total_votos / $total_usuarios) * 100, 1) : 0; ?>%</div>
            </div>
        </div>

        <div class="dashboard-body">
            <div class="main-column">
                <div class="content-card">
                    <h3 class="content-title">Resultados por Candidato</h3>
                    <canvas id="resultadosChart"></canvas>
                </div>

                <div class="content-card results-table">
                    <h3 class="content-title">Estadísticas de Participación</h3>
                    <?php if (count($resultados) > 0): ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>Candidato</th>
                                    <th>Votos</th>
                                    <th>Porcentaje</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($resultados as $resultado):
                                    $porcentaje = $total_votos > 0 ? round(($resultado['votos'] / $total_votos) * 100, 2) : 0;
                                ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($resultado['nombre'] . ' ' . $resultado['apellido']); ?></strong><br><small style="color:#6b7280;"><?php echo htmlspecialchars($resultado['partido']); ?></small></td>
                                        <td><?php echo number_format($resultado['votos']); ?></td>
                                        <td>
                                            <?php echo $porcentaje; ?>%
                                            <div class="progress-bar">
                                                <div class="progress-fill" style="width: <?php echo $porcentaje; ?>%"></div>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <p>No hay datos de votación disponibles.</p>
                    <?php endif; ?>
                </div>
                
                <div class="content-card">
                    <h3 class="content-title">Votos en los Últimos 7 Días</h3>
                    <canvas id="votosChart"></canvas>
                </div>
            </div>

            <div class="side-column">
                <div class="navigation-panel">
                    <a href="usuarios.php">
                        <span class="icon">👥</span>
                        <span>USUARIOS</span>
                    </a>
                    <a href="candidatos.php" class="secondary">
                        <span class="icon">📝</span>
                        <span>Modificar Candidatos</span>
                    </a>
                    <a href="../vote.php" target="_blank" class="secondary">
                        <span class="icon">🗳️</span>
                        <span>Ver Votación</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script>
        // La lógica de los gráficos se mantiene igual, ya que depende de los IDs de los canvas
        // y de las variables PHP que no hemos modificado.

        // Gráfico de resultados por candidato
        const ctx1 = document.getElementById('resultadosChart').getContext('2d');
        const resultadosChart = new Chart(ctx1, {
            type: 'doughnut',
            data: {
                labels: [<?php foreach ($resultados as $r) echo "'" . addslashes($r['nombre']) . "',"; ?>],
                datasets: [{
                    data: [<?php foreach ($resultados as $r) echo $r['votos'] . ","; ?>],
                    backgroundColor: ['#4C46C7', '#7F7FD5', '#9a97ea', '#c3c2f2', '#e4e3fa'],
                    borderColor: '#fdfcfe',
                    borderWidth: 4
                }]
            },
            options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
        });

        // Gráfico de votos por fecha
        const ctx2 = document.getElementById('votosChart').getContext('2d');
        const votosChart = new Chart(ctx2, {
            type: 'line',
            data: {
                labels: [<?php foreach ($votos_fecha as $v) echo "'" . date('d/m', strtotime($v['fecha'])) . "',"; ?>],
                datasets: [{
                    label: 'Votos por día',
                    data: [<?php foreach ($votos_fecha as $v) echo $v['votos'] . ","; ?>],
                    borderColor: '#4C46C7',
                    backgroundColor: 'rgba(76, 70, 199, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: { responsive: true, scales: { y: { beginAtZero: true } } }
        });
    </script>
</body>
</html>