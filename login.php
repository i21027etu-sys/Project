<?php
require 'config.php';
$error = '';

if (isset($_SESSION['user_id']) && $_SESSION['user_id'] > 0) {
    header("Location: index.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($login !== '' && $password !== '') {
        $stmt = mysqli_prepare($conn, "SELECT id, username, password FROM users WHERE username = ? OR email = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "ss", $login, $login);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);

        if ($user = mysqli_fetch_assoc($res)) {
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = (int)$user['id'];
                $_SESSION['username'] = $user['username'];
                
                $up = mysqli_prepare($conn, "UPDATE users SET last_login = NOW() WHERE id = ?");
                mysqli_stmt_bind_param($up, "i", $user['id']);
                mysqli_stmt_execute($up);
                mysqli_stmt_close($up);
                
                header("Location: index.php");
                exit();
            } else {
                $error = "Mot de passe incorrect.";
            }
        } else {
            $error = "Compte introuvable.";
        }
        mysqli_stmt_close($stmt);
    } else {
        $error = "Veuillez remplir tous les champs.";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Connexion - TaskMaster</title>
  <link rel="stylesheet" href="style.css">
</head>
<body class="auth-container">
  <div class="auth-card">
    <div class="auth-logo">
      <div class="logo" style="margin: 0 auto 20px;"></div>
    </div>
    
    <h2 class="auth-title">Connexion</h2>
    
    <?php if ($error): ?>
      <div class="error-message"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    
    <form method="POST" action="login.php">
      <div class="form-group">
        <label class="form-label">Nom d'utilisateur ou Email</label>
        <input type="text" name="login" class="form-control" required autofocus placeholder="username ou email">
      </div>
      
      <div class="form-group">
        <label class="form-label">Mot de passe</label>
        <input type="password" name="password" class="form-control" required placeholder="••••••••">
      </div>
      
      <button type="submit" class="btn btn-primary" style="width: 100%;">
        🔑 Se connecter
      </button>
    </form>
    
    <div class="auth-footer">
      Pas encore de compte ?
      <a class="auth-link" href="register.php">Créer un compte</a>
      <br><br>
      <a class="auth-link" href="index.php">Continuer en mode invité</a>
    </div>
  </div>
</body>
</html>