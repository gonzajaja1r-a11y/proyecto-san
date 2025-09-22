// Sistema de Votación - JavaScript
document.addEventListener('DOMContentLoaded', function() {
    
    // Inicializar funcionalidades
    initFormValidation();
    initCandidateSelection();
    initDashboardCharts();
    initUserManagement();
    
    // Animaciones de entrada
    animateElements();
});

// Validación de formularios
function initFormValidation() {
    const forms = document.querySelectorAll('form');
    
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            if (!validateForm(form)) {
                e.preventDefault();
            }
        });
        
        // Validación en tiempo real
        const inputs = form.querySelectorAll('input');
        inputs.forEach(input => {
            input.addEventListener('blur', function() {
                validateField(input);
            });
        });
    });
}

// Validar formulario completo
function validateForm(form) {
    const formData = new FormData(form);
    let isValid = true;
    
    // Limpiar errores previos
    clearErrors(form);
    
    // Validar campos requeridos
    form.querySelectorAll('input[required]').forEach(input => {
        if (!input.value.trim()) {
            showError(input, 'Este campo es requerido');
            isValid = false;
        }
    });
    
    // Validar DNI
    const dniInput = form.querySelector('input[name="dni"]');
    if (dniInput && dniInput.value) {
        if (!validateDNI(dniInput.value)) {
            showError(dniInput, 'DNI debe tener 7 u 8 dígitos');
            isValid = false;
        }
    }
    
    // Validar número de trámite
    const tramiteInput = form.querySelector('input[name="num_tramite"]');
    if (tramiteInput && tramiteInput.value) {
        if (!validateTramite(tramiteInput.value)) {
            showError(tramiteInput, 'Número de trámite debe tener 11 dígitos');
            isValid = false;
        }
    }
    
    // Validar contraseñas
    const passwordInput = form.querySelector('input[name="password"]');
    const confirmPasswordInput = form.querySelector('input[name="confirm_password"]');
    
    if (passwordInput && passwordInput.value) {
        if (passwordInput.value.length < 6) {
            showError(passwordInput, 'La contraseña debe tener al menos 6 caracteres');
            isValid = false;
        }
    }
    
    if (confirmPasswordInput && confirmPasswordInput.value) {
        if (passwordInput.value !== confirmPasswordInput.value) {
            showError(confirmPasswordInput, 'Las contraseñas no coinciden');
            isValid = false;
        }
    }
    
    return isValid;
}

// Validar campo individual
function validateField(input) {
    const value = input.value.trim();
    
    switch (input.name) {
        case 'dni':
            if (value && !validateDNI(value)) {
                showError(input, 'DNI debe tener 7 u 8 dígitos');
                return false;
            }
            break;
        case 'num_tramite':
            if (value && !validateTramite(value)) {
                showError(input, 'Número de trámite debe tener 11 dígitos');
                return false;
            }
            break;
        case 'password':
            if (value && value.length < 6) {
                showError(input, 'La contraseña debe tener al menos 6 caracteres');
                return false;
            }
            break;
    }
    
    clearFieldError(input);
    return true;
}

// Validaciones específicas
function validateDNI(dni) {
    return /^\d{7,8}$/.test(dni);
}

function validateTramite(tramite) {
    return /^\d{11}$/.test(tramite);
}

// Mostrar error en campo
function showError(input, message) {
    clearFieldError(input);
    
    const errorDiv = document.createElement('div');
    errorDiv.className = 'field-error';
    errorDiv.style.color = '#721c24';
    errorDiv.style.fontSize = '14px';
    errorDiv.style.marginTop = '5px';
    errorDiv.textContent = message;
    
    input.style.borderColor = '#f5c6cb';
    input.parentNode.appendChild(errorDiv);
}

// Limpiar error de campo
function clearFieldError(input) {
    const errorDiv = input.parentNode.querySelector('.field-error');
    if (errorDiv) {
        errorDiv.remove();
    }
    input.style.borderColor = '#e1e1e1';
}

// Limpiar todos los errores del formulario
function clearErrors(form) {
    const errors = form.querySelectorAll('.field-error');
    errors.forEach(error => error.remove());
    
    const inputs = form.querySelectorAll('input');
    inputs.forEach(input => {
        input.style.borderColor = '#e1e1e1';
    });
}

