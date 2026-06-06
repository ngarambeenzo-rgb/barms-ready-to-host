<?php
// ============================================================
//  api/sessions.php — Table & Session Management
//  GET  action=list_tables
//  GET  action=get_session     { sessionId }
//  GET  action=recent_sessions
//  POST action=open_session    { tableId }
//  POST action=add_item        { sessionId, productId, qty, clientUuid }
//  POST action=remove_item     { itemId }
//  POST action=close_session   { sessionId, paymentMethod, customerPhone }
//  POST action=add_table       { name, capacity }
// ============================================================
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') requireCsrf();

$action = $_REQUEST['action'] ?? '';
$sess   = requireAuth();
$db     = getDB();

// ── LIST TABLES ───────────────────────────────────────────────
if ($action === 'list_tables') {
    $stmt = $db->query('
        SELECT t.*,
               ts.id         AS session_id,
               ts.total      AS session_total,
               ts.opened_by,
               ts.opened_at,
               COUNT(tsi.id) AS item_count
        FROM tables t
        LEFT JOIN table_sessions ts ON ts.table_id = t.id AND ts.status = "open"
        LEFT JOIN table_session_items tsi ON tsi.session_id = ts.id
        WHERE t.active = 1
        GROUP BY t.id, ts.id
        ORDER BY t.id ASC
    ');
    $rows = $stmt->fetchAll();
    foreach ($rows as &$r) {
        $r['id']           = (int)$r['id'];
        $r['capacity']     = (int)$r['capacity'];
        $r['sessionId']    = $r['session_id'] ? (int)$r['session_id'] : null;
        $r['sessionTotal'] = (float)($r['session_total'] ?? 0);
        $r['itemCount']    = (int)($r['item_count'] ?? 0);
        $r['openedBy']     = $r['opened_by'] ?? '';
        $r['openedAt']     = $r['opened_at'] ?? null;
        $r['status']       = $r['session_id'] ? 'occupied' : 'free';
    }
    jsonOut(['ok' => true, 'data' => $rows]);
}

// ── GET SESSION ───────────────────────────────────────────────
if ($action === 'get_session') {
    $sessionId = (int)($_GET['sessionId'] ?? 0);
    if (!$sessionId) jsonOut(['ok' => false, 'error' => 'sessionId required'], 400);

    $sStmt = $db->prepare('
        SELECT ts.*, t.name AS table_name
        FROM table_sessions ts
        JOIN tables t ON t.id = ts.table_id
        WHERE ts.id = ? LIMIT 1
    ');
    $sStmt->execute([$sessionId]);
    $session = $sStmt->fetch();
    if (!$session) jsonOut(['ok' => false, 'error' => 'Session not found'], 404);

    $iStmt = $db->prepare('
        SELECT tsi.*, p.name AS product_name_current
        FROM table_session_items tsi
        LEFT JOIN products p ON p.id = tsi.product_id
        WHERE tsi.session_id = ?
        ORDER BY tsi.id ASC
    ');
    $iStmt->execute([$sessionId]);
    $items = $iStmt->fetchAll();

    foreach ($items as &$i) {
        $i['id']         = (int)$i['id'];
        $i['product_id'] = (int)$i['product_id'];
        $i['qty']        = (int)$i['qty'];
        $i['unit_price'] = (float)$i['unit_price'];
        $i['unitPrice']  = (float)$i['unit_price'];
        $i['total']      = (float)$i['total'];
    }

    $total = array_sum(array_column($items, 'total'));

    jsonOut([
        'ok'      => true,
        'session' => [
            'id'        => (int)$session['id'],
            'tableId'   => (int)$session['table_id'],
            'tableName' => $session['table_name'],
            'openedBy'  => $session['opened_by'],
            'openedAt'  => $session['opened_at'],
            'status'    => $session['status'],
            'total'     => (float)$session['total'],
        ],
        'items' => $items,
        'total' => $total,
    ]);
}

// ── RECENT SESSIONS ───────────────────────────────────────────
if ($action === 'recent_sessions') {
    $stmt = $db->query('
        SELECT ts.*, t.name AS table_name,
               COUNT(tsi.id) AS item_count
        FROM table_sessions ts
        JOIN tables t ON t.id = ts.table_id
        LEFT JOIN table_session_items tsi ON tsi.session_id = ts.id
        GROUP BY ts.id
        ORDER BY ts.id DESC
        LIMIT 50
    ');
    $rows = $stmt->fetchAll();
    foreach ($rows as &$r) {
        $r['id']        = (int)$r['id'];
        $r['total']     = (float)$r['total'];
        $r['itemCount'] = (int)$r['item_count'];
        $r['tableName'] = $r['table_name'];
        $r['openedBy']  = $r['opened_by'];
        $r['closedBy']  = $r['closed_by'];
        $r['openedAt']  = $r['opened_at'];
        $r['closedAt']  = $r['closed_at'];
    }
    jsonOut(['ok' => true, 'data' => $rows]);
}

// ── OPEN SESSION ──────────────────────────────────────────────
if ($action === 'open_session') {
    $body    = json_decode(file_get_contents('php://input'), true);
    $tableId = (int)($body['tableId'] ?? 0);
    if (!$tableId) jsonOut(['ok' => false, 'error' => 'tableId required'], 400);

    // Check table exists
    $tStmt = $db->prepare('SELECT * FROM tables WHERE id = ? AND active = 1 LIMIT 1');
    $tStmt->execute([$tableId]);
    $table = $tStmt->fetch();
    if (!$table) jsonOut(['ok' => false, 'error' => 'Table not found'], 404);

    // Check no open session already
    $existing = $db->prepare('SELECT id FROM table_sessions WHERE table_id = ? AND status = "open" LIMIT 1');
    $existing->execute([$tableId]);
    $openSession = $existing->fetch();
    if ($openSession) {
        jsonOut(['ok' => true, 'sessionId' => (int)$openSession['id'], 'message' => 'Session already open']);
    }

    // Open new session
    $db->prepare('INSERT INTO table_sessions (table_id, table_name, opened_by, status, total) VALUES (?,?,?,?,?)')
       ->execute([$tableId, $table['name'], $sess['full_name'], 'open', 0]);
    $sessionId = (int)$db->lastInsertId();

    // Update table status
    $db->prepare('UPDATE tables SET status = "occupied" WHERE id = ?')->execute([$tableId]);

    $db->prepare('INSERT INTO audit_log (action_type, details, done_by) VALUES (?,?,?)')
       ->execute(['TABLE', "Opened session for {$table['name']}", $sess['full_name']]);

    jsonOut(['ok' => true, 'sessionId' => $sessionId]);
}

// ── ADD ITEM TO SESSION ───────────────────────────────────────
if ($action === 'add_item') {
    $body       = json_decode(file_get_contents('php://input'), true);
    $sessionId  = (int)($body['sessionId'] ?? 0);
    $productId  = (int)($body['productId'] ?? 0);
    $qty        = (int)($body['qty'] ?? 1);
    $clientUuid = trim($body['clientUuid'] ?? '');

    if (!$sessionId || !$productId || $qty < 1) {
        jsonOut(['ok' => false, 'error' => 'sessionId, productId and qty required'], 400);
    }

    // Idempotency check
    if ($clientUuid) {
        $chk = $db->prepare('SELECT id FROM table_session_items WHERE client_uuid = ? LIMIT 1');
        $chk->execute([$clientUuid]);
        if ($chk->fetch()) jsonOut(['ok' => true, 'duplicate' => true]);
    }

    // Get session
    $sStmt = $db->prepare('SELECT * FROM table_sessions WHERE id = ? AND status = "open" LIMIT 1');
    $sStmt->execute([$sessionId]);
    $session = $sStmt->fetch();
    if (!$session) jsonOut(['ok' => false, 'error' => 'Session not found or closed'], 404);

    // Get product with stock lock
    $db->beginTransaction();
    try {
        $pStmt = $db->prepare('SELECT * FROM products WHERE id = ? AND active = 1 FOR UPDATE');
        $pStmt->execute([$productId]);
        $product = $pStmt->fetch();
        if (!$product) { $db->rollBack(); jsonOut(['ok' => false, 'error' => 'Product not found'], 404); }
        if ($product['stock'] < $qty) {
            $db->rollBack();
            jsonOut(['ok' => false, 'error' => "Only {$product['stock']} {$product['name']} in stock"], 400);
        }

        $unitPrice = (float)$product['sell_price'];
        $total     = $unitPrice * $qty;

        // Add item
        $db->prepare('INSERT INTO table_session_items (session_id, product_id, product_name, qty, unit_price, total, client_uuid, added_by) VALUES (?,?,?,?,?,?,?,?)')
           ->execute([$sessionId, $productId, $product['name'], $qty, $unitPrice, $total, $clientUuid ?: null, $sess['full_name']]);

        // Deduct stock
        $db->prepare('UPDATE products SET stock = stock - ? WHERE id = ?')->execute([$qty, $productId]);

        // Record stock movement
        $db->prepare('INSERT INTO stock_movements (product_id, product_name, type, qty, note, move_date, moved_by) VALUES (?,?,?,?,?,?,?)')
           ->execute([$productId, $product['name'], 'OUT', $qty, 'Table Sale - Session #'.$sessionId, date('Y-m-d'), $sess['full_name']]);

        // Update session total
        $db->prepare('UPDATE table_sessions SET total = total + ? WHERE id = ?')->execute([$total, $sessionId]);

        $db->commit();

        jsonOut(['ok' => true, 'productName' => $product['name'], 'total' => $total]);
    } catch (Exception $e) {
        $db->rollBack();
        jsonOut(['ok' => false, 'error' => $e->getMessage()], 500);
    }
}

// ── REMOVE ITEM ───────────────────────────────────────────────
if ($action === 'remove_item') {
    requireRole(['Owner', 'Manager']);
    $body   = json_decode(file_get_contents('php://input'), true);
    $itemId = (int)($body['itemId'] ?? 0);
    if (!$itemId) jsonOut(['ok' => false, 'error' => 'itemId required'], 400);

    $iStmt = $db->prepare('SELECT * FROM table_session_items WHERE id = ? LIMIT 1');
    $iStmt->execute([$itemId]);
    $item = $iStmt->fetch();
    if (!$item) jsonOut(['ok' => false, 'error' => 'Item not found'], 404);

    $db->beginTransaction();
    try {
        $db->prepare('DELETE FROM table_session_items WHERE id = ?')->execute([$itemId]);
        $db->prepare('UPDATE products SET stock = stock + ? WHERE id = ?')->execute([$item['qty'], $item['product_id']]);
        $db->prepare('UPDATE table_sessions SET total = total - ? WHERE id = ?')->execute([$item['total'], $item['session_id']]);
        // Record stock movement (IN = restored)
        $db->prepare('INSERT INTO stock_movements (product_id, product_name, type, qty, note, move_date, moved_by) VALUES (?,?,?,?,?,?,?)')
           ->execute([$item['product_id'], $item['product_name'], 'IN', $item['qty'], 'Item removed from table session', date('Y-m-d'), $sess['full_name']]);
        $db->commit();
        jsonOut(['ok' => true]);
    } catch(Exception $e) {
        $db->rollBack();
        jsonOut(['ok' => false, 'error' => $e->getMessage()], 500);
    }
}

// ── CLOSE SESSION / PAYMENT ───────────────────────────────────
if ($action === 'close_session') {
    $body          = json_decode(file_get_contents('php://input'), true);
    $sessionId     = (int)($body['sessionId'] ?? 0);
    $paymentMethod = trim($body['paymentMethod'] ?? 'Cash');
    $customerPhone = trim($body['customerPhone'] ?? '');

    if (!$sessionId) jsonOut(['ok' => false, 'error' => 'sessionId required'], 400);

    $sStmt = $db->prepare('SELECT ts.*, t.name AS table_name FROM table_sessions ts JOIN tables t ON t.id = ts.table_id WHERE ts.id = ? AND ts.status = "open" LIMIT 1');
    $sStmt->execute([$sessionId]);
    $session = $sStmt->fetch();
    if (!$session) jsonOut(['ok' => false, 'error' => 'Session not found or already closed'], 404);

    $db->beginTransaction();
    try {
        // Get all items
        $items = $db->prepare('SELECT * FROM table_session_items WHERE session_id = ?');
        $items->execute([$sessionId]);
        $itemRows = $items->fetchAll();

        $total = array_sum(array_column($itemRows, 'total'));

        // Record each item as a sale (stock already deducted in add_item)
        $saleDate = date('Y-m-d');
        $saleTime = date('H:i:s');
        foreach ($itemRows as $item) {
            // Generate unique client_uuid per sale line
            $saleUuid = sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
                mt_rand(0,0xffff), mt_rand(0,0xffff), mt_rand(0,0xffff),
                mt_rand(0,0x0fff)|0x4000, mt_rand(0,0x3fff)|0x8000,
                mt_rand(0,0xffff), mt_rand(0,0xffff), mt_rand(0,0xffff));
            $db->prepare('INSERT INTO sales (client_uuid, product_id, product_name, qty, unit_price, total, sold_by, sale_date, sale_time, sync_status) VALUES (?,?,?,?,?,?,?,?,?,?)')
               ->execute([$saleUuid, $item['product_id'], $item['product_name'], $item['qty'], $item['unit_price'], $item['total'], $sess['full_name'], $saleDate, $saleTime, 'synced']);
        }
        // Audit log for the sale
        $db->prepare('INSERT INTO audit_log (action_type, details, done_by) VALUES (?,?,?)')
           ->execute(['SALE', "Table sale: {['table_name']} — ".count($itemRows)." items — RWF $total via $paymentMethod", $sess['full_name']]);

        // Close session
        $db->prepare('UPDATE table_sessions SET status="closed", closed_by=?, closed_at=NOW(), total=?, payment_method=?, customer_phone=? WHERE id=?')
           ->execute([$sess['full_name'], $total, $paymentMethod, $customerPhone, $sessionId]);

        // Free table
        $db->prepare('UPDATE tables SET status="free" WHERE id=?')->execute([$session['table_id']]);

        $db->prepare('INSERT INTO audit_log (action_type, details, done_by) VALUES (?,?,?)')
           ->execute(['TABLE', "Closed session #{$sessionId} for {$session['table_name']} — RWF $total via $paymentMethod", $sess['full_name']]);

        $db->commit();

        // Build receipt data
        $receipt = [
            'sessionId'     => $sessionId,
            'tableName'     => $session['table_name'],
            'items'         => $itemRows,
            'total'         => $total,
            'paymentMethod' => $paymentMethod,
            'closedBy'      => $sess['full_name'],
            'closedAt'      => date('Y-m-d H:i:s'),
        ];

        jsonOut(['ok' => true, 'receipt' => $receipt, 'total' => $total]);
    } catch(Exception $e) {
        $db->rollBack();
        jsonOut(['ok' => false, 'error' => $e->getMessage()], 500);
    }
}

// ── ADD TABLE ─────────────────────────────────────────────────
if ($action === 'add_table') {
    requireAuth(); // All roles can add tables
    $body     = json_decode(file_get_contents('php://input'), true);
    $name     = trim($body['name'] ?? '');
    $capacity = (int)($body['capacity'] ?? 4);
    if (!$name) jsonOut(['ok' => false, 'error' => 'Table name required'], 400);

    $db->prepare('INSERT INTO tables (name, capacity, status) VALUES (?,?,?)')
       ->execute([$name, $capacity, 'free']);
    $id = (int)$db->lastInsertId();

    $db->prepare('INSERT INTO audit_log (action_type, details, done_by) VALUES (?,?,?)')
       ->execute(['TABLE', "Added table: $name (capacity: $capacity)", $sess['full_name']]);

    jsonOut(['ok' => true, 'id' => $id]);
}

// ── DELETE TABLE ──────────────────────────────────────────────
if ($action === 'delete_table') {
    $body = json_decode(file_get_contents('php://input'), true);
    $id   = (int)($body['id'] ?? 0);
    if (!$id) jsonOut(['ok' => false, 'error' => 'id required'], 400);
    $db->prepare('UPDATE tables SET active = 0 WHERE id = ?')->execute([$id]);
    jsonOut(['ok' => true]);
}

// ── BAR INFO (used by tables.js) ──────────────────────────────
if ($action === 'bar_info') {
    $stmt = $db->query('SELECT bar_name FROM settings LIMIT 1');
    $row  = $stmt->fetch();
    jsonOut(['ok' => true, 'barName' => $row['bar_name'] ?? 'BarMS Pro']);
}

jsonOut(['ok' => false, 'error' => 'Unknown action'], 400);
