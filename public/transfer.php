<?php
include '../config.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = '';

// Obtener usuarios para seleccionar destinatario
$usuarios = $conn->query("SELECT id, nombres, apellidos FROM usuarios WHERE id != $user_id");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $destinatario = $_POST['destinatario'];
    $monto = $_POST['monto'];

    $remitente = $conn->query("SELECT * FROM usuarios WHERE id=$user_id")->fetch_assoc();

    if ($remitente['saldo'] < $monto) {
        $message = "Saldo insuficiente.";
    } else {
        $conn->begin_transaction();
        try {
            $conn->query("UPDATE usuarios SET saldo = saldo - $monto WHERE id=$user_id");
            $conn->query("UPDATE usuarios SET saldo = saldo + $monto WHERE id=$destinatario");
            $conn->query("INSERT INTO transferencias (remitente_id, destinatario_id, monto, fecha) 
                          VALUES ($user_id, $destinatario, $monto, NOW())");
            $conn->commit();
            $message = "Transferencia realizada con éxito.";
        } catch (Exception $e) {
            $conn->rollback();
            $message = "Error en la transferencia.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Transferencias</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="container mt-5">
    <h2>Bienvenido <?= $_SESSION['nombres'] ?></h2>
    <?php if ($message): ?>
        <div class="alert alert-info"><?= $message ?></div>
    <?php endif; ?>
    <form method="POST" action="./transfer.php">
        <div class="mb-3">
            <label>Destinatario</label>
            <select name="destinatario" class="form-control" required>
                <?php while ($row = $usuarios->fetch_assoc()): ?>
                    <option value="<?= $row['id'] ?>"><?= $row['nombres'] . ' ' . $row['apellidos'] ?></option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="mb-3">
            <label>Monto</label>
            <input type="number" name="monto" class="form-control" required>
        </div>
        <button type="submit" class="btn btn-success">Transferir</button>
        <a href="logout.php" class="btn btn-danger">Cerrar Sesión</a>
    </form>
</body>
</html>