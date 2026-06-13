<?php
require 'config.php';

$q = trim($_GET['q'] ?? '');
$cat = trim($_GET['cat'] ?? '');
$pri = trim($_GET['pri'] ?? '');
$st  = trim($_GET['st'] ?? '');

$params = []; $types="";
$whereOwner = owner_where_clause($params, $types);
$ownerVal = $params[0];

$where = " $whereOwner AND is_deleted=0 ";
$extraParams = [$ownerVal];
$extraTypes  = $types;

if ($q !== '') {
    $where .= " AND (title LIKE ? OR description LIKE ?) ";
    $like = "%".$q."%";
    $extraTypes .= "ss";
    $extraParams[] = $like;
    $extraParams[] = $like;
}
if ($cat !== '' && in_array($cat, ['Personnel','Travail','Loisir','Autre'], true)) {
    $where .= " AND category = ? ";
    $extraTypes .= "s";
    $extraParams[] = $cat;
}
if ($pri !== '' && in_array($pri, ['low','medium','high'], true)) {
    $where .= " AND priority = ? ";
    $extraTypes .= "s";
    $extraParams[] = $pri;
}
if ($st !== '' && in_array($st, ['pending','completed'], true)) {
    $where .= " AND status = ? ";
    $extraTypes .= "s";
    $extraParams[] = $st;
}

/* Stats global */
$paramsS=[]; $typesS="";
$whereS = owner_where_clause($paramsS, $typesS);
$ownerS = $paramsS[0];

$stmtS = mysqli_prepare($conn, "SELECT
  SUM(status='pending' AND is_deleted=0) AS pending_count,
  SUM(status='completed' AND is_deleted=0) AS completed_count,
  SUM(is_deleted=0) AS total_count
FROM tasks WHERE $whereS");
mysqli_stmt_bind_param($stmtS, $typesS, $ownerS);
mysqli_stmt_execute($stmtS);
$stats = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtS));
mysqli_stmt_close($stmtS);

/* Tasks */
$sql = "SELECT * FROM tasks WHERE $where ORDER BY created_at DESC";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, $extraTypes, ...$extraParams);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Tableau de bord - TaskMaster</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="app-container">
  <!-- Sidebar -->
  <aside class="sidebar">
    <div class="sidebar-header">
      <div class="logo"></div>
      <div class="brand-name">Done & Let</div>
      <div class="brand-sub">Organisez mieux,vivez mieux</div>
    </div>
    
    <ul class="nav-menu">
      <li class="nav-item">
        <a class="nav-link active" href="index.php">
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

  <!-- Main Content -->
  <main class="main-content">
    <header class="top-bar">
      <div>
        <h1 class="page-title">Tableau de bord</h1>
        <div class="dashboard-info">
          <span class="stats-badge">📋 En cours: <?= (int)($stats['pending_count'] ?? 0) ?></span>
          <span class="stats-badge green">✅ Terminées: <?= (int)($stats['completed_count'] ?? 0) ?></span>
          <span class="stats-badge gray">📊 Total: <?= (int)($stats['total_count'] ?? 0) ?></span>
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
      <!-- Filtres -->
      <div class="filters-container">
        <div class="filters-header">
          <div class="filters-title">Filtrer les tâches</div>
          <a href="index.php" class="btn btn-secondary">🔄 Réinitialiser</a>
        </div>
        
        <form method="GET" action="index.php">
          <div class="filters-grid">
            <div class="filter-group">
              <label class="filter-label">Recherche</label>
              <input type="text" name="q" value="<?= htmlspecialchars($q) ?>" 
                     class="filter-input" placeholder="Rechercher une tâche...">
            </div>
            
            <div class="filter-group">
              <label class="filter-label">Catégorie</label>
              <select name="cat" class="filter-select">
                <option value="">Toutes les catégories</option>
                <?php foreach(['Personnel','Travail','Loisir','Autre'] as $c): ?>
                  <option value="<?= $c ?>" <?= ($cat===$c?'selected':'') ?>><?= $c ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            
            <div class="filter-group">
              <label class="filter-label">Priorité</label>
              <select name="pri" class="filter-select">
                <option value="">Toutes les priorités</option>
                <option value="high" <?= ($pri==='high'?'selected':'') ?>>Haute</option>
                <option value="medium" <?= ($pri==='medium'?'selected':'') ?>>Moyenne</option>
                <option value="low" <?= ($pri==='low'?'selected':'') ?>>Basse</option>
              </select>
            </div>
            
            <div class="filter-group">
              <label class="filter-label">Statut</label>
              <select name="st" class="filter-select">
                <option value="">Tous les statuts</option>
                <option value="pending" <?= ($st==='pending'?'selected':'') ?>>En cours</option>
                <option value="completed" <?= ($st==='completed'?'selected':'') ?>>Terminées</option>
              </select>
            </div>
          </div>
          
          <div class="filter-actions">
            <button type="submit" class="btn btn-primary">🔍 Appliquer les filtres</button>
          </div>
        </form>
      </div>
      
      <!-- Liste des tâches -->
      <?php if (mysqli_num_rows($result) == 0): ?>
        <div class="empty-state">
          <div class="empty-icon">📄</div>
          <div class="empty-text">Aucune tâche trouvée</div>
        </div>
      <?php else: ?>
        <div class="cards-grid">
          <?php while($task = mysqli_fetch_assoc($result)): ?>
            <div class="task-card">
              <div class="task-header">
                <div class="task-title <?= ($task['status']==='completed') ? 'completed' : '' ?>">
                  <?= htmlspecialchars($task['title']) ?>
                </div>
                
                <div class="task-actions">
                  <a href="actions.php?action=star&id=<?= (int)$task['id'] ?>&back=index.php" 
                     class="action-btn star" title="Marquer comme important">
                    <?= ((int)$task['is_starred']===1) ? '★' : '☆' ?>
                  </a>
                  
                  <form action="actions.php" method="GET" style="display: inline;">
                    <input type="hidden" name="action" value="toggle">
                    <input type="hidden" name="id" value="<?= (int)$task['id'] ?>">
                    <button type="submit" class="action-btn check" title="Marquer comme terminé">
                      <?= ($task['status']==='completed') ? '✓' : '○' ?>
                    </button>
                  </form>
                  
                  <a href="edit.php?id=<?= (int)$task['id'] ?>" 
                     class="action-btn edit" title="Modifier">
                    ✏️
                  </a>
                  
                  <!--  : envoie directement à la corbeille -->
                  <a href="actions.php?action=delete&id=<?= (int)$task['id'] ?>"
                    class="action-btn delete">
                    🗑️
                  </a>
                </div>
              </div>
              
              <div class="task-tags">
                <?php if(!empty($task['category'])): ?>
                  <span class="tag category">🏷️ <?= htmlspecialchars($task['category']) ?></span>
                <?php endif; ?>
                
                <?php
                  $p = $task['priority'] ?? 'medium';
                  $pLabel = ($p==='high'?'Haute':($p==='low'?'Basse':'Moyenne'));
                  $pClass = 'priority ' . $p;
                ?>
                <span class="tag <?= $pClass ?>">⚡ <?= $pLabel ?></span>
              </div>
              
              <div class="task-meta">
                <span>📅 Créée: <?= date('d/m/Y H:i', strtotime($task['created_at'])) ?></span>
                <?php if(!empty($task['due_date'])): ?>
                  <span>⏰ Échéance: <?= date('d/m/Y H:i', strtotime($task['due_date'])) ?></span>
                <?php endif; ?>
              </div>
              
              <?php if(!empty($task['description'])): ?>
                <div class="task-description">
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