// Selección de candidatos
function initCandidateSelection() {
    const candidateCards = document.querySelectorAll('.candidato-card');
    const voteForm = document.getElementById('voteForm');
    
    candidateCards.forEach(card => {
        card.addEventListener('click', function() {
            // Remover selección previa
            candidateCards.forEach(c => c.classList.remove('selected'));
            
            // Seleccionar candidato actual
            this.classList.add('selected');
            
            // Actualizar input hidden
            const candidatoId = this.dataset.candidatoId;
            let hiddenInput = voteForm.querySelector('input[name="candidato_id"]');
            
            if (!hiddenInput) {
                hiddenInput = document.createElement('input');
                hiddenInput.type = 'hidden';
                hiddenInput.name = 'candidato_id';
                voteForm.appendChild(hiddenInput);
            }
            
            hiddenInput.value = candidatoId;
            
            // Habilitar botón de votar
            const voteButton = document.getElementById('voteButton');
            if (voteButton) {
                voteButton.disabled = false;
                voteButton.classList.remove('btn-secondary');
                voteButton.classList.add('btn-primary');
            }
        });
    });
}

// Confirmación de voto
function confirmVote() {
    const selectedCandidate = document.querySelector('.candidato-card.selected');
    if (!selectedCandidate) {
        alert('Por favor selecciona un candidato');
        return false;
    }
    
    const candidateName = selectedCandidate.querySelector('.candidato-name').textContent;
    return confirm(`¿Estás seguro de votar por ${candidateName}?\n\nEsta acción no se puede deshacer.`);
}

// Gráficos del dashboard
function initDashboardCharts() {
    const chartCanvas = document.getElementById('votesChart');
    if (!chartCanvas) return;
    
    // Obtener datos de votos
    fetch('../admin/get_votes_data.php')
        .then(response => response.json())
        .then(data => {
            createVotesChart(data);
        })
        .catch(error => {
            console.error('Error cargando datos de votos:', error);
        });
}

// Crear gráfico de votos
function createVotesChart(data) {
    const canvas = document.getElementById('votesChart');
    const ctx = canvas.getContext('2d');
    
    // Configurar datos del gráfico
    const labels = data.map(item => item.nombre);
    const votes = data.map(item => item.votos);
    const colors = generateColors(data.length);
    
    // Crear gráfico de barras
    drawBarChart(ctx, labels, votes, colors);
}

// Generar colores para el gráfico
function generateColors(count) {
    const colors = [];
    const baseColors = [
        '#667eea', '#764ba2', '#4facfe', '#00f2fe',
        '#f093fb', '#f5576c', '#4ecdc4', '#44a08d'
    ];
    
    for (let i = 0; i < count; i++) {
        colors.push(baseColors[i % baseColors.length]);
    }
    
    return colors;
}

// Dibujar gráfico de barras simple
function drawBarChart(ctx, labels, data, colors) {
    const canvas = ctx.canvas;
    const width = canvas.width;
    const height = canvas.height;
    const maxValue = Math.max(...data) || 1;
    const barWidth = width / labels.length - 20;
    const barMaxHeight = height - 100;
    
    // Limpiar canvas
    ctx.clearRect(0, 0, width, height);
    
    // Dibujar barras
    labels.forEach((label, index) => {
        const barHeight = (data[index] / maxValue) * barMaxHeight;
        const x = index * (barWidth + 20) + 10;
        const y = height - barHeight - 50;
        
        // Dibujar barra
        ctx.fillStyle = colors[index];
        ctx.fillRect(x, y, barWidth, barHeight);
        
        // Dibujar etiqueta
        ctx.fillStyle = '#333';
        ctx.font = '12px Arial';
        ctx.textAlign = 'center';
        ctx.fillText(label, x + barWidth/2, height - 30);
        
        // Dibujar valor
        ctx.fillText(data[index], x + barWidth/2, y - 10);
    });
}

// Gestión de usuarios (Admin)
function initUserManagement() {
    // Eliminar usuario
    const deleteButtons = document.querySelectorAll('.delete-user');
    deleteButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            
            const userId = this.dataset.userId;
            const userName = this.dataset.userName;
            
            if (confirm(`¿Estás seguro de eliminar al usuario ${userName}?`)) {
                deleteUser(userId);
            }
        });
    });
    
    // Resetear voto
    const resetButtons = document.querySelectorAll('.reset-vote');
    resetButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            
            const userId = this.dataset.userId;
            const userName = this.dataset.userName;
            
            if (confirm(`¿Resetear el voto de ${userName}?`)) {
                resetUserVote(userId);
            }
        });
    });
}

