<?php
// api/router.php
header('Content-Type: application/json');
require_once '../config/db.php'; // Asegúrate de que este archivo tiene session_start()

$action = $_POST['action'] ?? '';

// --- 1. ACCIONES PÚBLICAS (LOGIN) ---
if ($action === 'login') {
    $username = $_POST['username'];
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        echo json_encode(['status' => 'success']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Credenciales inválidas']);
    }
    exit;
}

// --- 2. SEGURIDAD (SESSION CHECK) ---
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];

// --- 3. RUTAS PROTEGIDAS ---
switch ($action) {

    // --- TABLEROS ---
    case 'create_board':
        $title = htmlspecialchars($_POST['title']);
        $stmt = $pdo->prepare("INSERT INTO boards (user_id, title) VALUES (?, ?)");
        $stmt->execute([$user_id, $title]);
        echo json_encode(['status' => 'success', 'id' => $pdo->lastInsertId()]);
        break;

    case 'get_boards':
        // Mostramos todos los tableros para fomentar la colaboración
        $stmt = $pdo->query("SELECT * FROM boards");
        echo json_encode($stmt->fetchAll());
        break;

    case 'update_board_bg':
        $board_id = $_POST['board_id'];
        $color = htmlspecialchars($_POST['color']);
        $stmt = $pdo->prepare("UPDATE boards SET bg_color = ? WHERE id = ?");
        $stmt->execute([$color, $board_id]);
        echo json_encode(['status' => 'success']);
        break;

    case 'get_board_data':
        $board_id = $_POST['board_id'];
        
        // Info del Tablero
        $stmt = $pdo->prepare("SELECT * FROM boards WHERE id = ?");
        $stmt->execute([$board_id]);
        $boardData = $stmt->fetch();

        // Listas
        $stmt = $pdo->prepare("SELECT * FROM lists WHERE board_id = ? ORDER BY position ASC");
        $stmt->execute([$board_id]);
        $lists = $stmt->fetchAll();

        // Etiquetas (Lazy Load: Crea default si no existen)
        $stmt = $pdo->prepare("SELECT * FROM labels WHERE board_id = ?");
        $stmt->execute([$board_id]);
        $boardLabels = $stmt->fetchAll();
        
        if (count($boardLabels) == 0) {
            $colors = ['#61bd4f', '#f2d600', '#ff9f1a', '#eb5a46', '#c377e0', '#0079bf'];
            foreach($colors as $color) {
                $stmt = $pdo->prepare("INSERT INTO labels (board_id, color) VALUES (?, ?)");
                $stmt->execute([$board_id, $color]);
            }
            $stmt = $pdo->prepare("SELECT * FROM labels WHERE board_id = ?");
            $stmt->execute([$board_id]);
            $boardLabels = $stmt->fetchAll();
        }

        // Tarjetas y sus colores
        foreach ($lists as &$list) {
            $stmt = $pdo->prepare("
                SELECT c.*, 
                (SELECT GROUP_CONCAT(l.color SEPARATOR ',') FROM card_labels cl JOIN labels l ON cl.label_id = l.id WHERE cl.card_id = c.id) as label_colors
                FROM cards c WHERE list_id = ? ORDER BY position ASC
            ");
            $stmt->execute([$list['id']]);
            $cards = $stmt->fetchAll();
            foreach($cards as &$c) {
                $c['labels'] = $c['label_colors'] ? explode(',', $c['label_colors']) : [];
            }
            $list['cards'] = $cards;
        }

        echo json_encode([
            'status' => 'success', 
            'board'  => $boardData,
            'lists'  => $lists,
            'labels' => $boardLabels
        ]);
        break;

    // --- LISTAS ---
    case 'create_list':
        $board_id = $_POST['board_id'];
        $title = htmlspecialchars($_POST['title']);
        $stmt = $pdo->prepare("INSERT INTO lists (board_id, title) VALUES (?, ?)");
        $stmt->execute([$board_id, $title]);
        echo json_encode(['status' => 'success']);
        break;

    // --- TARJETAS ---
    case 'create_card':
        $list_id = $_POST['list_id'];
        $title = htmlspecialchars($_POST['title']);
        $stmt = $pdo->prepare("SELECT MAX(position) as max_pos FROM cards WHERE list_id = ?");
        $stmt->execute([$list_id]);
        $pos = $stmt->fetch()['max_pos'] + 1;
        
        $stmt = $pdo->prepare("INSERT INTO cards (list_id, title, position) VALUES (?, ?, ?)");
        $stmt->execute([$list_id, $title, $pos]);
        echo json_encode(['status' => 'success']);
        break;

    case 'update_card_order':
        $list_id = $_POST['list_id'];
        $card_order = $_POST['order'];
        if (is_array($card_order)) {
            foreach ($card_order as $position => $card_id) {
                $stmt = $pdo->prepare("UPDATE cards SET list_id = ?, position = ? WHERE id = ?");
                $stmt->execute([$list_id, $position, $card_id]);
            }
        }
        echo json_encode(['status' => 'success']);
        break;

    case 'get_card_details':
        $card_id = $_POST['card_id'];
        $stmt = $pdo->prepare("SELECT * FROM cards WHERE id = ?");
        $stmt->execute([$card_id]);
        echo json_encode(['status' => 'success', 'data' => $stmt->fetch()]);
        break;

    case 'update_card_details':
        $card_id = $_POST['card_id'];
        $title = htmlspecialchars($_POST['title']);
        $description = htmlspecialchars($_POST['description']);
        $stmt = $pdo->prepare("UPDATE cards SET title = ?, description = ? WHERE id = ?");
        $stmt->execute([$title, $description, $card_id]);
        echo json_encode(['status' => 'success']);
        break;

    case 'delete_card':
        $card_id = $_POST['card_id'];
        $stmt = $pdo->prepare("DELETE FROM cards WHERE id = ?");
        $stmt->execute([$card_id]);
        echo json_encode(['status' => 'success']);
        break;

    // --- ETIQUETAS ---
    case 'get_card_labels':
        $card_id = $_POST['card_id'];
        $board_id = $_POST['board_id'];
        
        $stmt = $pdo->prepare("SELECT * FROM labels WHERE board_id = ?");
        $stmt->execute([$board_id]);
        $allLabels = $stmt->fetchAll();

        $stmt = $pdo->prepare("SELECT label_id FROM card_labels WHERE card_id = ?");
        $stmt->execute([$card_id]);
        $assigned = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        echo json_encode(['status'=>'success', 'all' => $allLabels, 'assigned' => $assigned]);
        break;

    case 'toggle_label':
        $card_id = $_POST['card_id'];
        $label_id = $_POST['label_id'];
        
        $stmt = $pdo->prepare("SELECT * FROM card_labels WHERE card_id = ? AND label_id = ?");
        $stmt->execute([$card_id, $label_id]);
        
        if ($stmt->fetch()) {
            $stmt = $pdo->prepare("DELETE FROM card_labels WHERE card_id = ? AND label_id = ?");
        } else {
            $stmt = $pdo->prepare("INSERT INTO card_labels (card_id, label_id) VALUES (?, ?)");
        }
        $stmt->execute([$card_id, $label_id]);
        echo json_encode(['status' => 'success']);
        break;

    // --- CHECKLISTS ---
    case 'get_card_checklists':
        $card_id = $_POST['card_id'];
        $stmt = $pdo->prepare("SELECT * FROM checklists WHERE card_id = ? ORDER BY id ASC");
        $stmt->execute([$card_id]);
        $checklists = $stmt->fetchAll();
        
        foreach ($checklists as &$cl) {
            $stmt = $pdo->prepare("SELECT * FROM checklist_items WHERE checklist_id = ? ORDER BY position ASC, id ASC");
            $stmt->execute([$cl['id']]);
            $cl['items'] = $stmt->fetchAll();
        }
        echo json_encode(['status' => 'success', 'data' => $checklists]);
        break;

    case 'create_checklist':
        $stmt = $pdo->prepare("INSERT INTO checklists (card_id, title) VALUES (?, ?)");
        $stmt->execute([$_POST['card_id'], htmlspecialchars($_POST['title'])]);
        echo json_encode(['status' => 'success']);
        break;

    case 'delete_checklist':
        $stmt = $pdo->prepare("DELETE FROM checklists WHERE id = ?");
        $stmt->execute([$_POST['checklist_id']]);
        echo json_encode(['status' => 'success']);
        break;

    case 'add_checklist_item':
        $stmt = $pdo->prepare("INSERT INTO checklist_items (checklist_id, content) VALUES (?, ?)");
        $stmt->execute([$_POST['checklist_id'], htmlspecialchars($_POST['content'])]);
        echo json_encode(['status' => 'success']);
        break;

    case 'toggle_checklist_item':
        $stmt = $pdo->prepare("UPDATE checklist_items SET is_completed = ? WHERE id = ?");
        $stmt->execute([$_POST['is_completed'], $_POST['item_id']]);
        echo json_encode(['status' => 'success']);
        break;
        
    case 'delete_checklist_item':
        $stmt = $pdo->prepare("DELETE FROM checklist_items WHERE id = ?");
        $stmt->execute([$_POST['item_id']]);
        echo json_encode(['status' => 'success']);
        break;

    // --- COMENTARIOS ---
    case 'get_comments':
        $stmt = $pdo->prepare("
            SELECT c.*, u.username 
            FROM comments c 
            LEFT JOIN users u ON c.user_id = u.id 
            WHERE card_id = ? 
            ORDER BY created_at DESC
        ");
        $stmt->execute([$_POST['card_id']]);
        $comments = $stmt->fetchAll();
        
        foreach($comments as &$comm) {
            $comm['date_formatted'] = date("d M Y, H:i", strtotime($comm['created_at']));
            if(!$comm['username']) $comm['username'] = 'Usuario Eliminado';
        }
        echo json_encode(['status' => 'success', 'data' => $comments]);
        break;

    case 'add_comment':
        $stmt = $pdo->prepare("INSERT INTO comments (card_id, user_id, content) VALUES (?, ?, ?)");
        $stmt->execute([$_POST['card_id'], $user_id, htmlspecialchars($_POST['content'])]);
        echo json_encode(['status' => 'success']);
        break;

    case 'delete_comment':
        $stmt = $pdo->prepare("DELETE FROM comments WHERE id = ?");
        $stmt->execute([$_POST['comment_id']]);
        echo json_encode(['status' => 'success']);
        break;
        
    default:
        echo json_encode(['error' => 'Accion no valida']);
}
?>