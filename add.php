<?php require 'config.php'; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Ajouter une tâche - TaskMaster</title>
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
        <a class="nav-link active" href="add.php">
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
        <h1 class="page-title">Ajouter une nouvelle tâche</h1>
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
          <div class="form-group">
            <label class="form-label">Titre *</label>
            <input type="text" name="title" class="form-control" required placeholder="Ex : Réviser le cours de PHP">
          </div>
          
          <div class="form-group">
            <label class="form-label">Description</label>
            <textarea name="description" class="form-control" rows="5" placeholder="Détails optionnels..."></textarea>
          </div>
          
          <div class="form-group">
            <label class="form-label">Catégorie</label>
            <select name="category" class="form-control">
              <option value="">Sélectionner une catégorie</option>
              <option value="Personnel">Personnel</option>
              <option value="Travail">Travail</option>
              <option value="Loisir">Loisir</option>
              <option value="Autre">Autre</option>
            </select>
          </div>
          
          <div class="form-group">
            <label class="form-label">Priorité</label>
            <select name="priority" class="form-control">
              <option value="high">Haute priorité</option>
              <option value="medium" selected>Priorité moyenne</option>
              <option value="low">Basse priorité</option>
            </select>
          </div>
          
          <div class="form-group">
            <label class="form-label">Date d'échéance (optionnelle)</label>
            <input type="datetime-local" name="due_date" class="form-control">
          </div>
          
          <div class="form-actions">
            <button type="submit" name="add_task" class="btn btn-primary">
              ➕ Ajouter la tâche
            </button>
            <a href="index.php" class="btn btn-secondary">Annuler</a>
          </div>
        </form>
      </div>
    </div>
  </main>
</div>

</body>
</html>