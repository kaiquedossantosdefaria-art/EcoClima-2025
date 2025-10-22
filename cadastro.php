<?php
session_start();
require_once 'config/database.php';

$error = '';
$success = '';

// Obter IP do cliente
$ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $confirm_password = trim($_POST['confirm_password']);
    $full_name = trim($_POST['full_name']);
    $terms = isset($_POST['terms']);

    // Validações
    if (empty($username) || empty($email) || empty($password) || empty($confirm_password) || empty($full_name)) {
        $error = "Por favor, preencha todos os campos.";
    } elseif ($password !== $confirm_password) {
        $error = "As senhas não coincidem.";
    } elseif (strlen($password) < 6) {
        $error = "A senha deve ter pelo menos 6 caracteres.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Email inválido.";
    } elseif (strlen($username) < 3) {
        $error = "Nome de usuário deve ter pelo menos 3 caracteres.";
    } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        $error = "Nome de usuário pode conter apenas letras, números e underline.";
    } elseif (strlen($full_name) < 2) {
        $error = "Nome completo deve ter pelo menos 2 caracteres.";
    } elseif (!$terms) {
        $error = "Você deve aceitar os termos de uso.";
    } else {
        try {
            $userManager = new UserManager();
            
            $userData = [
                'username' => $username,
                'email' => $email,
                'password' => $password,
                'full_name' => $full_name
            ];
            
            $result = $userManager->registerUser($userData);
            
            // Configurar sessão
            $_SESSION['user_id'] = $result['user_id'];
            $_SESSION['username'] = $username;
            $_SESSION['email'] = $email;
            $_SESSION['full_name'] = $full_name;
            $_SESSION['is_verified'] = false; // Aguardando verificação
            
            // Registrar visualização
            $database = new Database();
            $db = $database->getConnection();
            $query = "INSERT INTO view_history (user_id, page_url, page_title, section_viewed) 
                     VALUES (:user_id, 'cadastro', 'Cadastro', 'success')";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':user_id', $result['user_id']);
            $stmt->execute();
            
            // Registrar ação do usuário
            $query = "INSERT INTO user_actions (user_id, action_type, action_details) 
                     VALUES (:user_id, 'account_creation', :details)";
            $stmt = $db->prepare($query);
            $action_details = json_encode(['ip_address' => $ip_address, 'method' => 'email']);
            $stmt->bindParam(':user_id', $result['user_id']);
            $stmt->bindParam(':details', $action_details);
            $stmt->execute();
            
            $success = "Conta criada com sucesso! Bem-vindo(a) ao ClimaVox. Redirecionando...";
            
            // Redirecionar após 3 segundos
            header("refresh:3;url=index.php");
            
        } catch (Exception $e) {
            $error = $e->getMessage();
        }
    }
}

