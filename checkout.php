<?php
session_start();
require_once 'config/database.php';

// Verificar se usuário está logado
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Verificar se há dados de doação na sessão
if (!isset($_SESSION['checkout_data'])) {
    header("Location: doacoes.php");
    exit();
}

$checkout_data = $_SESSION['checkout_data'];
$amount = floatval($checkout_data['amount']);
$project_id = intval($checkout_data['project_id']);
$payment_method = $checkout_data['payment_method'];

// Validar valor
if ($amount <= 0) {
    header("Location: doacoes.php?error=Valor inválido");
    exit();
}

// Buscar informações do projeto se selecionado
$project = null;
$all_active_projects = [];
if ($project_id > 0) {
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        $query = "SELECT * FROM donation_projects WHERE id = :project_id AND status = 'active'";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':project_id', $project_id);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $project = $stmt->fetch();
        }
    } catch (Exception $e) {
        // Continuar mesmo sem projeto
    }
} else {
    // Buscar todos os projetos ativos para distribuição
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        $query = "SELECT * FROM donation_projects WHERE status = 'active'";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $all_active_projects = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        // Continuar mesmo sem projetos
    }
}

// Processar pagamento quando formulário for submetido
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['confirm_payment'])) {
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        $db->beginTransaction();
        
        // Gerar ID único base para a transação
        $transaction_base_id = 'DON' . time();
        
        if ($project_id > 0) {
            // Doação para projeto específico - manter lógica original
            $transaction_id = $transaction_base_id . '_1';
            
            $query = "INSERT INTO donations (user_id, amount, payment_method, status, transaction_id, project_id) 
                     VALUES (:user_id, :amount, :payment_method, 'completed', :transaction_id, :project_id)";
            $stmt = $db->prepare($query);
            $stmt->bindValue(':user_id', $_SESSION['user_id'], PDO::PARAM_INT);
            $stmt->bindValue(':amount', $amount);
            $stmt->bindValue(':payment_method', $payment_method);
            $stmt->bindValue(':transaction_id', $transaction_id);
            $stmt->bindValue(':project_id', $project_id, PDO::PARAM_INT);
            $stmt->execute();
            $donation_id = $db->lastInsertId();
            
            // Atualizar valor arrecadado do projeto
            $query = "UPDATE donation_projects SET current_amount = current_amount + :amount WHERE id = :project_id";
            $stmt = $db->prepare($query);
            $stmt->bindValue(':amount', $amount);
            $stmt->bindValue(':project_id', $project_id, PDO::PARAM_INT);
            $stmt->execute();
            
        } else {
            // DOAÇÃO GERAL - Distribuir igualmente entre todos os projetos ativos
            if (count($all_active_projects) > 0) {
                $amount_per_project = $amount / count($all_active_projects);
                $donation_count = 1;
                
                foreach ($all_active_projects as $active_project) {
                    $transaction_id = $transaction_base_id . '_' . $donation_count;
                    
                    // Inserir doação para cada projeto
                    $query = "INSERT INTO donations (user_id, amount, payment_method, status, transaction_id, project_id) 
                             VALUES (:user_id, :amount, :payment_method, 'completed', :transaction_id, :project_id)";
                    $stmt = $db->prepare($query);
                    $stmt->bindValue(':user_id', $_SESSION['user_id'], PDO::PARAM_INT);
                    $stmt->bindValue(':amount', $amount_per_project);
                    $stmt->bindValue(':payment_method', $payment_method);
                    $stmt->bindValue(':transaction_id', $transaction_id);
                    $stmt->bindValue(':project_id', $active_project['id'], PDO::PARAM_INT);
                    $stmt->execute();
                    
                    // Atualizar valor arrecadado do projeto
                    $query = "UPDATE donation_projects SET current_amount = current_amount + :amount WHERE id = :project_id";
                    $stmt = $db->prepare($query);
                    $stmt->bindValue(':amount', $amount_per_project);
                    $stmt->bindValue(':project_id', $active_project['id'], PDO::PARAM_INT);
                    $stmt->execute();
                    
                    $donation_count++;
                }
                
                $donation_id = $db->lastInsertId(); // Último ID inserido
            } else {
                // Se não há projetos ativos, criar doação geral sem projeto específico
                $transaction_id = $transaction_base_id . '_1';
                
                $query = "INSERT INTO donations (user_id, amount, payment_method, status, transaction_id, project_id) 
                         VALUES (:user_id, :amount, :payment_method, 'completed', :transaction_id, NULL)";
                $stmt = $db->prepare($query);
                $stmt->bindValue(':user_id', $_SESSION['user_id'], PDO::PARAM_INT);
                $stmt->bindValue(':amount', $amount);
                $stmt->bindValue(':payment_method', $payment_method);
                $stmt->bindValue(':transaction_id', $transaction_id);
                $stmt->execute();
                $donation_id = $db->lastInsertId();
            }
        }
        
        // Registrar ação do usuário
        $query = "INSERT INTO user_actions (user_id, action_type, action_details, points_earned) 
                 VALUES (:user_id, 'donation_made', :details, :points)";
        $stmt = $db->prepare($query);
        
        if ($project_id > 0) {
            $action_details = json_encode([
                'amount' => $amount,
                'project_id' => $project_id,
                'project_title' => $project ? $project['title'] : '',
                'payment_method' => $payment_method,
                'transaction_id' => $transaction_base_id,
                'donation_id' => $donation_id,
                'distribution_type' => 'specific'
            ]);
        } else {
            $action_details = json_encode([
                'amount' => $amount,
                'total_projects' => count($all_active_projects),
                'amount_per_project' => count($all_active_projects) > 0 ? $amount / count($all_active_projects) : 0,
                'projects_distributed' => array_map(function($p) { return $p['id']; }, $all_active_projects),
                'payment_method' => $payment_method,
                'transaction_id' => $transaction_base_id,
                'donation_id' => $donation_id,
                'distribution_type' => 'equal_distribution'
            ]);
        }
        
        $points = intval($amount); // 1 ponto por real doado
        $stmt->bindParam(':user_id', $_SESSION['user_id']);
        $stmt->bindParam(':details', $action_details);
        $stmt->bindParam(':points', $points);
        $stmt->execute();
        
        $db->commit();
        
        // Limpar dados da sessão
        unset($_SESSION['checkout_data']);
        
        // Redirecionar para página de sucesso
        header("Location: doacao_sucesso.php?transaction_id=" . $transaction_base_id . "&distribution=" . ($project_id > 0 ? 'specific' : 'general'));
        exit();
        
    } catch (Exception $e) {
        if (isset($db)) {
            $db->rollBack();
        }
        $error = "Erro ao processar pagamento: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - EcoClima</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&family=Roboto:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <link rel="icon" type="image/x-icon" href="images/logosemt.ico">
    <style>
        .checkout-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 40px 20px;
        }
        
        .checkout-steps {
            display: flex;
            justify-content: space-between;
            margin-bottom: 40px;
            position: relative;
        }
        
        .checkout-steps::before {
            content: '';
            position: absolute;
            top: 20px;
            left: 0;
            right: 0;
            height: 2px;
            background: #e0e0e0;
            z-index: 1;
        }
        
        .step {
            text-align: center;
            position: relative;
            z-index: 2;
            flex: 1;
        }
        
        .step-number {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #e0e0e0;
            color: #666;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 10px;
            font-weight: bold;
        }
        
        .step.active .step-number {
            background: var(--primary-blue);
            color: white;
        }
        
        .step.completed .step-number {
            background: var(--primary-green);
            color: white;
        }
        
        .checkout-card {
            background: white;
            border-radius: 10px;
            padding: 30px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        .donation-summary {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .summary-item {
            padding: 15px;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
        }
        
        .distribution-info {
            background: var(--light-blue);
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
            border-left: 4px solid var(--primary-blue);
        }
        
        .project-distribution {
            margin-top: 15px;
        }
        
        .project-dist-item {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #e0e0e0;
        }
        
        .project-dist-item:last-child {
            border-bottom: none;
        }
        
        .payment-methods {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin: 20px 0;
        }
        
        .payment-method {
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            padding: 15px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .payment-method:hover {
            border-color: var(--primary-blue);
        }
        
        .payment-method.selected {
            border-color: var(--primary-blue);
            background: var(--light-blue);
        }
        
        .payment-icon {
            font-size: 2rem;
            margin-bottom: 10px;
        }
        
        .security-badge {
            background: var(--light-green);
            border: 1px solid var(--primary-green);
            color: var(--dark-green);
            padding: 15px;
            border-radius: 8px;
            text-align: center;
            margin: 20px 0;
        }
        
        .impact-preview {
            background: linear-gradient(135deg, var(--light-blue), var(--light-green));
            padding: 25px;
            border-radius: 10px;
            text-align: center;
            margin: 30px 0;
        }
        
        @media (max-width: 768px) {
            .donation-summary {
                grid-template-columns: 1fr;
            }
            
            .payment-methods {
                grid-template-columns: 1fr 1fr;
            }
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
                    <li><a href="aj.php">Como Ajudar</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <section class="checkout-section">
        <div class="container checkout-container">
            <div class="checkout-steps">
                <div class="step completed">
                    <div class="step-number">1</div>
                    <div>Doação</div>
                </div>
                <div class="step active">
                    <div class="step-number">2</div>
                    <div>Pagamento</div>
                </div>
                <div class="step">
                    <div class="step-number">3</div>
                    <div>Confirmação</div>
                </div>
            </div>

            <?php if (isset($error)): ?>
            <div class="auth-message auth-message-error" style="margin-bottom: 20px;">
                <?php echo htmlspecialchars($error); ?>
            </div>
            <?php endif; ?>

            <form method="POST">
                <input type="hidden" name="amount" value="<?php echo $amount; ?>">
                <input type="hidden" name="project_id" value="<?php echo $project_id; ?>">
                
                <div class="checkout-card">
                    <h2>Resumo da Doação</h2>
                    
                    <div class="donation-summary">
                        <div class="summary-item">
                            <h4>Valor da Doação</h4>
                            <p class="amount">R$ <?php echo number_format($amount, 2, ',', '.'); ?></p>
                        </div>
                        
                        <div class="summary-item">
                            <h4>Destino</h4>
                            <p>
                                <?php if ($project): ?>
                                    <strong>Projeto Específico:</strong><br>
                                    <?php echo htmlspecialchars($project['title']); ?>
                                <?php else: ?>
                                    <strong>Doação Geral</strong><br>
                                    Distribuída igualmente entre todos os projetos
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>

                    <?php if ($project_id == 0 && count($all_active_projects) > 0): ?>
                    <div class="distribution-info">
                        <h4>📊 Distribuição da Doação</h4>
                        <p>Seu valor será dividido igualmente entre <strong><?php echo count($all_active_projects); ?> projetos ativos</strong>:</p>
                        
                        <div class="project-distribution">
                            <?php 
                            $amount_per_project = $amount / count($all_active_projects);
                            foreach ($all_active_projects as $dist_project): 
                            ?>
                            <div class="project-dist-item">
                                <span><?php echo htmlspecialchars($dist_project['title']); ?></span>
                                <strong>R$ <?php echo number_format($amount_per_project, 2, ',', '.'); ?></strong>
                            </div>
                            <?php endforeach; ?>
                            
                            <div class="project-dist-item" style="border-top: 2px solid var(--primary-blue); padding-top: 12px; margin-top: 8px;">
                                <strong>Total</strong>
                                <strong>R$ <?php echo number_format($amount, 2, ',', '.'); ?></strong>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <div class="impact-preview">
                        <h3>🎯 Seu Impacto</h3>
                        <p>
                            <?php if ($amount >= 50): ?>
                                Com R$ <?php echo number_format($amount, 2, ',', '.'); ?> você pode plantar 
                                <?php echo floor($amount / 5); ?> árvores ou fornecer energia limpa para 
                                <?php echo floor($amount / 100); ?> família(s)!
                            <?php else: ?>
                                Cada contribuição faz a diferença! Juntos podemos combater as mudanças climáticas.
                            <?php endif; ?>
                        </p>
                        
                        <?php if ($project_id == 0): ?>
                        <p style="margin-top: 10px; font-style: italic;">
                            💚 Sua doação geral ajudará múltiplas causas ambientais simultaneamente!
                        </p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="checkout-card">
                    <h2>Método de Pagamento</h2>
                    
                    <div class="payment-methods">
                        <div class="payment-method <?php echo $payment_method === 'pix' ? 'selected' : ''; ?>" onclick="selectPaymentMethod('pix')">
                            <div class="payment-icon">🏦</div>
                            <div>PIX</div>
                            <small>Instantâneo</small>
                            <input type="radio" name="payment_method" value="pix" <?php echo $payment_method === 'pix' ? 'checked' : ''; ?> hidden>
                        </div>
                        
                        <div class="payment-method <?php echo $payment_method === 'cartao' ? 'selected' : ''; ?>" onclick="selectPaymentMethod('cartao')">
                            <div class="payment-icon">💳</div>
                            <div>Cartão</div>
                            <small>Crédito/Débito</small>
                            <input type="radio" name="payment_method" value="cartao" <?php echo $payment_method === 'cartao' ? 'checked' : ''; ?> hidden>
                        </div>
                        
                        <div class="payment-method <?php echo $payment_method === 'boleto' ? 'selected' : ''; ?>" onclick="selectPaymentMethod('boleto')">
                            <div class="payment-icon">📄</div>
                            <div>Boleto</div>
                            <small>Até 3 dias</small>
                            <input type="radio" name="payment_method" value="boleto" <?php echo $payment_method === 'boleto' ? 'checked' : ''; ?> hidden>
                        </div>
                    </div>

                    <div id="payment-details">
                        <?php if ($payment_method === 'pix'): ?>
                            <div class="pix-details" style="margin-top: 20px; padding: 20px; background: #f8f9fa; border-radius: 8px;">
                                <h4>Pagamento via PIX</h4>
                                <p>Chave PIX: <strong>doacoes@ecoclima.org</strong></p>
                                <p>Após o pagamento, sua doação será confirmada automaticamente.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="security-badge">
                    🔒 Pagamento 100% seguro via parceiros certificados
                </div>

                <div style="display: flex; gap: 15px; margin-top: 30px;">
                    <a href="doacoes.php" class="btn btn-outline" style="flex: 1;">Voltar</a>
                    <button type="submit" name="confirm_payment" class="btn btn-primary" style="flex: 2;">
                        Confirmar Doação de R$ <?php echo number_format($amount, 2, ',', '.'); ?>
                    </button>
                </div>
            </form>
        </div>
    </section>

    <footer>
        <div class="container">
            <div class="copyright">
                <p>&copy; 2023 EcoClima - Todos os direitos reservados.</p>
            </div>
        </div>
    </footer>

    <script>
        function selectPaymentMethod(method) {
            // Remover seleção de todos os métodos
            document.querySelectorAll('.payment-method').forEach(el => {
                el.classList.remove('selected');
            });
            
            // Selecionar método clicado
            event.currentTarget.classList.add('selected');
            
            // Marcar radio button
            const radio = event.currentTarget.querySelector('input[type="radio"]');
            radio.checked = true;
            
            // Atualizar detalhes do pagamento
            updatePaymentDetails(method);
        }
        
        function updatePaymentDetails(method) {
            const detailsDiv = document.getElementById('payment-details');
            
            if (method === 'pix') {
                detailsDiv.innerHTML = `
                    <div class="pix-details" style="margin-top: 20px; padding: 20px; background: #f8f9fa; border-radius: 8px;">
                        <h4>Pagamento via PIX</h4>
                        <p>Chave PIX: <strong>doacoes@ecoclima.org</strong></p>
                        <p>Após o pagamento, sua doação será confirmada automaticamente.</p>
                    </div>
                `;
            } else if (method === 'cartao') {
                detailsDiv.innerHTML = `
                    <div class="card-details" style="margin-top: 20px;">
                        <div class="form-group">
                            <label>Número do Cartão</label>
                            <input type="text" placeholder="1234 5678 9012 3456" maxlength="19">
                        </div>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                            <div class="form-group">
                                <label>Validade</label>
                                <input type="text" placeholder="MM/AA" maxlength="5">
                            </div>
                            <div class="form-group">
                                <label>CVV</label>
                                <input type="text" placeholder="123" maxlength="3">
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Nome no Cartão</label>
                            <input type="text" placeholder="Como está no cartão">
                        </div>
                    </div>
                `;
            } else if (method === 'boleto') {
                detailsDiv.innerHTML = `
                    <div class="boleto-details" style="margin-top: 20px; padding: 20px; background: #f8f9fa; border-radius: 8px;">
                        <h4>Pagamento via Boleto</h4>
                        <p>O boleto será gerado após a confirmação e poderá ser pago em qualquer banco.</p>
                        <p><strong>Vencimento:</strong> 3 dias úteis</p>
                    </div>
                `;
            } else {
                detailsDiv.innerHTML = '';
            }
        }
        
        // Inicializar detalhes do pagamento
        document.addEventListener('DOMContentLoaded', function() {
            const selectedMethod = document.querySelector('input[name="payment_method"]:checked').value;
            updatePaymentDetails(selectedMethod);
        });
    </script>
</body>
</html>