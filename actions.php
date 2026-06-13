<?php
require 'config.php';
$action = $_GET['action'] ?? '';

$allowed_categories = ['Personnel','Travail','Loisir','Autre'];
$allowed_priorities = ['low','medium','high'];

function safe_category($cat, $allowed) {
    $cat = trim($cat ?? '');
    return in_array($cat, $allowed, true) ? $cat : null;
}

function safe_priority($p, $allowed) {
    $p = trim($p ?? 'medium');
    return in_array($p, $allowed, true) ? $p : 'medium';
}

/* ADD */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_task'])) {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $due_date = !empty($_POST['due_date']) ? $_POST['due_date'] : NULL;
    $category = safe_category($_POST['category'] ?? '', $allowed_categories);
    $priority = safe_priority($_POST['priority'] ?? 'medium', $allowed_priorities);

    if ($title !== '') {
        if (isset($_SESSION['user_id']) && $_SESSION['user_id'] > 0) {
            $uid = (int)$_SESSION['user_id'];
            $check = mysqli_prepare($conn, "SELECT id FROM users WHERE id=? LIMIT 1");
            mysqli_stmt_bind_param($check, "i", $uid);
            mysqli_stmt_execute($check);
            $res = mysqli_stmt_get_result($check);

            if (mysqli_fetch_assoc($res)) {
                $stmt = mysqli_prepare($conn,
                    "INSERT INTO tasks(user_id,title,description,category,priority,due_date)
                     VALUES(?,?,?,?,?,?)"
                );
                mysqli_stmt_bind_param($stmt, "isssss", $uid, $title, $description, $category, $priority, $due_date);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            } else {
                $tok = $_SESSION['guest_token'];
                $stmt = mysqli_prepare($conn,
                    "INSERT INTO tasks(session_token,title,description,category,priority,due_date)
                     VALUES(?,?,?,?,?,?)"
                );
                mysqli_stmt_bind_param($stmt, "ssssss", $tok, $title, $description, $category, $priority, $due_date);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
            mysqli_stmt_close($check);
        } else {
            $tok = $_SESSION['guest_token'];
            $stmt = mysqli_prepare($conn,
                "INSERT INTO tasks(session_token,title,description,category,priority,due_date)
                 VALUES(?,?,?,?,?,?)"
            );
            mysqli_stmt_bind_param($stmt, "ssssss", $tok, $title, $description, $category, $priority, $due_date);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
    }
    header("Location: index.php"); exit();
}

/* UPDATE */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_task'])) {
    $id = (int)($_POST['id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $due_date = !empty($_POST['due_date']) ? $_POST['due_date'] : NULL;
    $category = safe_category($_POST['category'] ?? '', $allowed_categories);
    $priority = safe_priority($_POST['priority'] ?? 'medium', $allowed_priorities);

    if ($id > 0 && $title !== '') {
        $params=[]; $types="";
        $where = owner_where_clause($params, $types);
        $ownerVal = $params[0];

        $sql = "UPDATE tasks SET title=?, description=?, category=?, priority=?, due_date=? WHERE id=? AND $where";
        $stmt = mysqli_prepare($conn, $sql);
        $types2 = "sssssi" . $types;
        mysqli_stmt_bind_param($stmt, $types2, $title, $description, $category, $priority, $due_date, $id, $ownerVal);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
    header("Location: index.php"); exit();
}

/* TOGGLE DONE */
if ($action === 'toggle' && isset($_GET['id'])) {
    $task_id = (int)$_GET['id'];
    $params=[]; $types="";
    $where = owner_where_clause($params, $types);
    $ownerVal = $params[0];

    $stmt = mysqli_prepare($conn, "SELECT status FROM tasks WHERE id=? AND $where");
    $types2 = "i".$types;
    mysqli_stmt_bind_param($stmt, $types2, $task_id, $ownerVal);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);

    if ($row = mysqli_fetch_assoc($res)) {
        $new = ($row['status'] === 'pending') ? 'completed' : 'pending';
        $up = mysqli_prepare($conn, "UPDATE tasks SET status=? WHERE id=? AND $where");
        $types3 = "si".$types;
        mysqli_stmt_bind_param($up, $types3, $new, $task_id, $ownerVal);
        mysqli_stmt_execute($up);
        mysqli_stmt_close($up);
    }
    mysqli_stmt_close($stmt);
    header("Location: index.php"); exit();
}

/* STAR */
if ($action === 'star' && isset($_GET['id'])) {
    $task_id = (int)$_GET['id'];
    $params=[]; $types="";
    $where = owner_where_clause($params, $types);
    $ownerVal = $params[0];

    $stmt = mysqli_prepare($conn, "SELECT is_starred FROM tasks WHERE id=? AND $where");
    $types2 = "i".$types;
    mysqli_stmt_bind_param($stmt, $types2, $task_id, $ownerVal);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);

    if ($row = mysqli_fetch_assoc($res)) {
        $new = ((int)$row['is_starred'] === 1) ? 0 : 1;
        $up = mysqli_prepare($conn, "UPDATE tasks SET is_starred=? WHERE id=? AND $where");
        $types3 = "ii".$types;
        mysqli_stmt_bind_param($up, $types3, $new, $task_id, $ownerVal);
        mysqli_stmt_execute($up);
        mysqli_stmt_close($up);
    }
    mysqli_stmt_close($stmt);
    $back = $_GET['back'] ?? 'index.php';
    header("Location: ".$back); exit();
}

/* DELETE -> CORBEILLE (✅ sans JS) */
if ($action === 'delete' && isset($_GET['id'])) {
    $task_id = (int)$_GET['id'];
    $params=[]; $types="";
    $where = owner_where_clause($params, $types);
    $ownerVal = $params[0];

    $stmt = mysqli_prepare($conn, "UPDATE tasks SET is_deleted=1, deleted_at=NOW() WHERE id=? AND $where");
    $types2 = "i".$types;
    mysqli_stmt_bind_param($stmt, $types2, $task_id, $ownerVal);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    header("Location: index.php"); exit();
}

/* RESTORE */
if ($action === 'restore' && isset($_GET['id'])) {
    $task_id = (int)$_GET['id'];
    $params=[]; $types="";
    $where = owner_where_clause($params, $types);
    $ownerVal = $params[0];

    $stmt = mysqli_prepare($conn, "UPDATE tasks SET is_deleted=0, deleted_at=NULL WHERE id=? AND $where");
    $types2 = "i".$types;
    mysqli_stmt_bind_param($stmt, $types2, $task_id, $ownerVal);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    header("Location: trash.php"); exit();
}

/* PERMANENT DELETE */
if ($action === 'permanent_delete' && isset($_GET['id'])) {
    $task_id = (int)$_GET['id'];
    $params=[]; $types="";
    $where = owner_where_clause($params, $types);
    $ownerVal = $params[0];

    $stmt = mysqli_prepare($conn, "DELETE FROM tasks WHERE id=? AND $where");
    $types2 = "i".$types;
    mysqli_stmt_bind_param($stmt, $types2, $task_id, $ownerVal);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    header("Location: trash.php"); exit();
}

header("Location: index.php");
exit();
?>