<?php 
    session_start();
    if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit; }
    if(!isset($_GET['id'])) header('Location: index.php'); 
    $board_id = $_GET['id'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tablero | TrelloClone</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/board.css">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@2.5.0/fonts/remixicon.css" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Sortable/1.14.0/Sortable.min.js"></script>
</head>
<body>

    <nav class="navbar">
        <div class="logo">
            <a href="index.php" style="color:white; text-decoration:none;"><i class="ri-arrow-left-line"></i> Volver</a>
        </div>
        <div class="board-title">Tablero #<?php echo $board_id; ?></div>
        <div class="board-actions">
            <button class="btn-menu" onclick="toggleBoardMenu()"><i class="ri-more-fill"></i> Menú</button>
        </div>
    </nav>

    <div class="board-canvas">
        <div id="listsContainer" class="lists-wrapper" data-board-id="<?php echo $board_id; ?>"></div>

        <div class="add-list-wrapper">
            <button class="btn-add-list" onclick="showAddListForm()"><i class="ri-add-line"></i> Añadir otra lista</button>
            <div id="addListForm" class="hidden list-form">
                <input type="text" id="newListTitle" placeholder="Título de la lista...">
                <div class="actions">
                    <button class="btn-primary" onclick="createList()">Añadir lista</button>
                    <i class="ri-close-line close-icon" onclick="hideAddListForm()"></i>
                </div>
            </div>
        </div>
    </div>

    <div id="boardMenu" class="board-menu">
        <div class="board-menu-header">
            <h3>Menú</h3>
            <i class="ri-close-line close-menu-icon" onclick="toggleBoardMenu()"></i>
        </div>
        <hr style="border:0; border-top:1px solid #dfe1e6; margin: 10px 0;">
        <div class="menu-section">
            <h4><i class="ri-artboard-line"></i> Cambiar Fondo</h4>
            <div class="bg-picker-grid">
                <div class="bg-swatch" style="background:#0079bf" onclick="changeBoardBg('#0079bf')"></div>
                <div class="bg-swatch" style="background:#d29034" onclick="changeBoardBg('#d29034')"></div>
                <div class="bg-swatch" style="background:#519839" onclick="changeBoardBg('#519839')"></div>
                <div class="bg-swatch" style="background:#b04632" onclick="changeBoardBg('#b04632')"></div>
                <div class="bg-swatch" style="background:#89609e" onclick="changeBoardBg('#89609e')"></div>
                <div class="bg-swatch" style="background:#cd5a91" onclick="changeBoardBg('#cd5a91')"></div>
                <div class="bg-swatch" style="background:#4bbf6b" onclick="changeBoardBg('#4bbf6b')"></div>
                <div class="bg-swatch" style="background:#00aecc" onclick="changeBoardBg('#00aecc')"></div>
            </div>
        </div>
    </div>

    <div id="cardModal" class="modal-overlay hidden">
        <div class="card-modal">
            <div class="modal-header">
                <div class="modal-icon"><i class="ri-tablet-line"></i></div>
                <div class="modal-title-container">
                    <input type="text" id="cardTitleInput" class="mod-card-title" value="">
                    <div class="in-list-text">En la lista <span id="modalListName">...</span></div>
                </div>
                <button class="close-modal-btn" onclick="closeCardModal()"><i class="ri-close-line"></i></button>
            </div>

            <div class="modal-body">
                <div class="main-col">
                    <div class="description-section">
                        <div class="section-header"><i class="ri-align-left"></i><h3>Descripción</h3></div>
                        <div class="description-input-wrapper">
                            <textarea id="cardDescriptionInput" placeholder="Añadir una descripción más detallada..."></textarea>
                            <div class="edit-controls">
                                <button class="btn-primary" onclick="saveCardDetails()">Guardar</button>
                                <button class="btn-secondary" onclick="closeCardModal()"><i class="ri-close-line"></i></button>
                            </div>
                        </div>
                    </div>

                    <div id="checklistsContainer"></div>

                    <div class="activity-section">
                        <div class="section-header"><i class="ri-list-check-2"></i><h3>Actividad</h3></div>
                        <div class="new-comment-wrapper">
                            <div class="user-avatar">YO</div>
                            <div class="comment-box">
                                <textarea id="newCommentInput" placeholder="Escriba un comentario..."></textarea>
                                <button class="btn-primary" onclick="submitComment()" style="margin-top:8px;">Guardar</button>
                            </div>
                        </div>
                        <div id="commentsList" class="activity-list"></div>
                    </div>
                </div>

                <div class="sidebar-col">
                    <div class="sidebar-section" style="position: relative;">
                        <h3>Añadir a la tarjeta</h3>
                        <button class="sidebar-btn" onclick="toggleLabelPicker()"><i class="ri-price-tag-3-line"></i> Etiquetas</button>
                        <div id="labelPicker" class="label-picker-popover hidden">
                            <div style="font-size:12px; font-weight:600; text-align:center; color:#5e6c84; margin-bottom:8px; border-bottom:1px solid #eee; padding-bottom:8px;">Etiquetas <i class="ri-close-line" style="float:right; cursor:pointer" onclick="toggleLabelPicker()"></i></div>
                            <div id="labelOptionsContainer"></div>
                        </div>
                    </div>
                    <div class="sidebar-section">
                        <button class="sidebar-btn" onclick="addChecklist()"><i class="ri-checkbox-line"></i> Checklist</button>
                    </div>
                    <div class="sidebar-section">
                        <h3>Acciones</h3>
                        <button class="sidebar-btn" onclick="deleteCurrentCard()"><i class="ri-delete-bin-line"></i> Eliminar Tarjeta</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="assets/js/board.js"></script>
</body>
</html>