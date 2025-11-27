<?php
session_start();
require_once 'config/db.php';

// Seguridad: Solo admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: index.php');
    exit;
}

// Lógica para crear usuario
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_user = trim($_POST['username']);
    $new_pass = trim($_POST['password']);
    $role = 'user'; // Por defecto usuario normal

    if($new_user && $new_pass) {
        // Hash seguro
        $hashed = password_hash($new_pass, PASSWORD_DEFAULT);
        
        try {
            $stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
            $stmt->execute([$new_user, $hashed, $role]);
            $message = "<div style='color:green'>Usuario creado exitosamente.</div>";
        } catch (PDOException $e) {
            $message = "<div style='color:red'>Error: El usuario ya existe.</div>";
        }
    }
}

// Obtener lista de usuarios
$users = $pdo->query("SELECT * FROM users ORDER BY id DESC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Admin Usuarios</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .admin-container { max-width: 800px; margin: 40px auto; background: white; padding: 20px; border-radius: 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 10px; border-bottom: 1px solid #eee; text-align: left; }
        .form-group { margin-bottom: 10px; }
        input { padding: 8px; width: 200px; }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="logo">Trello Admin</div>
        <div><a href="index.php" style="color:white">Volver al Tablero</a></div>
    </nav>

    <div class="admin-container">
        <h2>Crear Nuevo Usuario</h2>
        <?php echo $message; ?>
        
        <form method="POST">
            <div class="form-group">
                <label>Usuario:</label>
                <input type="text" name="username" required>
            </div>
            <div class="form-group">
                <label>Contraseña:</label>
                <input type="text" name="password" required>
            </div>
            <button type="submit" class="btn-primary">Crear Usuario</button>
        </form>

        <h3>Usuarios Existentes</h3>
        <table>
            <thead><tr><th>ID</th><th>Usuario</th><th>Rol</th></tr></thead>
            <tbody>
                <?php foreach($users as $u): ?>
                <tr>
                    <td><?php echo $u['id']; ?></td>
                    <td><?php echo htmlspecialchars($u['username']); ?></td>
                    <td><?php echo $u['role']; ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</body>
</html>