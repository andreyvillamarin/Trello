// assets/js/board.js
const boardId = document.getElementById('listsContainer').dataset.boardId;
let isDragging = false; 
let lastBoardDataJSON = ''; 
let pollingInterval = null;
let currentCardId = null;
let modalPollingInterval = null;

document.addEventListener('DOMContentLoaded', () => {
    loadBoardData(true);
    startPolling();
});

// --- POLLING & DATA LOADING ---
function startPolling() {
    pollingInterval = setInterval(() => {
        loadBoardData(false);
    }, 4000);
}

function loadBoardData(forceRender = false) {
    if (isDragging) return;
    const activeTag = document.activeElement.tagName;
    if (activeTag === 'INPUT' || activeTag === 'TEXTAREA') return;

    const formData = new FormData();
    formData.append('action', 'get_board_data');
    formData.append('board_id', boardId);

    fetch('api/router.php', { method: 'POST', body: formData })
    .then(res => res.json())
    .then(response => {
        const newJSON = JSON.stringify(response.lists);
        if (lastBoardDataJSON !== newJSON || forceRender) {
            lastBoardDataJSON = newJSON;
            renderLists(response.lists);
        }
        if(response.board && response.board.bg_color) {
             document.querySelector('.board-canvas').style.backgroundColor = response.board.bg_color;
        }
    })
    .catch(err => console.error("Error polling", err));
}

function renderLists(lists) {
    const container = document.getElementById('listsContainer');
    container.innerHTML = '';

    lists.forEach(list => {
        const listEl = document.createElement('div');
        listEl.className = 'list';
        listEl.dataset.listId = list.id;
        
        listEl.innerHTML = `
            <div class="list-header">${list.title}</div>
            <div class="list-cards" id="list-${list.id}">
                ${list.cards.map(card => `
                    <div class="card" data-card-id="${card.id}" onclick="openCardModal(${card.id}, '${list.title}')">
                        <div class="card-labels">
                           ${card.labels.map(color => `<div class="card-label" style="background-color: ${color}"></div>`).join('')}
                        </div>
                        ${card.title}
                        ${card.description ? '<i class="ri-align-left" style="float:right; color:#888; font-size:12px"></i>' : ''}
                    </div>
                `).join('')}
            </div>
            <div class="list-footer">
                <div class="add-card-btn" onclick="openCardForm(${list.id})"><i class="ri-add-line"></i> Añadir tarjeta</div>
            </div>
        `;
        container.appendChild(listEl);
        initSortable(document.getElementById(`list-${list.id}`), list.id);
    });
}

function initSortable(el, listId) {
    new Sortable(el, {
        group: 'shared',
        animation: 150,
        ghostClass: 'sortable-ghost',
        onStart: function() { isDragging = true; },
        onEnd: function (evt) {
            isDragging = false;
            const newListId = evt.to.closest('.list').dataset.listId;
            const newOrder = Array.from(evt.to.children).map(card => card.dataset.cardId);
            saveCardOrder(newListId, newOrder);
            loadBoardData(true); 
        }
    });
}

function saveCardOrder(listId, orderArray) {
    const formData = new FormData();
    formData.append('action', 'update_card_order');
    formData.append('list_id', listId);
    orderArray.forEach((id, index) => { formData.append(`order[${index}]`, id); });
    fetch('api/router.php', { method: 'POST', body: formData });
}

// --- MODAL & DETAILS ---
const originalOpenCardModal = typeof openCardModal !== 'undefined' ? openCardModal : null;
openCardModal = function(cardId, listName) {
    currentCardId = cardId;
    const modal = document.getElementById('cardModal');
    document.getElementById('modalListName').textContent = listName;
    document.getElementById('newCommentInput').value = '';

    const formData = new FormData();
    formData.append('action', 'get_card_details');
    formData.append('card_id', cardId);

    fetch('api/router.php', { method: 'POST', body: formData })
    .then(res => res.json())
    .then(response => {
        if(response.status === 'success') {
            const card = response.data;
            document.getElementById('cardTitleInput').value = card.title;
            document.getElementById('cardDescriptionInput').value = card.description || '';
            modal.classList.remove('hidden');
            
            loadChecklists();
            loadComments();
            
            if(modalPollingInterval) clearInterval(modalPollingInterval);
            modalPollingInterval = setInterval(() => {
                if(!document.getElementById('cardModal').classList.contains('hidden')) {
                    refreshModalData();
                }
            }, 5000);
        }
    });
}

function closeCardModal() {
    document.getElementById('cardModal').classList.add('hidden');
    currentCardId = null;
    if(modalPollingInterval) clearInterval(modalPollingInterval);
}

function refreshModalData() {
    if(document.activeElement !== document.getElementById('newCommentInput')) loadComments();
    if(document.activeElement.tagName !== 'INPUT') loadChecklists();
}

