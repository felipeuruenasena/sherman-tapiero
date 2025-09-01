<?php

// Iniciar sesión
session_start();

// Si el usuario ya está logueado, redirigir al dashboard
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

// Variable para mostrar mensajes al usuario
$message = '';
$message_type = 'danger'; // Tipo de mensaje (success, danger, info)

// Verificar si se envió el formulario
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Obtener y limpiar datos del formulario
    $telefono = limpiar_dato($_POST['telefono']);
    $clave = $_POST['clave'];
    
    // Validar que los campos no estén vacíos
    if (empty($telefono) || empty($clave)) {
        $message = "Por favor complete todos los campos.";
    } else {
        // Buscar usuario por teléfono usando consulta preparada (más seguro)
        $stmt = $conn->prepare("SELECT * FROM usuarios WHERE telefono = ? AND activo = TRUE");
        $stmt->bind_param("s", $telefono);
        $stmt->execute();
        $result = $stmt->get_result();
        
        // Verificar si el usuario existe
        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            
            // Verificar la contraseña
            if (password_verify($clave, $user['clave'])) {
                // Contraseña correcta, crear sesión
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['nombres'] = $user['nombres'];
                $_SESSION['apellidos'] = $user['apellidos'];
                $_SESSION['codigo'] = $user['codigo'];
                
                // Redirigir al dashboard
                header("Location: dashboard.php");
                exit();
            } else {
                $message = "Contraseña incorrecta.";
            }
        } else {
            $message = "Usuario no encontrado o cuenta desactivada.";
        }
        
        // Cerrar statement
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión - Billetera Digital</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="login-container">
                    <!-- Título del sistema -->
                    <div class="text-center mb-4">
                        <i class="bi bi-wallet2 text-primary" style="font-size: 3rem;"></i>
                        <h2 class="mt-2 text-primary">Billetera Digital</h2>
                        <p class="text-muted">Inicia sesión para continuar</p>
                    </div>
                    
                    <!-- Mostrar mensajes de error o éxito -->
                    <?php if ($message): ?>
                        <div class="alert alert-<?= $message_type ?> alert-dismissible fade show" role="alert">
                            <i class="bi bi-exclamation-triangle-fill me-2"></i>
                            <?= htmlspecialchars($message) ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Formulario de login -->
                    <form method="POST" action="login.php">
                        <!-- Campo de teléfono -->
                        <div class="mb-3">
                            <label for="telefono" class="form-label">
                                <i class="bi bi-telephone me-1"></i>Número de Teléfono
                            </label>
                            <input type="text" 
                                   id="telefono" 
                                   name="telefono" 
                                   class="form-control" 
                                   placeholder="Ej: 3001234567"
                                   maxlength="10"
                                   pattern="[0-9]{10}"
                                   required>
                            <div class="form-text">Ingresa tu número de teléfono de 10 dígitos</div>
                        </div>
                        
                        <!-- Campo de contraseña -->
                        <div class="mb-3">
                            <label for="clave" class="form-label">
                                <i class="bi bi-lock me-1"></i>Contraseña
                            </label>
                            <input type="password" 
                                   id="clave" 
                                   name="clave" 
                                   class="form-control" 
                                   placeholder="Ingresa tu contraseña"
                                   minlength="8"
                                   maxlength="8"
                                   required>
                        </div>
                        
                        <!-- Botón de envío -->
                        <div class="d-grid mb-3">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="bi bi-box-arrow-in-right me-2"></i>Iniciar Sesión
                            </button>
                        </div>
                        
                        <!-- Enlace para registrarse -->
                        <div class="text-center">
                            <p class="mb-0">¿No tienes cuenta?</p>
                            <a href="register.php" class="text-decoration-none">
                                <i class="bi bi-person-plus me-1"></i>Regístrate aquí
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Script para validación básica -->
    <script>
        // Validar formato de teléfono en tiempo real
        document.getElementById('telefono').addEventListener('input', function(e) {
            // Solo permitir números
            this.value = this.value.replace(/[^0-9]/g, '');
            
            // Validar que empiece con 3 si tiene al menos 1 dígito
            if (this.value.length > 0 && !this.value.startsWith('3')) {
                this.setCustomValidity('El teléfono debe empezar con 3');
            } else {
                this.setCustomValidity('');
            }
        });
    </script>
</body>
</html>