<<?php
session_start();
require_once 'config/database.php';

// Verificar se usuário está logado
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

$error = '';
$success = '';

// Processar redirecionamento para checkout
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['doar'])) {
    $amount = floatval($_POST['amount']);
    $project_id = intval($_POST['project_id'] ?? 0);
    $payment_method = $_POST['payment_method'] ?? 'pix';
    
    // Validações básicas
    if ($amount <= 0) {
        $error = "Por favor, insira um valor válido para doação.";
    } else {
        // Armazenar dados temporariamente na sessão para o checkout
        $_SESSION['checkout_data'] = [
            'amount' => $amount,
            'project_id' => $project_id,
            'payment_method' => $payment_method
        ];
        
        // Redirecionar para checkout
        header("Location: checkout.php");
        exit();
    }
}

// Buscar projetos ativos
$projects = [];
try {
    $query = "SELECT * FROM donation_projects WHERE status = 'active'";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $projects = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    // Continuar mesmo sem projetos
}

// Buscar histórico de doações do usuário
$user_donations = [];
try {
    $query = "SELECT d.*, p.title as project_title 
              FROM donations d 
              LEFT JOIN donation_projects p ON d.project_id = p.id 
              WHERE d.user_id = :user_id 
              ORDER BY d.donation_date DESC 
              LIMIT 10";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $_SESSION['user_id']);
    $stmt->execute();
    $user_donations = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    // Continuar mesmo sem histórico
}

// Calcular total doado pelo usuário
$total_donated = 0;
try {
    $query = "SELECT SUM(amount) as total FROM donations WHERE user_id = :user_id AND status = 'completed'";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $_SESSION['user_id']);
    $stmt->execute();
    $total_result = $stmt->fetch(PDO::FETCH_ASSOC);
    $total_donated = $total_result['total'] ?: 0;
} catch (Exception $e) {
    // Continuar mesmo sem total
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doações - EcoClima</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&family=Roboto:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <link rel="icon" type="image/x-icon" href="images/logosemt.ico">
    <style>
        .donation-section {
            padding: 80px 0;
            background-color: var(--neutral-white);
        }

        .donation-container {
            max-width: 1000px;
            margin: 0 auto;
        }

        .donation-stats {
            background: linear-gradient(135deg, var(--primary-blue), var(--primary-green));
            color: white;
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 40px;
            text-align: center;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.2);
            padding: 20px;
            border-radius: 8px;
            backdrop-filter: blur(10px);
        }

        .donation-form {
            background-color: var(--neutral-light);
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 40px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .project-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .project-card {
            background-color: var(--neutral-white);
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            cursor: pointer;
            transition: transform 0.3s;
            border: 2px solid transparent;
        }

        .project-card:hover {
            transform: translateY(-5px);
        }

        .project-card.selected {
            border: 2px solid var(--primary-blue);
        }

        .progress-bar {
            height: 10px;
            background-color: #e0e0e0;
            border-radius: 5px;
            margin: 10px 0;
            overflow: hidden;
        }

        .progress {
            height: 100%;
            background: linear-gradient(90deg, var(--primary-green), var(--primary-blue));
            border-radius: 5px;
        }

        .donation-history {
            background-color: var(--neutral-light);
            padding: 30px;
            border-radius: 10px;
        }

        .donation-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px;
            border-bottom: 1px solid #ddd;
        }

        .donation-item:last-child {
            border-bottom: none;
        }

        .status-badge {
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: bold;
        }

        .status-badge.completed {
            background: var(--light-green);
            color: var(--dark-green);
        }

        .status-badge.pending {
            background: #fff3cd;
            color: #856404;
        }

        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .project-cards {
                grid-template-columns: 1fr;
            }
        }

        .btn-full {
            width: 100%;
            padding: 12px;
            font-size: 1.1rem;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--neutral-dark);
        }

        .form-group input {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1rem;
            transition: border-color 0.3s;
        }

        .form-group input:focus {
            border-color: var(--primary-blue);
            outline: none;
        }

        .form-select {
    width: 100%;
    padding: 12px;
    border: 2px solid #e0e0e0;
    border-radius: 8px;
    font-size: 1rem;
    transition: border-color 0.3s;
    background-color: white;
}

