<?php
session_start();

// Si el usuario ya está logueado, redirigir al dashboard
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

// Variables para mensajes
$message = '';
$message_type = 'danger';

// Procesar formulario si se envió
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Obtener y limpiar datos del formulario
    $doc = $_POST['doc'];
    $nombres = $_POST['nombres'];
    $apellidos = $_POST['apellidos'];
    $telefono = $_POST['telefono'];
    $clave = $_POST ['clave'];
    $confirmar_clave = $_POST['confirmar_clave'];
    $saldo = floatval($_POST['saldo']);
    
    $errores = [];

    // Validaciones
    if (empty($codigo)) $errores[] = "El código único es obligatorio";
    if (empty($nombres)) $errores[] = "Los nombres son obligatorios";
    if (empty($apellidos)) $errores[] = "Los apellidos son obligatorios";
    if (empty($telefono)) $errores[] = "El teléfono es obligatorio";
    if (empty($clave)) $errores[] = "La contraseña es obligatoria";

    if (validar_telefono($telefono)) {
         $telefono = preg_replace('/[^0-9]/', '', $telefono);
        $errores[] = "El teléfono debe tener 10 dígitos y empezar con 3";
        
    }

    if (strlen($clave) != 8) {
        $errores[] = "La contraseña debe tener exactamente 8 caracteres";
    }

    if ($clave !== $confirmar_clave) {
        $errores[] = "Las contraseñas no coinciden";
    }

    if ($saldo < 1000000) {
        $errores[] = "El saldo inicial debe ser mayor a $1,000,000";
    }

    if (strlen($codigo) < 3) {
        $errores[] = "El código único debe tener al menos 3 caracteres";
    }

    // Verificar duplicados si no hay errores
    if (empty($errores)) {
        $stmt = $conn->prepare("SELECT id FROM usuarios WHERE codigo = ?");
        $stmt->bind_param("s", $codigo);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $errores[] = "El código único ya está en uso";
        }
        $stmt->close();

        $stmt = $conn->prepare("SELECT id FROM usuarios WHERE telefono = ?");
        $stmt->bind_param("s", $telefono);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $errores[] = "El número de teléfono ya está registrado";
        }
        $stmt->close();
    }

    // Insertar usuario
    if (empty($errores)) {
        $clave_hash = password_hash($clave, PASSWORD_DEFAULT);

        $stmt = $conn->prepare("INSERT INTO usuarios (codigo, nombres, apellidos, telefono, clave, saldo) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssd", $codigo, $nombres, $apellidos, $telefono, $clave_hash, $saldo);

        if ($stmt->execute()) {
            $message = "¡Registro exitoso! Ya puedes iniciar sesión con tu cuenta.";
            $message_type = 'success';
            $codigo = $nombres = $apellidos = $telefono = '';
            $saldo = 0;
        } else {
            $errores[] = "Error al crear la cuenta. Inténtalo nuevamente.";
        }
        $stmt->close();
    }

    if (!empty($errores)) {
        $message = implode("<br>", $errores);
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Registro - Billetera Digital</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>
<div class="container">
  <div class="row justify-content-center">
    <div class="col-lg-8">
      <div class="register-container">
        <div class="text-center mb-4">
          <i class="bi bi-person-plus-fill text-success" style="font-size: 3rem;"></i>
          <h2 class="mt-2 text-success">Crear Nueva Cuenta</h2>
          <p class="text-muted">Completa el formulario para registrarte</p>
        </div>

        <?php if ($message): ?>
          <div class="alert alert-<?= $message_type ?> alert-dismissible fade show" role="alert">
            <?php if ($message_type == 'success'): ?>
              <i class="bi bi-check-circle-fill me-2"></i>
            <?php else: ?>
              <i class="bi bi-exclamation-triangle-fill me-2"></i>
            <?php endif; ?>
            <?= $message ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
          </div>
        <?php endif; ?>

        <!-- Formulario -->
        <form method="POST" action="register.php" id="registerForm">
          <div class="row">
            <div class="col-md-6 mb-3">
              <label for="codigo" class="form-label"><i class="bi bi-key me-1"></i>doc</label>
              <input type="text" id="doc" name="doc" class="form-control" placeholder=""
                     value="<?= isset($doc) ? htmlspecialchars($doc) : '' ?>" required>
              
            </div>
            <div class="col-md-6 mb-3">
              <label for="telefono" class="form-label"><i class="bi bi-telephone me-1"></i>Teléfono</label>
              <input type="text" id="telefono" name="telefono" class="form-control" placeholder=""
                     maxlength="10" pattern="3[0-9]{9}"
                     value="<?= isset($telefono) ? htmlspecialchars($telefono) : '' ?>" required>
              
            </div>
          </div>

          <div class="row">
            <div class="col-md-6 mb-3">
              <label for="nombres" class="form-label"><i class="bi bi-person me-1"></i>Nombres</label>
              <input type="text" id="nombres" name="nombres" class="form-control" placeholder=""
                     value="<?= isset($nombres) ? htmlspecialchars($nombres) : '' ?>" required>
            </div>
            <div class="col-md-6 mb-3">
              <label for="apellidos" class="form-label"><i class="bi bi-person me-1"></i>Apellidos</label>
              <input type="text" id="apellidos" name="apellidos" class="form-control" placeholder=""
                     value="<?= isset($apellidos) ? htmlspecialchars($apellidos) : '' ?>" required>
            </div>
          </div>

          <div class="row">
            <div class="col-md-6 mb-3">
              <label for="clave" class="form-label"><i class="bi bi-lock me-1"></i>Contraseña</label>
              <input type="password" id="clave" name="clave" class="form-control" placeholder="Ingresa tu contraseña"
                     minlength="8" maxlength="8" required>

            </div>
            <div class="col-md-6 mb-3">
              <label for="confirmar_clave" class="form-label"><i class="bi bi-lock-fill me-1"></i>Confirmar Contraseña</label>
              <input type="password" id="confirmar_clave" name="confirmar_clave" class="form-control"
                     placeholder="Repite la contraseña" minlength="8" maxlength="8" required>
              <div id="password-match" class="form-text"></div>
            </div>
          </div>

          <div class="mb-4">
            <label for="saldo" class="form-label"><i class="bi bi-cash-stack me-1"></i>Saldo Inicial</label>
            <div class="input-group">
              <span class="input-group-text">$</span>
              <input type="number" id="saldo" name="saldo" class="form-control" placeholder="1000000"
                     min="1000000" step="1000" value="<?= isset($saldo) && $saldo > 0 ? $saldo : '' ?>" required>
            </div>
          </div>

          <div class="row">
            <div class="col-md-6 mb-2">
              <div class="d-grid">
                <button type="submit" class="btn btn-success btn-lg"><i class="bi bi-person-check me-2"></i>registrarse</button>
              </div>
            </div>
            <div class="col-md-6 mb-2">
              <div class="d-grid">
                <a href="login.php" class="btn btn-outline-primary btn-lg"><i class="bi bi-arrow-left me-2"></i>Volver al Login</a>
              </div>
            </div>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
  // Validar teléfono
  document.getElementById('telefono').addEventListener('input', function() {
    this.value = this.value.replace(/[^0-9]/g, '');
    if (this.value.length > 0 && !this.value.startsWith('3')) {
      this.setCustomValidity('El teléfono debe empezar con 3');
    } else {
      this.setCustomValidity('');
    }
  });

  // Validar contraseñas
  function validarContraseñas() {
    const clave = document.getElementById('clave').value;
    const confirmar = document.getElementById('confirmar_clave').value;
    const mensaje = document.getElementById('password-match');
    if (confirmar.length > 0) {
      if (clave === confirmar) {
        mensaje.textContent = '✓ Las contraseñas coinciden';
        mensaje.className = 'form-text text-success';
        document.getElementById('confirmar_clave').setCustomValidity('');
      } else {
        mensaje.textContent = '✗ Las contraseñas no coinciden';
        mensaje.className = 'form-text text-danger';
        document.getElementById('confirmar_clave').setCustomValidity('Las contraseñas no coinciden');
      }
    } else {
      mensaje.textContent = '';
    }
  }
  document.getElementById('clave').addEventListener('input', validarContraseñas);
  document.getElementById('confirmar_clave').addEventListener('input', validarContraseñas);
</script>
</body>
</html>
