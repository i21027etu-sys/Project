<?php
require 'config.php';

if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$task_id = (int)$_GET['id'];

$params = [];
$types  = "";
$whereOwner = owner_where_clause($params, $types);
$ownerVal = $params[0];

$stmt = mysqli_prepare($conn, "SELECT * FROM tasks WHERE id=? AND $whereOwner AND is_deleted=0 LIMIT 1");
$types2 = "i" . $types;
mysqli_stmt_bind_param($stmt, $types2, $task_id, $ownerVal);
mysqli_stmt_execute($stmt);
$task = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$task) {
    header("Location: index.php");
    exit();
}

$categories = ['Personnel','Travail','Loisir','Autre'];
$priorities = [
  'high'   => 'Haute',
  'medium' => 'Moyenne',
  'low'    => 'Basse'
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Modifier - TaskMaster</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="app-container">
  <aside class="sidebar">
    <div class="sidebar-header">
      <div class="logo"></div>
      <div class="brand-name">Done & Let</div>
      <div class="brand-sub">Organisez mieux,vivez mieux</div>
    </div>
    
    <ul class="nav-menu">
      <li class="nav-item">
        <a class="nav-link" href="index.php">
          <span class="nav-icon">📊</span>
          <span>Tableau de bord</span>
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link" href="important.php">
          <span class="nav-icon">⭐</span>
          <span>Important</span>
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link" href="add.php">
          <span class="nav-icon">➕</span>
          <span>Ajouter</span>
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link" href="trash.php">
          <span class="nav-icon">🗑️</span>
          <span>Corbeille</span>
        </a>
      </li>
      
      <div class="nav-sep"></div>
      
      <?php if(isset($_SESSION['user_id'])): ?>
        <li class="nav-item">
          <a class="nav-link" href="logout.php">
            <span class="nav-icon">🚪</span>
            <span>Déconnexion</span>
          </a>
        </li>
      <?php else: ?>
        <li class="nav-item">
          <a class="nav-link" href="login.php">
            <span class="nav-icon">🔑</span>
            <span>Connexion</span>
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="register.php">
            <span class="nav-icon">👤</span>
            <span>Créer un compte</span>
          </a>
        </li>
      <?php endif; ?>
    </ul>
  </aside>

  <main class="main-content">
    <header class="top-bar">
      <div>
        <h1 class="page-title">Modifier la tâche</h1>
        <div class="dashboard-info">
          <span class="stats-badge">📅 Créée: <?= date('d/m/Y H:i', strtotime($task['created_at'])) ?></span>
          <?php if((int)$task['is_starred'] === 1): ?>
            <span class="stats-badge" style="background: #fef3c7; color: #d97706;">⭐ Importante</span>
          <?php endif; ?>
          <?php if(!empty($task['category'])): ?>
            <span class="stats-badge">🏷️ <?= htmlspecialchars($task['category']) ?></span>
          <?php endif; ?>
        </div>
      </div>
      
      <div class="account-section">
        <div class="avatar"><?= strtoupper(substr($_SESSION['username'] ?? 'G', 0, 1)) ?></div>
        <div class="account-info">
          <div class="account-name"><?= htmlspecialchars($_SESSION['username'] ?? 'Invité') ?></div>
          <div class="account-sub"><?= isset($_SESSION['user_id']) ? 'Compte connecté' : 'Mode invité (30 jours)' ?></div>
        </div>
      </div>
    </header>
    
    <div class="content-area">
      <div class="form-container">
        <form action="actions.php" method="POST">
          <input type="hidden" name="id" value="<?= (int)$task['id'] ?>">
          
          <div class="form-group">
            <label class="form-label">Titre *</label>
            <input type="text" name="title" class="form-control" required value="<?= htmlspecialchars($task['title']) ?>">
          </div>
          
          <div class="form-group">
            <label class="form-label">Description</label>
            <textarea name="description" class="form-control" rows="6"><?= htmlspecialchars($task['description'] ?? '') ?></textarea>
          </div>
          
          <div class="form-group">
            <label class="form-label">Catégorie</label>
            <select name="category" class="form-control">
              <option value="">Aucune catégorie</option>
              <?php foreach($categories as $c): ?>
                <option value="<?= $c ?>" <?= ($task['category'] === $c ? 'selected' : '') ?>>
                  <?= $c ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          
          <div class="form-group">
            <label class="form-label">Priorité</label>
            <select name="priority" class="form-control">
              <?php foreach($priorities as $val => $label): ?>
                <option value="<?= $val ?>" <?= (($task['priority'] ?? 'medium') === $val ? 'selected' : '') ?>>
                  <?= htmlspecialchars($label) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          
          <div class="form-group">
            <label class="form-label">Échéance (optionnelle)</label>
            <input type="datetime-local" name="due_date" class="form-control"
                   value="<?= !empty($task['due_date']) ? date('Y-m-d\TH:i', strtotime($task['due_date'])) : '' ?>">
          </div>
          
          <div class="form-actions">
            <button type="submit" name="update_task" class="btn btn-primary">
              💾 Enregistrer
            </button>
            
            <a href="index.php" class="btn btn-secondary">Annuler</a>
            
            <!--  : envoyer à la corbeille -->
            <a href="actions.php?action=delete&id=<?= (int)$task['id'] ?>" class="btn btn-danger">
              🗑️ Envoyer à la corbeille
            </a>
          </div>
        </form>
      </div>
    </div>
  </main>
</div>

</body>
</html>