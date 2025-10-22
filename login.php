<?php
session_start();
require_once 'config/database.php';

$error = '';
$success = '';

// Obter IP e User Agent do cliente
$ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $remember = isset($_POST['remember']);

    if (!empty($email) && !empty($password)) {
        try {
            $userManager = new UserManager();
            $result = $userManager->loginUser($email, $password, $ip_address, $user_agent);
            
            // Login bem-sucedido
            $user = $result['user'];
            $session_token = $result['session_token'];
            
            // Armazenar dados na sessão
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['is_verified'] = $user['is_verified'];
            $_SESSION['session_token'] = $session_token;
            
            // Se "Lembrar-me" estiver marcado, criar cookie
            if ($remember) {
                setcookie('ecoclima_remember', $session_token, time() + (30 * 24 * 60 * 60), "/", "", true, true);
            }
            
            // Registrar visualização
            $database = new Database();
            $db = $database->getConnection();
            $query = "INSERT INTO view_history (user_id, page_url, page_title, section_viewed) 
                     VALUES (:user_id, 'login', 'Login', 'success')";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':user_id', $user['id']);
            $stmt->execute();
            
            $success = "Login realizado com sucesso! Redirecionando...";
            
            // Redirecionar após 2 segundos
            header("refresh:2;url=index.php");
            
        } catch (Exception $e) {
            $error = $e->getMessage();
        }
    } else {
        $error = "Por favor, preencha todos os campos.";
    }
}

// Verificar se já está logado
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// Verificar cookie de "Lembrar-me"
if (isset($_COOKIE['ecoclima_remember']) && !isset($_SESSION['user_id'])) {
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        $query = "SELECT u.* FROM user_sessions us 
                 JOIN users u ON us.user_id = u.id 
                 WHERE us.session_token = :token AND us.expires_at > NOW() AND u.is_active = TRUE";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':token', $_COOKIE['ecoclima_remember']);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $user = $stmt->fetch();
            
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['is_verified'] = $user['is_verified'];
            $_SESSION['session_token'] = $_COOKIE['ecoclima_remember'];
            
            // Atualizar última atividade
            $query = "UPDATE user_sessions SET last_activity = NOW() WHERE session_token = :token";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':token', $_COOKIE['ecoclima_remember']);
            $stmt->execute();
            
            header("Location: index.php");
            exit();
        }
    } catch (Exception $e) {
        // Cookie inválido, apenas ignorar
        setcookie('ecoclima_remember', '', time() - 3600, "/");
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - EcoClima</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&family=Roboto:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/auth.css">
    <link rel="icon" type="image/x-icon" href="images/logosemt.ico">
    <style>
        .security-info {
            background: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 5px;
            padding: 10px;
            margin-top: 15px;
            font-size: 0.8rem;
            color: #6c757d;
        }
        .password-strength {
            margin-top: 5px;
            height: 4px;
            border-radius: 2px;
            transition: all 0.3s ease;
        }
    </style>
</head>
<body>
<header>
        <div class="container header-container">
            <div class="logo">
                <img src="images/logo.png" alt="EcoClima Logo">
                <h1>EcoClima</h1>
            </div>
            
            <nav>
                <ul>
                    <li><a href="index.php">Início</a></li>
                    <li><a href="index.php#dashboard">Dashboard</a></li>
                    <li><a href="doacoes.php">Doações</a></li>
                    <li><a href="sobre.php">Sobre</a></li>
                    <li><a href="aj.php">Como Ajudar</a></li>
                </ul>
            </nav>
            
            <div class="auth-buttons">
                    <a href="login.php" class="btn btn-outline">Entrar</a>
                    <a href="cadastro.php" class="btn btn-primary">Cadastrar</a>
            </div>
        </div>
    </header>

    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <img src="images/logo.png" alt="EcoClima Logo">
                <h2>Entrar no EcoClima</h2>
                <p>Digite suas credenciais para acessar sua conta</p>
            </div>
            
            <?php if ($error): ?>
            <div class="auth-message auth-message-error">
                <strong>Erro:</strong> <?php echo htmlspecialchars($error); ?>
            </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
            <div class="auth-message auth-message-success">
                <?php echo htmlspecialchars($success); ?>
            </div>
            <?php endif; ?>
            
            <form method="POST" class="auth-form">
                <div class="form-group">
                    <label for="email">E-mail</label>
                    <input type="email" id="email" name="email" 
                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" 
                           required autofocus>
                </div>
                
                <div class="form-group">
                    <label for="password">Senha</label>
                    <input type="password" id="password" name="password" required>
                    <div class="password-actions">
                        <a href="recuperar-senha.php" class="forgot-password-link">Esqueceu a senha?</a>
                    </div>
                </div>
                
                <div class="form-options">
                    <label class="checkbox-container">
                        <input type="checkbox" id="remember" name="remember" <?php echo isset($_POST['remember']) ? 'checked' : ''; ?>>
                        <span class="checkmark"></span>
                        Manter-me conectado
                    </label>
                </div>
                
                <button type="submit" class="btn btn-primary btn-full">Entrar</button>
            </form>
            
            <div class="auth-footer">
                <p>Não tem uma conta? <a href="cadastro.php">Cadastre-se agora</a></p>
            </div>
            
            <div class="security-info">
                <small>
                    <i>🔒</i> Sua segurança é nossa prioridade. 
                    Usamos criptografia avançada para proteger seus dados.
                </small>
            </div>
        </div>
    </div>

    <script>
        // Mostrar/ocultar senha
        document.addEventListener('DOMContentLoaded', function() {
            const passwordInput = document.getElementById('password');
            const togglePassword = document.createElement('span');
            togglePassword.innerHTML = '👁️';
            togglePassword.style.cursor = 'pointer';
            togglePassword.style.marginLeft = '10px';
            togglePassword.title = 'Mostrar/ocultar senha';
            
            togglePassword.addEventListener('click', function() {
                if (passwordInput.type === 'password') {
                    passwordInput.type = 'text';
                    togglePassword.innerHTML = '👁️‍🗨️';
                } else {
                    passwordInput.type = 'password';
                    togglePassword.innerHTML = '👁️';
                }
            });
            
            // Adicionar após o campo de senha
            passwordInput.parentNode.appendChild(togglePassword);
        });

        // Prevenir múltiplos envios
        document.querySelector('form').addEventListener('submit', function(e) {
            const submitBtn = this.querySelector('button[type="submit"]');
            submitBtn.disabled = true;
            submitBtn.innerHTML = 'Entrando...';
        });
    </script>
</body>
</html>