// Eliminar usuario
function deleteUser(userId) {
    fetch('../admin/delete_user.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ user_id: userId })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showAlert('Usuario eliminado correctamente', 'success');
            setTimeout(() => {
                location.reload();
            }, 1500);
        } else {
            showAlert('Error al eliminar usuario: ' + data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showAlert('Error de conexión', 'error');
    });
}

// Resetear voto de usuario
function resetUserVote(userId) {
    fetch('../admin/reset_vote.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ user_id: userId })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showAlert('Voto reseteado correctamente', 'success');
            setTimeout(() => {
                location.reload();
            }, 1500);
        } else {
            showAlert('Error al resetear voto: ' + data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showAlert('Error de conexión', 'error');
    });
}

// Gestión de candidatos
function initCandidateManagement() {
    // Eliminar candidato
    const deleteCandidateButtons = document.querySelectorAll('.delete-candidate');
    deleteCandidateButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            
            const candidateId = this.dataset.candidateId;
            const candidateName = this.dataset.candidateName;
            
            if (confirm(`¿Estás seguro de eliminar al candidato ${candidateName}?`)) {
                deleteCandidate(candidateId);
            }
        });
    });
    
    // Editar candidato
    const editCandidateButtons = document.querySelectorAll('.edit-candidate');
    editCandidateButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            
            const candidateId = this.dataset.candidateId;
            const candidateName = this.dataset.candidateName;
            const candidateParty = this.dataset.candidateParty;
            
            openEditCandidateModal(candidateId, candidateName, candidateParty);
        });
    });
}

// Eliminar candidato
function deleteCandidate(candidateId) {
    fetch('../admin/delete_candidate.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ candidate_id: candidateId })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showAlert('Candidato eliminado correctamente', 'success');
            setTimeout(() => {
                location.reload();
            }, 1500);
        } else {
            showAlert('Error al eliminar candidato: ' + data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showAlert('Error de conexión', 'error');
    });
}

// Mostrar alertas
function showAlert(message, type = 'info') {
    // Remover alertas existentes
    const existingAlerts = document.querySelectorAll('.alert-popup');
    existingAlerts.forEach(alert => alert.remove());
    
    // Crear nueva alerta
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type} alert-popup`;
    alertDiv.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        z-index: 1000;
        min-width: 300px;
        padding: 15px 20px;
        border-radius: 8px;
        box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        font-weight: 500;
        animation: slideIn 0.3s ease;
    `;
    
    alertDiv.textContent = message;
    
    // Agregar al DOM
    document.body.appendChild(alertDiv);
    
    // Auto-remover después de 5 segundos
    setTimeout(() => {
        alertDiv.style.animation = 'slideOut 0.3s ease';
        setTimeout(() => {
            if (alertDiv.parentNode) {
                alertDiv.remove();
            }
        }, 300);
    }, 5000);
}

// Animaciones de entrada
function animateElements() {
    const elements = document.querySelectorAll('.card, .stat-card, .candidato-card');
    
    elements.forEach((element, index) => {
        element.style.opacity = '0';
        element.style.transform = 'translateY(30px)';
        
        setTimeout(() => {
            element.style.transition = 'all 0.6s ease';
            element.style.opacity = '1';
            element.style.transform = 'translateY(0)';
        }, index * 100);
    });
}

// Búsqueda en tiempo real
function initLiveSearch() {
    const searchInput = document.getElementById('searchInput');
    if (!searchInput) return;
    
    searchInput.addEventListener('input', function() {
        const searchTerm = this.value.toLowerCase();
        const rows = document.querySelectorAll('.searchable-row');
        
        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            if (text.includes(searchTerm)) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    });
}

// Modal para editar candidato
function openEditCandidateModal(id, name, party) {
    // Crear modal si no existe
    let modal = document.getElementById('editCandidateModal');
    if (!modal) {
        modal = createEditCandidateModal();
        document.body.appendChild(modal);
    }
    
    // Llenar datos
    document.getElementById('editCandidateId').value = id;
    document.getElementById('editCandidateName').value = name;
    document.getElementById('editCandidateParty').value = party;
    
    // Mostrar modal
    modal.style.display = 'flex';
}

