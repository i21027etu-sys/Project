<?php
require 'config.php';
$error = '';

if (isset($_SESSION['user_id']) && $_SESSION['user_id'] > 0) {
    header("Location: index.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if ($username === '' || $email === '' || $password === '' || $confirm === '') {
        $error = "Tous les champs sont requis.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Email invalide.";
    } elseif (strlen($password) < 6) {
        $error = "Le mot de passe doit contenir au moins 6 caractères.";
    } elseif ($password !== $confirm) {
        $error = "La confirmation du mot de passe ne correspond pas.";
    } else {
        $check = mysqli_prepare($conn, "SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1");
        mysqli_stmt_bind_param($check, "ss", $username, $email);
        mysqli_stmt_execute($check);
        $res = mysqli_stmt_get_result($check);

        if (mysqli_fetch_assoc($res)) {
            $error = "Nom d'utilisateur ou email déjà utilisé.";
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $ins = mysqli_prepare($conn, "INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
            mysqli_stmt_bind_param($ins, "sss", $username, $email, $hashed);

            if (mysqli_stmt_execute($ins)) {
                mysqli_stmt_close($ins);
                mysqli_stmt_close($check);
                header("Location: login.php");
                exit();
            } else {
                $error = "Erreur technique. Réessayez plus tard.";
            }
            mysqli_stmt_close($ins);
        }
        mysqli_stmt_close($check);
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Inscription - TaskMaster</title>
  <link rel="stylesheet" href="style.css">
</head>
<body class="auth-container">
  <div class="auth-card">
    <div class="auth-logo">
      <div class="logo" style="margin: 0 auto 20px;"></div>
    </div>
    
    <h2 class="auth-title">Créer un compte</h2>
    
    <?php if ($error): ?>
      <div class="error-message"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    
    <form method="POST" action="register.php">
      <div class="form-group">
        <label class="form-label">Nom d'utilisateur</label>
        <input type="text" name="username" class="form-control" required value="<?= htmlspecialchars($username ?? '') ?>" placeholder="Ex : jemila">
      </div>
      
      <div class="form-group">
        <label class="form-label">Email</label>
        <input type="email" name="email" class="form-control" required value="<?= htmlspecialchars($email ?? '') ?>" placeholder="Ex : nom@gmail.com">
      </div>
      
      <div class="form-group">
        <label class="form-label">Mot de passe</label>
        <input type="password" name="password" class="form-control" required placeholder="Minimum 6 caractères">
      </div>
      
      <div class="form-group">
        <label class="form-label">Confirmer le mot de passe</label>
        <input type="password" name="confirm_password" class="form-control" required placeholder="Retapez le mot de passe">
      </div>
      
      <button type="submit" class="btn btn-primary" style="width: 100%;">
        👤 S'inscrire
      </button>
    </form>
    
    <div class="auth-footer">
      Déjà membre ?
      <a class="auth-link" href="login.php">Se connecter</a>
      <br><br>
      <a class="auth-link" href="index.php">Continuer en mode invité</a>
    </div>
  </div>
</body>
</html>