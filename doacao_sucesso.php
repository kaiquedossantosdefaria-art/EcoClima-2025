<?php
session_start();
require_once 'config/database.php';

// Verificar se usuário está logado
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$transaction_id = $_GET['transaction_id'] ?? '';

// Buscar detalhes da doação
$donation = null;
if ($transaction_id) {
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        $query = "SELECT d.*, p.title as project_title 
                 FROM donations d 
                 LEFT JOIN donation_projects p ON d.project_id = p.id 
                 WHERE d.transaction_id = :transaction_id AND d.user_id = :user_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':transaction_id', $transaction_id);
        $stmt->bindParam(':user_id', $_SESSION['user_id']);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $donation = $stmt->fetch();
        }
    } catch (Exception $e) {
        // Continuar mesmo sem detalhes
        error_log("Erro ao buscar doação: " . $e->getMessage());
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doação Realizada - EcoClima</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&family=Roboto:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <link rel="icon" type="image/x-icon" href="images/logosemt.ico">
    <style>
        .success-container {
            max-width: 600px;
            margin: 0 auto;
            padding: 60px 20px;
            text-align: center;
        }
        
        .success-icon {
            font-size: 4rem;
            margin-bottom: 20px;
        }
        
        .success-card {
            background: white;
            border-radius: 15px;
            padding: 40px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            margin: 30px 0;
        }
        
        .impact-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 20px;
            margin: 30px 0;
        }
        
        .stat-item {
            padding: 20px;
            background: var(--light-green);
            border-radius: 10px;
            text-align: center;
        }
        
        .next-steps {
            background: var(--light-blue);
            padding: 25px;
            border-radius: 10px;
            margin: 30px 0;
            text-align: left;
        }
        
        .share-buttons {
            display: flex;
            gap: 10px;
            justify-content: center;
            margin: 20px 0;
            flex-wrap: wrap;
        }
        
        .share-btn {
            padding: 10px 20px;
            border: 1px solid #ddd;
            border-radius: 5px;
            background: white;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .share-btn:hover {
            background: #f5f5f5;
            transform: translateY(-2px);
        }
        
        .donation-details {
            margin-bottom: 30px;
        }
        
        .amount-display {
            font-size: 2.5rem;
            color: var(--primary-green);
            font-weight: bold;
            margin: 15px 0;
        }
        
        @keyframes fall {
            to {
                transform: translateY(100vh) rotate(360deg);
                opacity: 0;
            }
        }
        
        .confetti {
            position: absolute;
            width: 10px;
            height: 10px;
            border-radius: 50%;
            pointer-events: none;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header>
        <div class="container header-container">
            <div class="logo">
                <img src="images/logo.png" alt="EcoClima Logo">
                <h1>EcoClima</h1>
            </div>
            
            <nav>
                <ul>
                    <li><a href="index.php">Início</a></li>
                    <li><a href="doacoes.php">Doações</a></li>
                    <li><a href="sobre.php">Sobre</a></li>
                </ul>
            </nav>
            
            <div class="auth-buttons">
                <span style="margin-right: 10px; color: var(--neutral-gray);">Olá, <?php echo explode(' ', $_SESSION['username'])[0]; ?></span>
                <a href="logout.php" class="btn btn-outline">Sair</a>
            </div>
        </div>
    </header>

    <section class="success-section">
        <div class="container success-container">
            <div class="success-icon">🎉</div>
            <h1>Doação Realizada com Sucesso!</h1>
            <p>Obrigado por fazer a diferença no combate às mudanças climáticas</p>
            
            <div class="success-card">
                <?php if ($donation): ?>
                <div class="donation-details">
                    <h3>Resumo da Sua Doação</h3>
                    <div class="amount-display">
                        R$ <?php echo number_format($donation['amount'], 2, ',', '.'); ?>
                    </div>
                    
                    <p><strong>Projeto:</strong> 
                        <?php echo $donation['project_title'] ? htmlspecialchars($donation['project_title']) : 'Doação Geral'; ?>
                    </p>
                    <p><strong>ID da Transação:</strong> <?php echo htmlspecialchars($donation['transaction_id']); ?></p>
                    <p><strong>Data:</strong> <?php echo date('d/m/Y H:i', strtotime($donation['donation_date'])); ?></p>
                    <p><strong>Método de Pagamento:</strong> 
                        <?php 
                        $payment_methods = [
                            'pix' => 'PIX',
                            'cartao' => 'Cartão',
                            'boleto' => 'Boleto'
                        ];
                        echo $payment_methods[$donation['payment_method']] ?? ucfirst($donation['payment_method']);
                        ?>
                    </p>
                </div>
                <?php else: ?>
                <div class="donation-details">
                    <h3>Sua Doação foi Processada</h3>
                    <p>Obrigado pela sua contribuição! Sua doação foi registrada com sucesso.</p>
                    <?php if ($transaction_id): ?>
                    <p><strong>ID da Transação:</strong> <?php echo htmlspecialchars($transaction_id); ?></p>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                
                <div class="impact-stats">
                    <div class="stat-item">
                        <div style="font-size: 1.5rem; font-weight: bold;">🌱</div>
                        <div>+<?php echo floor(($donation['amount'] ?? 50) / 5); ?> Árvores</div>
                    </div>
                    <div class="stat-item">
                        <div style="font-size: 1.5rem; font-weight: bold;">⚡</div>
                        <div>Energia Limpa</div>
                    </div>
                    <div class="stat-item">
                        <div style="font-size: 1.5rem; font-weight: bold;">📊</div>
                        <div><?php echo floor(($donation['amount'] ?? 50) / 10); ?> kg CO₂</div>
                    </div>
                </div>
            </div>
            
            <div class="next-steps">
                <h3>Próximos Passos</h3>
                <ul>
                    <li>📧 Você receberá um e-mail de confirmação em breve</li>
                    <li>📊 Acompanhe o impacto da sua doação em seu perfil</li>
                    <li>🌍 Continue fazendo a diferença com ações sustentáveis</li>
                    <li>⭐ Você ganhou <?php echo intval($donation['amount'] ?? 50); ?> pontos por esta doação!</li>
                </ul>
            </div>
            
            <div class="share-buttons">
                <button class="share-btn" onclick="shareOnSocial('twitter')">🐦 Twitter</button>
                <button class="share-btn" onclick="shareOnSocial('facebook')">📘 Facebook</button>
                <button class="share-btn" onclick="shareOnSocial('whatsapp')">💬 WhatsApp</button>
                <button class="share-btn" onclick="shareOnSocial('linkedin')">💼 LinkedIn</button>
            </div>
            
            <div style="margin-top: 30px;">
                <a href="index.php" class="btn btn-primary">Voltar ao Início</a>
                <a href="doacoes.php" class="btn btn-outline" style="margin-left: 10px;">Fazer Nova Doação</a>
            </div>
        </div>
    </section>

    <footer>
        <div class="container">
            <div class="footer-content">
                <div class="footer-column">
                    <h3>EcoClima</h3>
                    <p>Dando voz aos dados. Impulsionando a ação.</p>
                </div>
                
                <div class="footer-column">
                    <h3>Links Rápidos</h3>
                    <ul>
                        <li><a href="index.php">Início</a></li>
                        <li><a href="doacoes.php">Doações</a></li>
                        <li><a href="sobre.php">Sobre</a></li>
                    </ul>
                </div>
                
                <div class="footer-column">
                    <h3>Contato</h3>
                    <p>Email: doacoes@ecoclima.org</p>
                    <p>Telefone: (12) 3456-7890</p>
                </div>
            </div>
            
            <div class="copyright">
                <p>&copy; 2023 EcoClima - Juntos pelo clima!</p>
            </div>
        </div>
    </footer>

    <script>
        function shareOnSocial(platform) {
            const message = `Acabei de fazer uma doação para o EcoClima e estou ajudando a combater as mudanças climáticas! 🌍💚 Junte-se a mim: `;
            const url = window.location.origin;
            const amount = <?php echo $donation['amount'] ?? 50; ?>;
            
            let shareUrl = '';
            let fullMessage = `${message} R$ ${amount.toFixed(2)} doados para um planeta mais verde! ${url}`;
            
            switch(platform) {
                case 'twitter':
                    shareUrl = `https://twitter.com/intent/tweet?text=${encodeURIComponent(fullMessage)}`;
                    break;
                case 'facebook':
                    shareUrl = `https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(url)}&quote=${encodeURIComponent(fullMessage)}`;
                    break;
                case 'whatsapp':
                    shareUrl = `https://wa.me/?text=${encodeURIComponent(fullMessage)}`;
                    break;
                case 'linkedin':
                    shareUrl = `https://www.linkedin.com/sharing/share-offsite/?url=${encodeURIComponent(url)}&summary=${encodeURIComponent(fullMessage)}`;
                    break;
            }
            
            if (shareUrl) {
                window.open(shareUrl, '_blank', 'width=600,height=400');
            }
        }
        
        // Confetti celebration
        document.addEventListener('DOMContentLoaded', function() {
            createConfetti();
        });
        
        function createConfetti() {
            const colors = ['#ff6b6b', '#4ecdc4', '#45b7d1', '#96ceb4', '#feca57', '#ff9ff3', '#f368e0'];
            const container = document.querySelector('.success-section');
            
            for (let i = 0; i < 80; i++) {
                const confetti = document.createElement('div');
                confetti.className = 'confetti';
                confetti.style.background = colors[Math.floor(Math.random() * colors.length)];
                confetti.style.left = Math.random() * 100 + '%';
                confetti.style.top = '-20px';
                confetti.style.opacity = Math.random() * 0.7 + 0.3;
                confetti.style.animation = `fall ${Math.random() * 3 + 2}s linear forwards`;
                confetti.style.animationDelay = Math.random() * 2 + 's';
                
                container.appendChild(confetti);
                
                // Remover após animação
                setTimeout(() => {
                    if (confetti.parentNode) {
                        confetti.parentNode.removeChild(confetti);
                    }
                }, 5000);
            }
        }
        
        // Efeito de digitação no título
        document.addEventListener('DOMContentLoaded', function() {
            const title = document.querySelector('h1');
            if (title) {
                title.style.opacity = '0';
                setTimeout(() => {
                    title.style.transition = 'opacity 1s ease-in';
                    title.style.opacity = '1';
                }, 500);
            }
        });
    </script>
</body>
</html>