function saveCardDetails() {
    if(!currentCardId) return;
    const formData = new FormData();
    formData.append('action', 'update_card_details');
    formData.append('card_id', currentCardId);
    formData.append('title', document.getElementById('cardTitleInput').value);
    formData.append('description', document.getElementById('cardDescriptionInput').value);

    fetch('api/router.php', { method: 'POST', body: formData })
    .then(() => { closeCardModal(); loadBoardData(true); });
}

function deleteCurrentCard() {
    if(!confirm('¿Eliminar tarjeta permanentemente?')) return;
    const formData = new FormData();
    formData.append('action', 'delete_card');
    formData.append('card_id', currentCardId);
    fetch('api/router.php', { method: 'POST', body: formData }).then(() => { closeCardModal(); loadBoardData(true); });
}

// --- ETIQUETAS ---
function toggleLabelPicker() {
    const picker = document.getElementById('labelPicker');
    picker.classList.toggle('hidden');
    if (!picker.classList.contains('hidden')) loadLabelsForPicker();
}

function loadLabelsForPicker() {
    if (!currentCardId) return;
    const formData = new FormData();
    formData.append('action', 'get_card_labels');
    formData.append('card_id', currentCardId);
    formData.append('board_id', boardId);

    fetch('api/router.php', { method: 'POST', body: formData })
    .then(res => res.json())
    .then(response => {
        const container = document.getElementById('labelOptionsContainer');
        container.innerHTML = '';
        response.all.forEach(label => {
            const isChecked = response.assigned.includes(label.id.toString()) || response.assigned.includes(label.id);
            const div = document.createElement('div');
            div.className = 'label-option';
            div.onclick = () => toggleLabelOnCard(label.id);
            div.innerHTML = `<div class="label-color-bar" style="background-color: ${label.color}"></div><div class="label-check">${isChecked ? '<i class="ri-check-line"></i>' : ''}</div>`;
            container.appendChild(div);
        });
    });
}

function toggleLabelOnCard(labelId) {
    const formData = new FormData();
    formData.append('action', 'toggle_label');
    formData.append('card_id', currentCardId);
    formData.append('label_id', labelId);
    fetch('api/router.php', { method: 'POST', body: formData }).then(() => { loadLabelsForPicker(); loadBoardData(true); });
}

// --- CHECKLISTS ---
function addChecklist() {
    const title = prompt("Título de la Checklist", "Checklist");
    if(!title) return;
    const formData = new FormData();
    formData.append('action', 'create_checklist');
    formData.append('card_id', currentCardId);
    formData.append('title', title);
    fetch('api/router.php', { method: 'POST', body: formData }).then(() => loadChecklists());
}

function loadChecklists() {
    const formData = new FormData();
    formData.append('action', 'get_card_checklists');
    formData.append('card_id', currentCardId);
    fetch('api/router.php', { method: 'POST', body: formData })
    .then(res => res.json()).then(res => renderChecklists(res.data));
}

function renderChecklists(checklists) {
    const container = document.getElementById('checklistsContainer');
    container.innerHTML = '';
    checklists.forEach(cl => {
        const total = cl.items.length;
        const done = cl.items.filter(i => i.is_completed == 1).length;
        const percent = total === 0 ? 0 : Math.round((done / total) * 100);
        
        const div = document.createElement('div');
        div.className = 'checklist-module';
        div.innerHTML = `
            <div class="checklist-header">
                <div class="checklist-title"><i class="ri-checkbox-line"></i><h3>${cl.title}</h3></div>
                <button class="btn-delete-checklist" onclick="deleteChecklist(${cl.id})">Eliminar</button>
            </div>
            <div class="progress-bar-container">
                <div class="progress-percent">${percent}%</div>
                <div class="progress-track"><div class="progress-fill ${percent === 100 ? 'complete' : ''}" style="width: ${percent}%"></div></div>
            </div>
            <div class="checklist-items-list">
                ${cl.items.map(item => `
                    <div class="checklist-item">
                        <input type="checkbox" class="item-checkbox" ${item.is_completed == 1 ? 'checked' : ''} onchange="toggleItem(${item.id}, this.checked)">
                        <span class="item-text ${item.is_completed == 1 ? 'completed' : ''}" onclick="deleteItemConfirm(${item.id})">${item.content}</span>
                    </div>
                `).join('')}
            </div>
            <div class="new-item-form">
                <button class="btn-add-item" onclick="showItemInput(this)">Añadir un elemento</button>
                <div class="input-area hidden" style="margin-top:5px;">
                    <input type="text" placeholder="Añadir elemento..." style="width:100%; margin-bottom:5px; padding:6px;">
                    <button class="btn-primary" onclick="submitItem(this, ${cl.id})">Añadir</button>
                    <i class="ri-close-line" style="cursor:pointer; margin-left:5px;" onclick="hideItemInput(this)"></i>
                </div>
            </div>
        `;
        container.appendChild(div);
    });
}

