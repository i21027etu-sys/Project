<?php
require 'config.php';

$params = []; $types="";
$whereOwner = owner_where_clause($params, $types);
$ownerVal = $params[0];

$sql = "SELECT * FROM tasks WHERE $whereOwner AND is_deleted=1 ORDER BY COALESCE(deleted_at, created_at) DESC";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, $types, $ownerVal);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$priorities = ['high'=>'Haute','medium'=>'Moyenne','low'=>'Basse'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Corbeille - TaskMaster</title>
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
        <a class="nav-link active" href="trash.php">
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
        <h1 class="page-title" style="color: var(--danger);">Corbeille</h1>
        <div class="dashboard-info">
          <span class="stats-badge" style="background: #fee2e2; color: #dc2626;">🗑️ Tâches supprimées</span>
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
      <?php if (mysqli_num_rows($result) == 0): ?>
        <div class="empty-state">
          <div class="empty-icon">🗑️</div>
          <div class="empty-text">La corbeille est vide</div>
        </div>
      <?php else: ?>
        <div class="cards-grid">
          <?php while($task = mysqli_fetch_assoc($result)): ?>
            <div class="task-card" style="border: 2px dashed var(--danger); opacity: 0.85;">
              <div class="task-header">
                <div class="task-title" style="text-decoration: line-through; color: var(--gray);">
                  <?= htmlspecialchars($task['title']) ?>
                </div>
                
                <div class="task-actions" style="opacity: 1;">
                  <!-- ♻️ Restaurer -->
                  <a href="actions.php?action=restore&id=<?= (int)$task['id'] ?>" 
                     class="action-btn edit" title="Restaurer">
                    ↩️
                  </a>

                  <!-- ❌ Supprimer définitivement -->
                  <a href="actions.php?action=permanent_delete&id=<?= (int)$task['id'] ?>"
                     class="action-btn delete" title="Supprimer définitivement">
                    ❌
                  </a>
                </div>
              </div>
              
              <div class="task-tags">
                <?php if(!empty($task['category'])): ?>
                  <span class="tag category">🏷️ <?= htmlspecialchars($task['category']) ?></span>
                <?php endif; ?>
                
                <?php
                  $p = $task['priority'] ?? 'medium';
                  $pLabel = $priorities[$p] ?? 'Moyenne';
                  $pClass = 'priority ' . $p;
                ?>
                <span class="tag <?= $pClass ?>">⚡ <?= htmlspecialchars($pLabel) ?></span>
              </div>
              
              <div class="task-meta">
                <span>📅 Créée: <?= date('d/m/Y H:i', strtotime($task['created_at'])) ?></span>
                <?php if(!empty($task['deleted_at'])): ?>
                  <span>🗑️ Mise à la corbeille: <?= date('d/m/Y H:i', strtotime($task['deleted_at'])) ?></span>
                <?php endif; ?>
              </div>
              
              <?php if(!empty($task['description'])): ?>
                <div class="task-description" style="background: #fef2f2;">
                  <?= nl2br(htmlspecialchars($task['description'])) ?>
                </div>
              <?php endif; ?>
            </div>
          <?php endwhile; ?>
        </div>
      <?php endif; ?>
    </div>
  </main>
</div>

</body>
</html>
<?php mysqli_stmt_close($stmt); ?>