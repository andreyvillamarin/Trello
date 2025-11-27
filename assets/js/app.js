// assets/js/app.js

document.addEventListener('DOMContentLoaded', () => {
    loadBoards();
});

function loadBoards() {
    const formData = new FormData();
    formData.append('action', 'get_boards');

    fetch('api/router.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        const container = document.getElementById('boardsList');
        // Limpiamos todo menos el botón de crear
        const createBtn = document.querySelector('.create-board');
        container.innerHTML = '';
        
        data.forEach(board => {
            const div = document.createElement('div');
            div.className = 'board-card';
            div.textContent = board.title;
            // En un sistema real, esto redirigiría a board.php?id=...
            div.onclick = () => alert('Ir al tablero: ' + board.title);
            container.appendChild(div);
        });
        container.appendChild(createBtn);
    });
}

// Funciones del Modal
function createNewBoard() {
    document.getElementById('modal').classList.remove('hidden');
}

function closeModal() {
    document.getElementById('modal').classList.add('hidden');
}

function submitBoard() {
    const title = document.getElementById('newBoardTitle').value;
    if (!title) return;

    const formData = new FormData();
    formData.append('action', 'create_board');
    formData.append('title', title);

    fetch('api/router.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if(data.status === 'success') {
            closeModal();
            document.getElementById('newBoardTitle').value = '';
            loadBoards();
        }
    });
}