// Verificar se já está logado
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastro - ClimaVox</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&family=Roboto:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/auth.css">
    <link rel="icon" type="image/x-icon" href="images/logosemt.ico">
    <style>
        .password-strength {
            height: 4px;
            border-radius: 2px;
            margin-top: 5px;
            transition: all 0.3s ease;
        }
        .strength-0 { background: #ff4444; width: 20%; }
        .strength-1 { background: #ff8800; width: 40%; }
        .strength-2 { background: #ffbb33; width: 60%; }
        .strength-3 { background: #ffdd44; width: 80%; }
        .strength-4 { background: #99cc00; width: 100%; }
        .strength-5 { background: #00C851; width: 100%; }
        
        .password-requirements {
            font-size: 0.8rem;
            color: #666;
            margin-top: 5px;
        }
        
        .requirement {
            display: flex;
            align-items: center;
            margin: 2px 0;
        }
        
        .requirement.met {
            color: #00C851;
        }
        
        .requirement.unmet {
            color: #ff4444;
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
                <?php if (isset($_SESSION['user_id'])) { ?>
                    <span style="margin-right: 10px; color: var(--neutral-gray);">Olá, <?php echo explode(' ', $username)[0]; ?></span>
                    <a href="logout.php" class="btn btn-outline">Sair</a>
                <?php } else{ ?>
                <a href="login.php" class="btn btn-outline">Entrar</a>
                <a href="cadastro.php" class="btn btn-primary">Cadastrar</a>
                <?php } ?>
            </div>
        </div>
    </header>
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <img src="images/logo.png" alt="ClimaVox Logo">
                <h2>Junte-se ao ClimaVox</h2>
                <p>Crie sua conta e comece a fazer a diferença</p>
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
            
            <form method="POST" class="auth-form" id="registerForm">
                <div class="form-group">
                    <label for="full_name">Nome Completo *</label>
                    <input type="text" id="full_name" name="full_name" 
                           value="<?php echo isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : ''; ?>" 
                           required minlength="2" maxlength="100">
                </div>
                
                <div class="form-group">
                    <label for="username">Nome de Usuário *</label>
                    <input type="text" id="username" name="username" 
                           value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>" 
                           required minlength="3" maxlength="50" pattern="[a-zA-Z0-9_]+"
                           title="Apenas letras, números e underline são permitidos">
                    <small>Será seu identificador único na plataforma</small>
                </div>
                
                <div class="form-group">
                    <label for="email">E-mail *</label>
                    <input type="email" id="email" name="email" 
                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" 
                           required maxlength="100">
                </div>
                
                <div class="form-group">
                    <label for="password">Senha *</label>
                    <input type="password" id="password" name="password" 
                           required minlength="6" maxlength="100">
                    <div class="password-strength" id="passwordStrength"></div>
                    <div class="password-requirements" id="passwordRequirements">
                        <div class="requirement unmet" id="reqLength">✓ Pelo menos 6 caracteres</div>
                        <div class="requirement unmet" id="reqUpper">✓ Letra maiúscula</div>
                        <div class="requirement unmet" id="reqLower">✓ Letra minúscula</div>
                        <div class="requirement unmet" id="reqNumber">✓ Número</div>
                        <div class="requirement unmet" id="reqSpecial">✓ Caractere especial</div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Confirmar Senha *</label>
                    <input type="password" id="confirm_password" name="confirm_password" 
                           required minlength="6" maxlength="100">
                    <div id="passwordMatch" style="font-size: 0.8rem; margin-top: 5px;"></div>
                </div>
                
                <div class="form-options">
                    <label class="checkbox-container">
                        <input type="checkbox" id="terms" name="terms" required 
                               <?php echo isset($_POST['terms']) ? 'checked' : ''; ?>>
                        <span class="checkmark"></span>
                        <p>
                        Concordo com os <a href="termos.php" target="_blank">Termos de Uso</a> e 
                        <a href="privacidade.php" target="_blank">Política de Privacidade</a>
            </p>
                    </label>
                </div>
                
                <button type="submit" class="btn btn-primary btn-full" id="submitBtn">Criar Minha Conta</button>
            </form>
            
            <div class="auth-footer">
                <p>Já tem uma conta? <a href="login.php">Fazer Login</a></p>
            </div>
            
            <div class="security-info">
                <small>
                    <i>🔒</i> Suas informações estão seguras conosco. 
                    Usamos criptografia avançada para proteger seus dados.
                </small>
            </div>
        </div>
    </div>

    <script>
        // Elementos DOM
        const passwordInput = document.getElementById('password');
        const confirmPasswordInput = document.getElementById('confirm_password');
        const passwordStrength = document.getElementById('passwordStrength');
        const passwordMatch = document.getElementById('passwordMatch');
        const submitBtn = document.getElementById('submitBtn');
        
        // Requisitos de senha
        const requirements = {
            length: document.getElementById('reqLength'),
            upper: document.getElementById('reqUpper'),
            lower: document.getElementById('reqLower'),
            number: document.getElementById('reqNumber'),
            special: document.getElementById('reqSpecial')
        };
        
        // Validar senha em tempo real
        passwordInput.addEventListener('input', function() {
            const password = this.value;
            const strength = checkPasswordStrength(password);
            updatePasswordStrength(strength);
            updatePasswordRequirements(password);
            validateForm();
        });
        
        // Validar confirmação de senha
        confirmPasswordInput.addEventListener('input', function() {
            validatePasswordMatch();
            validateForm();
        });
        
        // Validar outros campos
        document.querySelectorAll('input').forEach(input => {
            input.addEventListener('input', validateForm);
        });
        
        function checkPasswordStrength(password) {
            let strength = 0;
            
            // Comprimento
            if (password.length >= 8) strength++;
            // Letra maiúscula
            if (/[A-Z]/.test(password)) strength++;
            // Letra minúscula
            if (/[a-z]/.test(password)) strength++;
            // Número
            if (/[0-9]/.test(password)) strength++;
            // Caractere especial
            if (/[^A-Za-z0-9]/.test(password)) strength++;
            
            return strength;
        }
        
        function updatePasswordStrength(strength) {
            const strengthClasses = ['strength-0', 'strength-1', 'strength-2', 'strength-3', 'strength-4', 'strength-5'];
            passwordStrength.className = 'password-strength ' + strengthClasses[strength];
        }
        
        function updatePasswordRequirements(password) {
            // Comprimento
            requirements.length.className = password.length >= 6 ? 'requirement met' : 'requirement unmet';
            // Maiúscula
            requirements.upper.className = /[A-Z]/.test(password) ? 'requirement met' : 'requirement unmet';
            // Minúscula
            requirements.lower.className = /[a-z]/.test(password) ? 'requirement met' : 'requirement unmet';
            // Número
            requirements.number.className = /[0-9]/.test(password) ? 'requirement met' : 'requirement unmet';
            // Especial
            requirements.special.className = /[^A-Za-z0-9]/.test(password) ? 'requirement met' : 'requirement unmet';
        }
        
        function validatePasswordMatch() {
            const password = passwordInput.value;
            const confirm = confirmPasswordInput.value;
            
            if (confirm === '') {
                passwordMatch.textContent = '';
                passwordMatch.style.color = '';
            } else if (password === confirm) {
                passwordMatch.textContent = '✓ Senhas coincidem';
                passwordMatch.style.color = '#00C851';
            } else {
                passwordMatch.textContent = '✗ Senhas não coincidem';
                passwordMatch.style.color = '#ff4444';
            }
        }
        
        function validateForm() {
            const password = passwordInput.value;
            const confirm = confirmPasswordInput.value;
            const terms = document.getElementById('terms').checked;
            const allFilled = Array.from(document.querySelectorAll('input[required]'))
                .every(input => input.value.trim() !== '');
            
            const passwordValid = password.length >= 6 && password === confirm;
            const formValid = allFilled && passwordValid && terms;
            
            submitBtn.disabled = !formValid;
        }
        
        // Mostrar/ocultar senha
        function setupPasswordToggle(inputId) {
            const input = document.getElementById(inputId);
            const toggle = document.createElement('span');
            toggle.innerHTML = '👁️';
            toggle.style.cursor = 'pointer';
            toggle.style.marginLeft = '10px';
            toggle.title = 'Mostrar/ocultar senha';
            
            toggle.addEventListener('click', function() {
                if (input.type === 'password') {
                    input.type = 'text';
                    toggle.innerHTML = '👁️‍🗨️';
                } else {
                    input.type = 'password';
                    toggle.innerHTML = '👁️';
                }
            });
            
            input.parentNode.appendChild(toggle);
        }
        
        // Configurar toggles para ambos os campos de senha
        setupPasswordToggle('password');
        setupPasswordToggle('confirm_password');
        
        // Prevenir múltiplos envios
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            if (submitBtn.disabled) {
                e.preventDefault();
                return;
            }
            
            submitBtn.disabled = true;
            submitBtn.innerHTML = 'Criando conta...';
        });
        
        // Validar form inicialmente
        validateForm();
        validatePasswordMatch();
    </script>
</body>
</html>