.form-select:focus {
    border-color: var(--primary-blue);
    outline: none;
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
                    <li><a href="index.php#dashboard">Dashboard</a></li>
                    <li><a href="doacoes.php">Doações</a></li>
                    <li><a href="sobre.php">Sobre</a></li>
                    <li><a href="aj.php">Como Ajudar</a></li>
                </ul>
            </nav>
            
            <div class="auth-buttons">
                <span style="margin-right: 10px; color: var(--neutral-gray);">Olá, <?php echo explode(' ', $_SESSION['username'])[0]; ?></span>
                <a href="logout.php" class="btn btn-outline">Sair</a>
            </div>
        </div>
    </header>

    <section class="donation-section">
        <div class="container donation-container">
            <div class="section-title">
                <h2>Faça uma Doação</h2>
                <p>Sua contribuição ajuda a combater as mudanças climáticas</p>
            </div>

            <?php if ($error): ?>
            <div class="auth-message auth-message-error" style="margin-bottom: 20px;">
                <?php echo htmlspecialchars($error); ?>
            </div>
            <?php endif; ?>

            <?php if ($success): ?>
            <div class="auth-message auth-message-success" style="margin-bottom: 20px;">
                <?php echo htmlspecialchars($success); ?>
            </div>
            <?php endif; ?>

            <div class="donation-stats">
                <h3>Seu Impacto</h3>
                <div class="stats-grid">
                    <div class="stat-card">
                        <h4>Total Doado</h4>
                        <p>R$ <?php echo number_format($total_donated, 2, ',', '.'); ?></p>
                    </div>
                    <div class="stat-card">
                        <h4>Doações Realizadas</h4>
                        <p><?php echo count($user_donations); ?></p>
                    </div>
                    <div class="stat-card">
                        <h4>Membro Desde</h4>
                        <p><?php echo date('d/m/Y', strtotime($_SESSION['created_at'] ?? 'now')); ?></p>
                    </div>
                </div>
            </div>

            <!-- Na seção do formulário, substitua o código atual por: -->
<div class="donation-form">
    <h3>Nova Doação</h3>
    <form method="POST" id="donationForm">
        <div class="form-grid">
            <div>
                <div class="form-group">
                    <label for="amount">Valor da Doação (R$):</label>
                    <input type="number" id="amount" name="amount" min="1" step="0.01" required placeholder="Ex: 50.00">
                </div>
                
                <div class="form-group">
                    <label for="payment_method">Método de Pagamento:</label>
                    <select id="payment_method" name="payment_method" class="form-select" required>
                        <option value="pix">PIX</option>
                        <option value="cartao">Cartão de Crédito/Débito</option>
                        <option value="boleto">Boleto Bancário</option>
                    </select>
                </div>
                
                <button type="submit" name="doar" class="btn btn-primary btn-full">Continuar para Pagamento</button>
            </div>

            <div>
                <div class="form-group">
                    <label>Selecione um Projeto (Opcional)</label>
                    <div class="project-cards">
                        <div class="project-card selected" onclick="selectProject(0)">
                            <input type="radio" name="project_id" value="0" checked hidden>
                            <h4>Doação Geral</h4>
                            <p>Sua doação será utilizada onde for mais necessária</p>
                        </div>
                        <?php foreach ($projects as $project): ?>
                        <div class="project-card" onclick="selectProject(<?php echo $project['id']; ?>)">
                            <input type="radio" name="project_id" value="<?php echo $project['id']; ?>" hidden>
                            <h4><?php echo htmlspecialchars($project['title']); ?></h4>
                            <p><?php echo htmlspecialchars($project['description']); ?></p>
                            <div class="progress-bar">
                                <?php 
                                $progress = $project['goal_amount'] > 0 ? ($project['current_amount'] / $project['goal_amount']) * 100 : 0;
                                ?>
                                <div class="progress" style="width: <?php echo $progress; ?>%"></div>
                            </div>
                            <small>Arrecadado: R$ <?php echo number_format($project['current_amount'], 2, ',', '.'); ?> de R$ <?php echo number_format($project['goal_amount'], 2, ',', '.'); ?></small>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

            <?php if (!empty($user_donations)): ?>
            <div class="donation-history">
                <h3>Seu Histórico de Doações</h3>
                <?php foreach ($user_donations as $donation): ?>
                <div class="donation-item">
                    <div>
                        <strong>R$ <?php echo number_format($donation['amount'], 2, ',', '.'); ?></strong>
                        <br>
                        <small><?php echo date('d/m/Y H:i', strtotime($donation['donation_date'])); ?></small>
                        <?php if ($donation['project_title']): ?>
                        <br>
                        <small>Projeto: <?php echo htmlspecialchars($donation['project_title']); ?></small>
                        <?php endif; ?>
                    </div>
                    <div>
                        <span class="status-badge <?php echo $donation['status']; ?>">
                            <?php 
                            $status_text = [
                                'completed' => 'Concluída',
                                'pending' => 'Pendente',
                                'failed' => 'Falhou',
                                'refunded' => 'Reembolsada'
                            ];
                            echo $status_text[$donation['status']] ?? ucfirst($donation['status']); 
                            ?>
                        </span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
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
                        <li><a href="aj.php">Como Ajudar</a></li>
                        <li><a href="sobre.php">Sobre</a></li>
                    </ul>
                </div>
                
                <div class="footer-column">
                    <h3>Contato</h3>
                    <p>Email: doacoes@climavox.org</p>
                    <p>Telefone: (12) 3456-7890</p>
                </div>
            </div>
            
            <div class="copyright">
                <p>&copy; 2023 EcoClima - Todos os direitos reservados.</p>
            </div>
        </div>
    </footer>

    <script>
        function selectProject(projectId) {
            // Remover seleção de todos os cards
            document.querySelectorAll('.project-card').forEach(card => {
                card.classList.remove('selected');
            });
            
            // Selecionar card clicado
            event.currentTarget.classList.add('selected');
            
            // Marcar radio button correspondente
            const radio = event.currentTarget.querySelector('input[type="radio"]');
            radio.checked = true;
        }

        // Selecionar primeira opção por padrão
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelector('.project-card').classList.add('selected');
            
            // Adicionar validação em tempo real do valor
            const amountInput = document.getElementById('amount');
            amountInput.addEventListener('input', function() {
                const value = parseFloat(this.value);
                if (value < 1) {
                    this.setCustomValidity('O valor mínimo é R$ 1,00');
                } else {
                    this.setCustomValidity('');
                }
            });
        });
    </script>
</body>
</html>