<?php
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit; }
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | TrelloClone</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@2.5.0/fonts/remixicon.css" rel="stylesheet">
</head>
<body>

    <nav class="navbar">
        <div class="logo"><i class="ri-layout-masonry-fill"></i> TrelloClone</div>
        <div class="user-menu">
            Hola, <?php echo htmlspecialchars($_SESSION['username']); ?> 
            <?php if($_SESSION['role'] === 'admin'): ?>
                | <a href="admin_users.php" style="color:white; font-weight:bold;">Usuarios</a>
            <?php endif; ?>
            | <a href="logout.php" style="color:white;">Salir</a>
        </div>
    </nav>

    <div class="container">
        <h2><i class="ri-user-line"></i> Mis Tableros</h2>
        
        <div class="boards-container" id="boardsList">
            <div class="board-card create-board" onclick="createNewBoard()">
                <i class="ri-add-line"></i> Crear nuevo tablero
            </div>
        </div>
    </div>

    <div id="modal" class="modal hidden">
        <div class="modal-content">
            <h3>Nuevo Tablero</h3>
            <input type="text" id="newBoardTitle" placeholder="Título del tablero...">
            <div class="modal-actions">
                <button onclick="closeModal()">Cancelar</button>
                <button class="btn-primary" onclick="submitBoard()">Crear</button>
            </div>
        </div>
    </div>

    <script src="assets/js/app.js"></script>
    <script>
        // Lógica inline simple para el dashboard (app.js puede contener solo esto)
        document.addEventListener('DOMContentLoaded', loadBoards);

        function loadBoards() {
            const formData = new FormData();
            formData.append('action', 'get_boards');
            fetch('api/router.php', { method: 'POST', body: formData })
            .then(r => r.json())
            .then(data => {
                const container = document.getElementById('boardsList');
                const createBtn = document.querySelector('.create-board');
                container.innerHTML = '';
                data.forEach(board => {
                    const div = document.createElement('div');
                    div.className = 'board-card';
                    div.textContent = board.title;
                    div.style.backgroundColor = board.bg_color || '#0079bf';
                    div.onclick = () => window.location.href = `board.php?id=${board.id}`;
                    container.appendChild(div);
                });
                container.appendChild(createBtn);
            });
        }
        function createNewBoard() { document.getElementById('modal').classList.remove('hidden'); }
        function closeModal() { document.getElementById('modal').classList.add('hidden'); }
        function submitBoard() {
            const title = document.getElementById('newBoardTitle').value;
            if(!title) return;
            const formData = new FormData();
            formData.append('action', 'create_board');
            formData.append('title', title);
            fetch('api/router.php', { method: 'POST', body: formData })
            .then(r => r.json())
            .then(data => {
                if(data.status === 'success') { closeModal(); loadBoards(); }
            });
        }
    </script>
</body>
</html>