function showItemInput(btn) { btn.classList.add('hidden'); btn.nextElementSibling.classList.remove('hidden'); btn.nextElementSibling.querySelector('input').focus(); }
function hideItemInput(icon) { icon.parentElement.classList.add('hidden'); icon.parentElement.previousElementSibling.classList.remove('hidden'); }
function submitItem(btn, checklistId) {
    const content = btn.previousElementSibling.value;
    if(!content) return;
    const formData = new FormData();
    formData.append('action', 'add_checklist_item');
    formData.append('checklist_id', checklistId);
    formData.append('content', content);
    fetch('api/router.php', { method: 'POST', body: formData }).then(() => loadChecklists());
}
function toggleItem(id, check) {
    const formData = new FormData();
    formData.append('action', 'toggle_checklist_item');
    formData.append('item_id', id);
    formData.append('is_completed', check ? 1 : 0);
    fetch('api/router.php', { method: 'POST', body: formData }).then(() => loadChecklists());
}
function deleteChecklist(id) { if(confirm("¿Eliminar checklist?")) { const fd = new FormData(); fd.append('action', 'delete_checklist'); fd.append('checklist_id', id); fetch('api/router.php', { method: 'POST', body: fd }).then(() => loadChecklists()); }}
function deleteItemConfirm(id) { if(confirm("¿Eliminar item?")) { const fd = new FormData(); fd.append('action', 'delete_checklist_item'); fd.append('item_id', id); fetch('api/router.php', { method: 'POST', body: fd }).then(() => loadChecklists()); }}

// --- COMENTARIOS ---
function loadComments() {
    const formData = new FormData();
    formData.append('action', 'get_comments');
    formData.append('card_id', currentCardId);
    fetch('api/router.php', { method: 'POST', body: formData }).then(res => res.json()).then(res => renderComments(res.data));
}
function renderComments(comments) {
    const container = document.getElementById('commentsList');
    container.innerHTML = '';
    comments.forEach(comm => {
        const div = document.createElement('div');
        div.className = 'activity-item';
        div.innerHTML = `
            <div class="user-avatar">${comm.username.substring(0,2).toUpperCase()}</div>
            <div class="activity-content">
                <div class="activity-meta"><span class="user-name">${comm.username}</span><span class="date-text">${comm.date_formatted}</span><span class="delete-comment-link" onclick="deleteComment(${comm.id})">Eliminar</span></div>
                <div class="comment-text-bubble">${comm.content}</div>
            </div>`;
        container.appendChild(div);
    });
}
function submitComment() {
    const content = document.getElementById('newCommentInput').value;
    if(!content.trim()) return;
    const formData = new FormData();
    formData.append('action', 'add_comment');
    formData.append('card_id', currentCardId);
    formData.append('content', content);
    fetch('api/router.php', { method: 'POST', body: formData }).then(() => { document.getElementById('newCommentInput').value = ''; loadComments(); });
}
function deleteComment(id) { if(confirm("¿Borrar comentario?")) { const fd = new FormData(); fd.append('action', 'delete_comment'); fd.append('comment_id', id); fetch('api/router.php', { method: 'POST', body: fd }).then(() => loadComments()); }}

// --- CREACIÓN SIMPLE ---
function showAddListForm() { document.querySelector('.btn-add-list').classList.add('hidden'); document.getElementById('addListForm').classList.remove('hidden'); }
function hideAddListForm() { document.querySelector('.btn-add-list').classList.remove('hidden'); document.getElementById('addListForm').classList.add('hidden'); }
function createList() {
    const title = document.getElementById('newListTitle').value;
    if(!title) return;
    const formData = new FormData();
    formData.append('action', 'create_list');
    formData.append('board_id', boardId);
    formData.append('title', title);
    fetch('api/router.php', { method: 'POST', body: formData }).then(() => { document.getElementById('newListTitle').value = ''; hideAddListForm(); loadBoardData(true); });
}
function openCardForm(listId) {
    const title = prompt("Título de la tarjeta:");
    if(title) {
        const formData = new FormData();
        formData.append('action', 'create_card');
        formData.append('list_id', listId);
        formData.append('title', title);
        fetch('api/router.php', { method: 'POST', body: formData }).then(() => loadBoardData(true));
    }
}

// --- MENÚ LATERAL ---
function toggleBoardMenu() { document.getElementById('boardMenu').classList.toggle('open'); }
function changeBoardBg(color) {
    document.querySelector('.board-canvas').style.backgroundColor = color;
    const formData = new FormData();
    formData.append('action', 'update_board_bg');
    formData.append('board_id', boardId);
    formData.append('color', color);
    fetch('api/router.php', { method: 'POST', body: formData });
}

document.getElementById('cardModal').addEventListener('click', function(e) { if (e.target === this) closeCardModal(); });