<?php session_start();
if(isset($_SESSION['user_id'])) { header('Location: index.php'); exit; }
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | TrelloClone</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body { display: flex; justify-content: center; align-items: center; height: 100vh; background: #f9fafc; }
        .login-card { background: white; padding: 40px; border-radius: 3px; box-shadow: 0 1px 3px rgba(0,0,0,0.12); width: 300px; text-align: center; }
        .login-card h2 { color: #5e6c84; margin-bottom: 20px; }
        .login-card input { width: 100%; padding: 10px; margin-bottom: 15px; border: 1px solid #dfe1e6; border-radius: 3px; box-sizing: border-box;}
        .btn-login { width: 100%; background: #5aac44; color: white; padding: 10px; border: none; font-weight: bold; cursor: pointer; border-radius: 3px;}
        .btn-login:hover { background: #61bd4f; }
        .error-msg { color: red; font-size: 12px; display: none; margin-bottom: 10px; }
    </style>
</head>
<body>
    <div class="login-card">
        <h2>Iniciar Sesión</h2>
        <div id="errorMsg" class="error-msg">Credenciales incorrectas</div>
        <form id="loginForm">
            <input type="text" id="username" placeholder="Usuario" required>
            <input type="password" id="password" placeholder="Contraseña" required>
            <button type="submit" class="btn-login">Entrar</button>
        </form>
    </div>

    <script>
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData();
            formData.append('action', 'login');
            formData.append('username', document.getElementById('username').value);
            formData.append('password', document.getElementById('password').value);

            fetch('api/router.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if(data.status === 'success') {
                    window.location.href = 'index.php';
                } else {
                    document.getElementById('errorMsg').style.display = 'block';
                }
            });
        });
    </script>
</body>
</html>