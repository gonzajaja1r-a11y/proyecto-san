<?php
session_start();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

// Verificar que el usuario esté logueado
if (!isset($_SESSION['usuario_id'])) {
    header('Location: index.php');
    exit();
}

$error = '';
$success = '';

// Procesar voto
if ($_POST && isset($_POST['candidato_id'])) {
    if ($_SESSION['ha_votado']) {
        $error = 'Usted ya ha emitido su voto';
    } else {
        $candidato_id = (int)$_POST['candidato_id'];
        if (registrarVoto($_SESSION['usuario_id'], $candidato_id)) {
            $_SESSION['ha_votado'] = true;
            $success = '¡Su voto ha sido registrado exitosamente!';
        } else {
            $error = 'Error al registrar el voto. Intente nuevamente.';
        }
    }
}

$candidatos = obtenerCandidatos();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Votación - Votar</title>
    <style>
        /* === ESTILOS BASE (COHERENTE CON LOGIN Y REGISTER) === */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #fdfcfe; 
            min-height: 100vh;
        }

        /* === BARRA SUPERIOR CON INFO DE USUARIO === */
        .top-bar {
            width: 100%;
            height: 60px;
            background: white;
            border-bottom: 1px solid #e0e0e0;
            display: flex;
            align-items: center;
            justify-content: space-between; /* Alinea los elementos a los extremos */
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
            padding: 40px 50px;
        }

        .page-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 50px;
        }
        
        .logo-main {
            width: 40px;
            height: 40px;
            background-image: url('imgs/ITEL3.PNG');
            background-size: contain;
            background-repeat: no-repeat;
            background-position: center;
        }
        
        .page-header h1 {
            color: #4C46C7; /* Color azul del nuevo diseño */
            font-size: 2rem;
            font-weight: 600;
        }

        /* === GRILLA DE CANDIDATOS === */
        .candidates-grid {
            display: grid;
            /* Columnas que se ajustan solas, con un mínimo de 200px */
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 50px;
            margin-bottom: 50px;
        }

        .candidate-item {
            text-align: center;
            cursor: pointer;
            padding: 20px;
            border-radius: 12px;
            transition: background-color 0.3s ease;
        }
        
        /* Estado seleccionado para el candidato */
        .candidate-item.selected {
            background-color: #f0f0ff; /* Un fondo muy sutil para el seleccionado */
        }
        
        .candidate-item.selected .candidate-name {
            color: #4C46C7; /* El nombre cambia a color azul */
        }

        .candidate-icon {
            font-size: 4rem;
            color: #333;
            margin-bottom: 15px;
        }

        .candidate-name {
            font-size: 1.5rem;
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
            transition: color 0.3s ease;
        }

        .candidate-party {
            color: #666;
            font-size: 1rem;
        }
        
        .vote-radio {
            display: none; /* Los radio buttons están ocultos */
        }
        
        /* === BOTÓN DE VOTAR Y MENSAJES === */
        .vote-submission {
            text-align: center;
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
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(76, 70, 199, 0.3);
        }
        
        .btn-primary:disabled {
            background-color: #ccc;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        /* Mensaje para cuando el usuario ya ha votado */
        .voted-message {
            text-align: center;
            padding: 60px 20px;
        }

        .voted-message .icon {
            font-size: 5rem;
            color: #22c55e; /* Verde */
        }

        .voted-message h2 {
            font-size: 2.5rem;
            color: #333;
            margin-top: 20px;
            margin-bottom: 15px;
        }

        .voted-message p {
            font-size: 1.2rem;
            color: #666;
            max-width: 500px;
            margin: 0 auto;
        }

        .alert {
            padding: 16px;
            border-radius: 6px;
            margin-bottom: 25px;
            font-size: 15px;
            font-weight: 500;
            text-align: center;
            max-width: 800px;
            margin-left: auto;
            margin-right: auto;
        }

        .alert-error {
            background: #fef2f2;
            color: #dc2626;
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
        <div class="user-info">
            <span>Bienvenido, <?php echo htmlspecialchars($_SESSION['usuario_nombre']); ?></span>
            <a href="logout.php">Cerrar Sesión</a>
        </div>
    </div>

    <div class="main-content">

        <?php if ($_SESSION['ha_votado'] || !empty($success)): ?>
            <div class="voted-message">
                <div class="icon">✓</div>
                <h2>¡Gracias por votar!</h2>
                <p>Tu voto ha sido registrado correctamente y tu participación es muy importante. Ya no puedes volver a votar.</p>
            </div>
        <?php else: ?>
            <div class="page-header">
                <div class="logo-main"></div>
                <h1>Candidatos</h1>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="POST" action="" id="voteForm">
                <div class="candidates-grid">
                    <?php foreach ($candidatos as $candidato): ?>
                        <div class="candidate-item" id="item_<?php echo $candidato['id']; ?>" onclick="selectCandidate(<?php echo $candidato['id']; ?>)">
                            <input type="radio" name="candidato_id" value="<?php echo $candidato['id']; ?>" id="candidate_<?php echo $candidato['id']; ?>" class="vote-radio">
                            
                            <div class="candidate-icon">👤</div>
                            
                            <div class="candidate-name">
                                <?php echo htmlspecialchars($candidato['nombre'] . ' ' . $candidato['apellido']); ?>
                            </div>
                            <div class="candidate-party">
                                <?php echo htmlspecialchars($candidato['partido']); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <div class="vote-submission">
                    <button type="submit" class="btn-primary" id="submitBtn" disabled>
                        Confirmar Voto
                    </button>
                </div>
            </form>
        <?php endif; ?>
    </div>
    
    <script>
        // Este script solo se ejecuta si el formulario de votación está presente
        const voteForm = document.getElementById('voteForm');
        
        if (voteForm) {
            let selectedCandidateId = null;
            
            function selectCandidate(candidateId) {
                // Remover la clase 'selected' de cualquier otro candidato
                const allItems = document.querySelectorAll('.candidate-item');
                allItems.forEach(item => item.classList.remove('selected'));
                
                // Añadir 'selected' al candidato actual
                const currentItem = document.getElementById(`item_${candidateId}`);
                currentItem.classList.add('selected');
                
                // Marcar el radio button correspondiente (sigue oculto)
                document.getElementById(`candidate_${candidateId}`).checked = true;
                
                // Habilitar el botón de enviar
                document.getElementById('submitBtn').disabled = false;
                
                selectedCandidateId = candidateId;
            }
            
            voteForm.addEventListener('submit', function(e) {
                if (!selectedCandidateId) {
                    e.preventDefault();
                    alert('Por favor, seleccione un candidato para votar.');
                    return;
                }
                
                // Pedir confirmación antes de enviar el voto
                if (!confirm('¿Está seguro de que desea emitir su voto? Esta acción no se puede deshacer.')) {
                    e.preventDefault();
                }
            });
        }
    </script>
</body>
</html>