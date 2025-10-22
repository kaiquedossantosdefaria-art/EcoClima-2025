document.addEventListener('DOMContentLoaded', function() {
    // Verifica se estamos na página de login
    const loginForm = document.getElementById('login-form');
    if (loginForm) {
        loginForm.addEventListener('submit', handleLogin);
    }

    // Verifica se estamos na página de cadastro
    const registerForm = document.getElementById('register-form');
    if (registerForm) {
        registerForm.addEventListener('submit', handleRegister);
        
        // Validação de confirmação de senha
        const passwordInput = document.getElementById('password');
        const confirmPasswordInput = document.getElementById('confirm-password');
        
        if (passwordInput && confirmPasswordInput) {
            confirmPasswordInput.addEventListener('input', function() {
                if (passwordInput.value !== confirmPasswordInput.value) {
                    confirmPasswordInput.setCustomValidity('As senhas não coincidem');
                } else {
                    confirmPasswordInput.setCustomValidity('');
                }
            });
        }
    }

    // Verifica se o usuário já está logado e redireciona
    if (appDB.isLoggedIn() && (window.location.pathname.endsWith('login.php') || window.location.pathname.endsWith('cadastro.php'))) {
        window.location.href = 'index.php';
    }
});

function handleLogin(e) {
    e.preventDefault();
    
    const email = document.getElementById('email').value;
    const password = document.getElementById('password').value;
    const remember = document.getElementById('remember').checked;
    
    try {
        // Verifica as credenciais
        const user = appDB.getUserByEmail(email);
        
        if (!user || user.password !== password) {
            showMessage('Email ou senha incorretos', 'error');
            return;
        }
        
        // Cria uma sessão
        const session = appDB.createSession(user.id);
        
        // Armazena o token
        if (remember) {
            localStorage.setItem('auth_token', session.token);
        } else {
            sessionStorage.setItem('auth_token', session.token);
        }
        
        showMessage('Login realizado com sucesso!', 'success');
        
        // Redireciona após um breve delay
        setTimeout(() => {
            window.location.href = 'index.php';
        }, 1000);
        
    } catch (error) {
        showMessage('Erro ao realizar login: ' + error.message, 'error');
    }
}

function handleRegister(e) {
    e.preventDefault();
    
    const name = document.getElementById('name').value;
    const email = document.getElementById('email').value;
    const password = document.getElementById('password').value;
    const confirmPassword = document.getElementById('confirm-password').value;
    const terms = document.getElementById('terms').checked;
    
    // Validações
    if (!terms) {
        showMessage('Você deve aceitar os termos de uso', 'error');
        return;
    }
    
    if (password !== confirmPassword) {
        showMessage('As senhas não coincidem', 'error');
        return;
    }
    
    if (password.length < 6) {
        showMessage('A senha deve ter pelo menos 6 caracteres', 'error');
        return;
    }
    
    try {
        // Cria o usuário
        const user = appDB.createUser({
            name: name,
            email: email,
            password: password
        });
        
        // Cria uma sessão automaticamente
        const session = appDB.createSession(user.id);
        localStorage.setItem('auth_token', session.token);
        
        showMessage('Conta criada com sucesso! Redirecionando...', 'success');
        
        // Redireciona após um breve delay
        setTimeout(() => {
            window.location.href = 'index.php';
        }, 1500);
        
    } catch (error) {
        showMessage('Erro ao criar conta: ' + error.message, 'error');
    }
}

function showMessage(message, type) {
    // Remove mensagens existentes
    const existingMessages = document.querySelectorAll('.auth-message');
    existingMessages.forEach(msg => msg.remove());
    
    // Cria a nova mensagem
    const messageDiv = document.createElement('div');
    messageDiv.className = `auth-message auth-message-${type}`;
    messageDiv.textContent = message;
    
    // Estilos para a mensagem
    messageDiv.style.padding = '10px 15px';
    messageDiv.style.margin = '15px 0';
    messageDiv.style.borderRadius = '4px';
    messageDiv.style.fontWeight = '500';
    
    if (type === 'success') {
        messageDiv.style.backgroundColor = 'rgba(52, 168, 83, 0.1)';
        messageDiv.style.color = '#2e7d32';
        messageDiv.style.border = '1px solid #c8e6c9';
    } else {
        messageDiv.style.backgroundColor = 'rgba(211, 47, 47, 0.1)';
        messageDiv.style.color = '#c62828';
        messageDiv.style.border = '1px solid #ffcdd2';
    }
    
    // Insere a mensagem no formulário
    const form = document.querySelector('.auth-form');
    if (form) {
        form.insertBefore(messageDiv, form.firstChild);
    } else {
        const authHeader = document.querySelector('.auth-header');
        if (authHeader) {
            authHeader.parentNode.insertBefore(messageDiv, authHeader.nextSibling);
        }
    }
    
    // Remove a mensagem após 5 segundos
    setTimeout(() => {
        if (messageDiv.parentNode) {
            messageDiv.parentNode.removeChild(messageDiv);
        }
    }, 5000);
}