// Crear modal de edición
function createEditCandidateModal() {
    const modal = document.createElement('div');
    modal.id = 'editCandidateModal';
    modal.style.cssText = `
        display: none;
        position: fixed;
        z-index: 1000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0,0,0,0.5);
        justify-content: center;
        align-items: center;
    `;
    
    modal.innerHTML = `
        <div class="card" style="max-width: 500px; margin: 0;">
            <h3>Editar Candidato</h3>
            <form id="editCandidateForm">
                <input type="hidden" id="editCandidateId">
                <div class="form-group">
                    <label>Nombre:</label>
                    <input type="text" id="editCandidateName" required>
                </div>
                <div class="form-group">
                    <label>Partido:</label>
                    <input type="text" id="editCandidateParty" required>
                </div>
                <div class="form-group">
                    <button type="submit" class="btn btn-primary">Guardar Cambios</button>
                    <button type="button" class="btn btn-secondary" onclick="closeEditModal()">Cancelar</button>
                </div>
            </form>
        </div>
    `;
    
    // Manejar envío del formulario
    modal.querySelector('#editCandidateForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = {
            id: document.getElementById('editCandidateId').value,
            nombre: document.getElementById('editCandidateName').value,
            partido: document.getElementById('editCandidateParty').value
        };
        
        updateCandidate(formData);
    });
    
    return modal;
}

// Cerrar modal de edición
function closeEditModal() {
    const modal = document.getElementById('editCandidateModal');
    if (modal) {
        modal.style.display = 'none';
    }
}

// Actualizar candidato
function updateCandidate(data) {
    fetch('../admin/update_candidate.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(data)
    })
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            showAlert('Candidato actualizado correctamente', 'success');
            closeEditModal();
            setTimeout(() => {
                location.reload();
            }, 1500);
        } else {
            showAlert('Error al actualizar candidato: ' + result.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showAlert('Error de conexión', 'error');
    });
}

// Exportar datos
function exportData(type) {
    const url = `../admin/export_data.php?type=${type}`;
    window.open(url, '_blank');
}

// Actualizar estadísticas en tiempo real
function updateDashboardStats() {
    fetch('../admin/get_stats.php')
        .then(response => response.json())
        .then(data => {
            // Actualizar números en las tarjetas de estadísticas
            const totalUsersElement = document.getElementById('totalUsers');
            const totalVotesElement = document.getElementById('totalVotes');
            const totalCandidatesElement = document.getElementById('totalCandidates');
            const participationElement = document.getElementById('participation');
            
            if (totalUsersElement) totalUsersElement.textContent = data.total_users;
            if (totalVotesElement) totalVotesElement.textContent = data.total_votes;
            if (totalCandidatesElement) totalCandidatesElement.textContent = data.total_candidates;
            if (participationElement) participationElement.textContent = data.participation + '%';
        })
        .catch(error => {
            console.error('Error actualizando estadísticas:', error);
        });
}

// Auto-actualizar estadísticas cada 30 segundos
setInterval(updateDashboardStats, 30000);

// Confirmar acciones destructivas
function confirmAction(message) {
    return confirm(message + '\n\n¿Estás seguro de continuar?');
}

// Formatear números
function formatNumber(num) {
    return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",");
}

// Validar archivo de imagen
function validateImageFile(file) {
    const allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
    const maxSize = 2 * 1024 * 1024; // 2MB
    
    if (!allowedTypes.includes(file.type)) {
        showAlert('Solo se permiten archivos JPG, PNG o GIF', 'error');
        return false;
    }
    
    if (file.size > maxSize) {
        showAlert('El archivo no debe superar los 2MB', 'error');
        return false;
    }
    
    return true;
}

// Previsualizar imagen
function previewImage(input, previewId) {
    const file = input.files[0];
    
    if (file && validateImageFile(file)) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const preview = document.getElementById(previewId);
            if (preview) {
                preview.src = e.target.result;
                preview.style.display = 'block';
            }
        };
        reader.readAsDataURL(file);
    }
}

// Agregar estilos CSS dinámicamente para animaciones
const style = document.createElement('style');
style.textContent = `
    @keyframes slideIn {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
    
    @keyframes slideOut {
        from {
            transform: translateX(0);
            opacity: 1;
        }
        to {
            transform: translateX(100%);
            opacity: 0;
        }
    }
`;
document.head.appendChild(style);

// Función de utilidad para debug
function debug(message, data = null) {
    if (window.DEBUG) {
        console.log(`[Sistema Votación] ${message}`, data);
    }
}