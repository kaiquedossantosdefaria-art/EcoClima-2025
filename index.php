<?php
session_start();
ob_start();
require_once 'config/database.php';

// Verificar se usuário está logado
$is_logged_in = isset($_SESSION['user_id']);
$username = $is_logged_in ? $_SESSION['username'] : '';

// Registrar visualização se estiver logado
if ($is_logged_in) {
    $database = new Database();
    $db = $database->getConnection();
    
    $query = "INSERT INTO view_history (user_id, section_viewed) VALUES (:user_id, 'homepage')";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $_SESSION['user_id']);
    $stmt->execute();
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EcoClima - Ação Contra Mudança Global do Clima</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&family=Roboto:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.7.1/dist/leaflet.css" />
    <link rel="stylesheet" href="css/style.css">
    <link rel="icon" type="image/x-icon" href="images/logosemt.ico">
</head>
<!-- Modal para seleção de desafio -->
<div id="challengeModal" class="modal" style="display: none;">
    <div class="modal-overlay" onclick="closeChallengeModal()"></div>
    <div class="modal-content challenge-modal">
        <span class="close-modal" onclick="closeChallengeModal()">&times;</span>
        <h3>Escolha o Desafio</h3>
        <p>Esta ação conta para múltiplos desafios. Selecione qual você quer registrar:</p>
        
        <div id="challengeOptions" class="challenge-options">
            <!-- Opções serão preenchidas via JavaScript -->
        </div>
        
        <div class="modal-actions">
            <button type="button" class="btn btn-outline" onclick="closeChallengeModal()">Cancelar</button>
        </div>
    </div>
</div>

<style>
/* Estilos para modal centralizado */
.modal {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.7);
    display: flex;
    justify-content: center;
    align-items: center;
    z-index: 1000;
}

.modal-overlay {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
}

.modal-content {
    background: white;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
    max-width: 500px;
    width: 90%;
    max-height: 80vh;
    overflow-y: auto;
    position: relative;
    z-index: 1001;
}

.challenge-modal {
    animation: modalSlideIn 0.3s ease-out;
}

@keyframes modalSlideIn {
    from {
        opacity: 0;
        transform: translateY(-50px) scale(0.9);
    }
    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

.close-modal {
    position: absolute;
    top: 15px;
    right: 20px;
    font-size: 24px;
    cursor: pointer;
    color: #666;
    font-weight: bold;
}

.close-modal:hover {
    color: #333;
}

.challenge-options {
    margin: 20px 0;
}

.challenge-option {
    padding: 15px;
    margin: 10px 0;
    border: 2px solid #e0e0e0;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.3s ease;
    background: white;
}

.challenge-option:hover {
    border-color: #4CAF50;
    background-color: #f8fff8;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(76, 175, 80, 0.2);
}

.challenge-option.selected {
    border-color: #4CAF50;
    background-color: #e8f5e8;
}

.challenge-info {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
}

.challenge-details {
    flex: 1;
}

.challenge-title {
    font-weight: 600;
    margin-bottom: 5px;
    color: #333;
}

.challenge-description {
    font-size: 0.85em;
    color: #666;
    margin-bottom: 8px;
    line-height: 1.3;
}

.challenge-rewards {
    font-size: 0.8em;
    color: #4CAF50;
    font-weight: 500;
}

.difficulty-badge {
    padding: 4px 8px;
    border-radius: 12px;
    font-size: 0.75em;
    font-weight: 600;
    text-transform: uppercase;
}

.difficulty-badge.easy {
    background-color: #e8f5e8;
    color: #2e7d32;
}

.difficulty-badge.medium {
    background-color: #fff3e0;
    color: #ef6c00;
}

.difficulty-badge.hard {
    background-color: #ffebee;
    color: #c62828;
}

.modal-actions {
    display: flex;
    justify-content: flex-end;
    margin-top: 20px;
    padding-top: 15px;
    border-top: 1px solid #eee;
}
</style>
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
        <li><a href="#dashboard">Dashboard</a></li>
        <li><a href="doacoes.php">Doações</a></li>
        <li><a href="sobre.php">Sobre</a></li>
        <li><a href="aj.php">Como Ajudar</a></li>
    </ul>
</nav>
            
            <div class="auth-buttons">
                <?php if ((isset($_SESSION['user_id']))){?>
                    <span style="margin-right: 10px; color: var(--neutral-gray);">Olá, <?php echo explode(' ', $username)[0]; ?></span>
                    <a href="logout.php" class="btn btn-outline">Sair</a>
                <?php } else{ ?>
                    <a href="login.php" class="btn btn-outline">Entrar</a>
                    <a href="cadastro.php" class="btn btn-primary">Cadastrar</a>
                <?php } ?>
            </div>
        </div>
    </header>

    <!-- Hero Section -->
    <section class="hero">
        <div id="globe-container"></div>
        <div class="container hero-content">
            <h2>Dando voz aos dados. Impulsionando a ação.</h2>
            <p>Junte-se à EcoClima e transforme dados climáticos em ações tangíveis para combater as mudanças climáticas.</p>
            
            <div class="counters">
                <div class="counter">
                    <div class="counter-value" id="co2-counter">36.8</div>
                    <div class="counter-label">bilhões de toneladas de CO2 em 2023</div>
                </div>
                <div class="counter">
                    <div class="counter-value" id="forest-counter">4.1</div>
                    <div class="counter-label">milhões de hectares de floresta perdidos em 2023</div>
                </div>
                <div class="counter">
                    <div class="counter-value" id="action-counter">12,482</div>
                    <div class="counter-label">ações realizadas este mês</div>
                </div>
            </div>
            
            <a href="#dashboard" class="btn btn-primary">Ver Impacto em Tempo Real</a>
        </div>
    </section>

    <!-- Dashboard Section -->
    <section id="dashboard" class="dashboard">
        <div class="container">
            <div class="section-title">
                <h2>A Crise em Tempo Real</h2>
                <p>Monitoramos dados climáticos globais para fornecer insights acionáveis</p>
            </div>
            
            <div class="dashboard-widgets">
                <div class="widget">
                    <h3><i>🌍</i> Mapa de Emissões de CO2</h3>
                    <div class="map-controls">
                        <button class="map-btn active" id="btn-2023">2023</button>
                        <button class="map-btn" id="btn-2022">2022</button>
                        <button class="map-btn" id="btn-2021">2021</button>
                    </div>
                    <div class="map-container" id="emission-map">
                        <div class="chart-loading">Carregando mapa de emissões...</div>
                    </div>
                    <div class="map-legend">
                        <div class="legend-item">
                            <div class="legend-color" style="background-color: #edf8e9;"></div>
                            <span>0-1t</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-color" style="background-color: #bae4b3;"></div>
                            <span>1-5t</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-color" style="background-color: #74c476;"></div>
                            <span>5-10t</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-color" style="background-color: #31a354;"></div>
                            <span>10-20t</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-color" style="background-color: #006d2c;"></div>
                            <span>20+t</span>
                        </div>
                    </div>
                </div>
                
                <div class="widget">
                    <h3><i>🔥</i> Eventos Climáticos Extremos</h3>
                    <div class="chart-container" id="events-chart">
                        <div class="chart-loading">Carregando eventos climáticos...</div>
                    </div>
                </div>
                
                <div class="widget">
                    <h3><i>🌡️</i> Concentração de CO2 na Atmosfera</h3>
                    <div class="chart-container" id="co2-concentration-chart">
                        <div class="chart-loading">Carregando dados de CO2...</div>
                    </div>
                </div>
            </div>
            
            <div class="dashboard-widgets">
                <div class="widget">
                    <h3><i>📈</i> Emissões por Setor (2023)</h3>
                    <div class="chart-container" id="sectors-chart">
                        <div class="chart-loading">Carregando dados setoriais...</div>
                    </div>
                </div>
                
                <div class="widget">
                    <h3><i>🌡️</i> Aumento da Temperatura Global</h3>
                    <div class="chart-container" id="temperature-chart">
                        <div class="chart-loading">Carregando dados de temperatura...</div>
                    </div>
                </div>
                
                <div class="widget">
                    <h3><i>🇧🇷</i> Emissões do Brasil</h3>
                    <div class="chart-container" id="brazil-chart">
                        <div class="chart-loading">Carregando dados do Brasil...</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- How It Works Section 
    <section id="how-it-works" class="how-it-works">
        <div class="container">
            <div class="section-title">
                <h2>Como o EcoClima Funciona</h2>
                <p>Transformamos dados complexos em ações simples e eficazes</p>
            </div>
            
            <div class="process-steps">
                <div class="step">
                    <h3>Coleta de Dados</h3>
                    <p>Coletamos petabytes de dados de satélites, sensores IoT e pesquisas científicas de fontes confiáveis em todo o mundo.</p>
                </div>
                
                <div class="step">
                    <h3>Análise com IA</h3>
                    <p>Nossos algoritmos de Machine Learning analisam os dados para prever tendências, identificar pontos críticos e calcular impactos.</p>
                </div>
                
                <div class="step">
                    <h3>Tradução e Personalização</h3>
                    <p>Transformamos dados complexos em planos de ação personalizados e compreensíveis para cada usuário.</p>
                </div>
                
                <div class="step">
                    <h3>Ativação da Comunidade</h3>
                    <p>Conectamos você a projetos verdes locais e globais para transformar intenções em ações concretas.</p>
                </div>
            </div>
        </div>
    </section>

    API Section
    <section id="api" class="api-section">
        <div class="container">
            <div class="section-title">
                <h2>API para Desenvolvedores</h2>
                <p>Nossos dados estão abertos para que você possa criar suas próprias soluções</p>
            </div>
            
            <div class="api-content">
                <div>
                    <h3>Integre dados climáticos em suas aplicações</h3>
                    <p>A EcoClima API fornece acesso em tempo real a dados climáticos, previsões, métricas de impacto e muito mais. Junte-se à nossa comunidade de tech for good.</p>
                    <ul>
                        <li>Acesso a dados de emissões de carbono globais</li>
                        <li>Informações sobre eventos climáticos extremos</li>
                        <li>Métricas de qualidade do ar por região</li>
                        <li>Dados de projetos de sustentabilidade</li>
                    </ul><br>
                    <a href="#" class="btn btn-primary">Acessar Documentação da API</a>
                </div>
                
                <div class="api-code">
                    <pre><code>
// Exemplo de uso da EcoClima API
const API_KEY = 'sua_chave_aqui';
const API_URL = 'https://api.EcoClima.org/v1';

// Buscar dados de emissões
async function getEmissionsData(countryCode) {
    const response = await fetch(
        `${API_URL}/emissions?country=${countryCode}&apikey=${API_KEY}`
    );
    const data = await response.json();
    return data;
}

// Buscar eventos climáticos
async function getClimateEvents() {
    const response = await fetch(
        `${API_URL}/events?type=extreme&apikey=${API_KEY}`
    );
    const data = await response.json();
    return data;
}

// Registrar uma ação climática
async function registerClimateAction(action) {
    const response = await fetch(`${API_URL}/actions`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Authorization': `Bearer ${API_KEY}`
        },
        body: JSON.stringify(action)
    });
    return response.json();
                    </code></pre>
                </div>
            </div>
        </div>
    </section>
-->
    <?php
// Inicializar gerenciador de desafios
$challengeManager = new ChallengeManager();
$userStats = [];
$activeChallenges = [];

if (isset($_SESSION['user_id'])) {
    $userStats = $challengeManager->getUserStats($_SESSION['user_id']);
    $activeChallenges = $challengeManager->getActiveChallenges($_SESSION['user_id']);
}

// Processar aceitação de desafio
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['accept_challenge'])) {
    if (isset($_SESSION['user_id'])) {
        try {
            $challenge_id = intval($_POST['challenge_id']);
            $challengeManager->acceptChallenge($_SESSION['user_id'], $challenge_id);
            header("Location: index.php#sustainable-actions");
            exit();
        } catch (Exception $e) {
            $challenge_error = $e->getMessage();
        }
    } else {
        $challenge_error = "Você precisa estar logado para aceitar desafios.";
    }
}

// Processar registro de ação
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['complete_action'])) {
    if (isset($_SESSION['user_id'])) {
        try {
            $challenge_id = intval($_POST['challenge_id']);
            $action_type = $_POST['action_type'];
            // CORREÇÃO: Chamar o método correto
            $result = $challengeManager->completeAction($_SESSION['user_id'], $challenge_id, $action_type);
            $action_success = "Ação registrada! +" . $result['points'] . " pontos e " . $result['co2_saved'] . "kg de CO₂ economizados!";
        } catch (Exception $e) {
            $action_error = $e->getMessage();
        }
    }
}
?>
<!-- Adicione esta seção APÓS a seção API no index.php -->

<!-- Sustainable Actions Section -->
<section id="sustainable-actions" class="sustainable-actions">
    <div class="container">
        <div class="section-title">
            <h2>Faça a Diferença Todos os Dias</h2>
            <p>Pequenas atitudes que têm grande impacto no combate às mudanças climáticas</p>
        </div>

        <?php if (isset($_SESSION['user_id'])): ?>
        <!-- Painel de Estatísticas do Usuário -->
        <div class="user-stats-panel">
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">⭐</div>
                    <div class="stat-value"><?php echo $userStats['total_points'] ?? 0; ?></div>
                    <div class="stat-label">Pontos</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">🌱</div>
                    <div class="stat-value"><?php echo number_format($userStats['total_co2_saved'] ?? 0, 1); ?>kg</div>
                    <div class="stat-label">CO₂ Economizado</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">🏆</div>
                    <div class="stat-value"><?php echo $userStats['completed_challenges'] ?? 0; ?></div>
                    <div class="stat-label">Desafios Completos</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">⚡</div>
                    <div class="stat-value"><?php echo $userStats['total_actions'] ?? 0; ?></div>
                    <div class="stat-label">Ações Realizadas</div>
                </div>
            </div>
        </div>
        <?php endif; ?>


        <!-- Mensagens de confirmação -->
        <?php if (isset($challenge_error)): ?>
            <div class="auth-message auth-message-error" style="margin-bottom: 20px;">
                <?php echo htmlspecialchars($challenge_error); ?>
            </div>
            <?php endif; ?>

            <?php if (isset($action_error)): ?>
            <div class="auth-message auth-message-error" style="margin-bottom: 20px;">
                <?php echo htmlspecialchars($action_error); ?>
            </div>
            <?php endif; ?>

            <?php if (isset($action_success)): ?>
            <div class="auth-message auth-message-success" style="margin-bottom: 20px;">
                <?php   echo htmlspecialchars($action_success);
                        echo "<meta http-equiv='refresh' content='1.7'>"?>
            </div>
            <?php endif; ?>

        <!-- Grid de Ações Sustentáveis -->
        <div class="actions-grid" id="sustain-actions">
            <!-- Categoria: Em Casa -->
            <div class="action-category">
                <div class="category-header">
                    <div class="category-icon">🏠</div>
                    <h3>Em Casa</h3>
                </div>
                <div class="action-list">
                    <?php
                    $home_actions = [
                        ['icon' => '💡', 'title' => 'Troque por Lâmpadas LED', 'desc' => 'Consomem até 80% menos energia', 'co2' => 50],
                        ['icon' => '🚿', 'title' => 'Reduza o Tempo no Banho', 'desc' => 'Cada minuto a menos economiza 3L de água', 'co2' => 200],
                        ['icon' => '☀️', 'title' => 'Use Energia Solar', 'desc' => 'Instale painéis solares ou opte por energia renovável', 'co2' => 1000]
                    ];
                    
                    foreach ($home_actions as $action): 
                    ?>
                    <div class="action-item" data-action="home_<?php echo strtolower(str_replace(' ', '_', $action['title'])); ?>">
                        <span class="action-icon"><?php echo $action['icon']; ?></span>
                        <div class="action-content">
                            <h4><?php echo $action['title']; ?></h4>
                            <p><?php echo $action['desc']; ?></p>
                            <div class="impact-badge">
                                <span>Economia: <?php echo $action['co2']; ?>kg CO₂/ano</span>
                            </div>
                            <?php if (isset($_SESSION['user_id'])): ?>
                                <br>
                            <button class="action-complete-btn" onclick="completeAction('home_<?php echo strtolower(str_replace(' ', '_', $action['title'])); ?>')">
                                Marcar como Feito
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Categoria: Transporte -->
            <div class="action-category">
                <div class="category-header">
                    <div class="category-icon">🚗</div>
                    <h3>Transporte</h3>
                </div>
                <div class="action-list">
                    <?php
                    $transport_actions = [
                        ['icon' => '🚌', 'title' => 'Use Transporte Público', 'desc' => 'Reduz emissões em até 75%', 'co2' => 2000],
                        ['icon' => '🚲', 'title' => 'Adote a Bicicleta', 'desc' => 'Zero emissões e benefícios para saúde', 'co2' => 250],
                        ['icon' => '👥', 'title' => 'Faça Caronas Solidárias', 'desc' => 'Compartilhe trajetos com colegas', 'co2' => 500]
                    ];
                    
                    foreach ($transport_actions as $action): 
                    ?>
                    <div class="action-item" data-action="transport_<?php echo strtolower(str_replace(' ', '_', $action['title'])); ?>">
                        <span class="action-icon"><?php echo $action['icon']; ?></span>
                        <div class="action-content">
                            <h4><?php echo $action['title']; ?></h4>
                            <p><?php echo $action['desc']; ?></p>
                            <div class="impact-badge">
                                <span>Redução: <?php echo $action['co2']; ?>kg CO₂/ano</span>
                            </div>
                            <?php if (isset($_SESSION['user_id'])): ?>
                                <br>
                            <button class="action-complete-btn" onclick="completeAction('transport_<?php echo strtolower(str_replace(' ', '_', $action['title'])); ?>')">
                                Marcar como Feito
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Categoria: Consumo -->
            <div class="action-category">
                <div class="category-header">
                    <div class="category-icon">🛒</div>
                    <h3>Consumo</h3>
                </div>
                <div class="action-list">
                    <?php
                    $consumption_actions = [
                        ['icon' => '🥩', 'title' => 'Reduza Consumo de Carne', 'desc' => 'Pecuária emite 14.5% das emissões globais', 'co2' => 800],
                        ['icon' => '🏪', 'title' => 'Compre de Produtores Locais', 'desc' => 'Reduz emissões do transporte', 'co2' => 300],
                        ['icon' => '🗑️', 'title' => 'Evite Desperdício de Alimentos', 'desc' => '30% da comida produzida é desperdiçada', 'co2' => 400]
                    ];
                    
                    foreach ($consumption_actions as $action): 
                    ?>
                    <div class="action-item" data-action="consumption_<?php echo strtolower(str_replace(' ', '_', $action['title'])); ?>">
                        <span class="action-icon"><?php echo $action['icon']; ?></span>
                        <div class="action-content">
                            <h4><?php echo $action['title']; ?></h4>
                            <p><?php echo $action['desc']; ?></p>
                            <div class="impact-badge">
                                <span>Redução: <?php echo $action['co2']; ?>kg CO₂/ano</span>
                            </div>
                            <?php if (isset($_SESSION['user_id'])): ?>
                                <br>
                            <button class="action-complete-btn" onclick="completeAction('consumption_<?php echo strtolower(str_replace(' ', '_', $action['title']));?>')">
                                Marcar como Feito
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Seção de Desafios -->
         
        <div class="challenges-section">
            <h3 style="text-align: center; margin-bottom: 30px;">Desafios Sustentáveis</h3>
            
            


            <?php
            if (!isset($_SESSION['user_id'])){
                ?>
                <center>
                    <div class="auth-buttons">
                <button class="btn btn-outline" onclick="location.href='login.php'">
                                Faça Login para ver os Desafios!!
                            </button>
            </div>
            </center>

                <?php
            }
            ?>
            <div class="challenges-grid">
                <?php foreach ($activeChallenges as $challenge): ?>
                <div class="challenge-card <?php echo $challenge['user_status'] ?? ''; ?>">
                    <div class="challenge-header">
                        <h4><?php echo htmlspecialchars($challenge['title']); ?></h4>
                        <span class="difficulty-badge <?php echo $challenge['difficulty']; ?>">
                            <?php echo ucfirst($challenge['difficulty']); ?>
                        </span>
                    </div>
                    
                    <p class="challenge-desc"><?php echo htmlspecialchars($challenge['description']); ?></p>
                    
                    <div class="challenge-rewards">
                        <span class="reward-points">⭐ <?php echo $challenge['points_reward']; ?> pontos</span>
                        <span class="reward-co2">🌱 <?php echo $challenge['co2_saved_kg']; ?>kg CO₂</span>
                    </div>

                    <?php if (isset($_SESSION['user_id'])): ?>
                        <?php if (empty($challenge['user_status'])): ?>
                            <form method="POST" style="margin-top: 15px;">
                                <input type="hidden" name="challenge_id" value="<?php echo $challenge['id']; ?>">
                                <button type="submit" name="accept_challenge" class="btn btn-primary btn-small">
                                    Aceitar Desafio
                                </button>
                            </form>
                        <?php elseif ($challenge['user_status'] == 'active'): ?>
                            <div class="challenge-progress">
                                <div class="progress-text">
                                    Progresso: <?php echo $challenge['user_progress']; ?>%
                                </div>
                                <div class="progress-bar">
                                    <div class="progress" style="width: <?php echo $challenge['user_progress']; ?>%"></div>
                                </div>
                                <small>Complete 5 ações para finalizar</small>
                            </div>
                        <?php elseif ($challenge['user_status'] == 'completed'): ?>
                            <div class="challenge-completed">
                                <span>✅ Concluído!</span>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="login-prompt">
                            <a href="login.php" class="btn btn-outline btn-small">Faça login para participar</a>
                        </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Formulário oculto para ações -->
        <form id="actionForm" method="POST" style="display: none;">
            <input type="hidden" name="challenge_id" id="actionChallengeId" value="1">
            <input type="hidden" name="action_type" id="actionType">
            <input type="hidden" name="complete_action" value="1">
        </form>
    </div>
</section>

<script>
// Mapeamento CORRETO de ações para desafios
/*
const actionToChallengeMap = {
    // Ações de TRANSPORTE -> Desafio 1: Transporte Sustentável
    'transport_use_transporte_público': {challengeId: 1, actionType: 'public_transport'},
    'transport_adote_a_bicicleta': {challengeId: 1, actionType: 'bicycle'},
    'transport_faça_caronas_solidárias': {challengeId: 1, actionType: 'carpool'},
    
    // Ações de ALIMENTAÇÃO -> Desafio 2: Alimentação Consciente
    'consumption_reduza_consumo_de_carne': {challengeId: 2, actionType: 'less_meat'},
    'consumption_compre_de_produtores_locais': {challengeId: 2, actionType: 'local_producers'},
    'consumption_evite_desperdício_de_alimentos': {challengeId: 2, actionType: 'no_food_waste'},
    
    // Ações de CASA -> Desafio 3: Casa Verde
    'home_troque_por_lâmpadas_led': {challengeId: 3, actionType: 'led_lighting'},
    'home_reduza_o_tempo_no_banho': {challengeId: 3, actionType: 'shorter_showers'},
    'home_use_energia_solar': {challengeId: 3, actionType: 'solar_energy'}
};
*/
// NOVO MAPEAMENTO - Cada ação pode ter múltiplos desafios
const actionToChallengesMap = {
    // Ações que servem para MÚLTIPLOS desafios
    'transport_use_transporte_público': [
        {challengeId: 1, actionType: 'public_transport'},  // Transporte Sustentável
        {challengeId: 5, actionType: 'public_transport'}   // Água e Energia
    ],
    
    'transport_adote_a_bicicleta': [
        {challengeId: 1, actionType: 'bicycle'},           // Transporte Sustentável
        {challengeId: 6, actionType: 'bicycle'}            // Desafio Zero Waste
    ],
    
    // Ações que servem para apenas UM desafio
    'transport_faça_caronas_solidárias': [
        {challengeId: 1, actionType: 'carpool'} // Transporte Sustentável
    ],

    'consumption_reduza_consumo_de_carne': [
        {challengeId: 2, actionType: 'less_meat'},         // Alimentação Consciente
        {challengeId: 4, actionType: 'less_meat'},         // Consumo Responsável
        {challengeId: 6, actionType: 'less_meat'}          // Desafio Zero Waste
    ],
    'consumption_compre_de_produtores_locais': [
        {challengeId: 2, actionType: 'local_producers'}, // Alimentação Consciente
        {challengeId: 4, actionType: 'local_producers'} // Consumo Responsável
    ],

    'consumption_evite_desperdício_de_alimentos': [
        {challengeId: 2, actionType: 'no_food_waste'}, // Alimentação Consciente  
        {challengeId: 4, actionType: 'no_food_waste'}, // Consumo Responsável
        {challengeId: 6, actionType: 'no_food_waste'}  // Desafio Zero Waste
    ],

    'home_troque_por_lâmpadas_led': [
        {challengeId: 3, actionType: 'led_lighting'},      // Casa Verde
        {challengeId: 5, actionType: 'led_lighting'}       // Água e Energia
    ],
    
    'home_reduza_o_tempo_no_banho': [
        {challengeId: 3, actionType: 'shorter_showers'}, // Casa Verde
        {challengeId: 5, actionType: 'shorter_showers'} // Água e Energia
    ],
    
    'home_use_energia_solar': [
        {challengeId: 3, actionType: 'solar_energy'} // Casa Verde
    ],
};

function completeAction(actionId) {
    console.log('Completando ação:', actionId);
    
    const challenges = actionToChallengesMap[actionId];
    
    if (challenges && challenges.length > 0) {
        console.log('Ação mapeada para desafios:', challenges);
        
        if (challenges.length === 1) {
            // Comportamento original para uma ação
            document.getElementById('actionChallengeId').value = challenges[0].challengeId;
            document.getElementById('actionType').value = challenges[0].actionType;
            document.getElementById('actionForm').submit();
        } else {
            // NOVO: Mostrar modal para escolher desafio
            showChallengeSelectionModal(actionId, challenges);
        }
    } else {
        console.error('Ação não mapeada:', actionId);
        alert('Esta ação ainda não está vinculada a um desafio específico.');
    }
}

// Animações para as ações
document.addEventListener('DOMContentLoaded', function() {
    const actionItems = document.querySelectorAll('.action-item');
    
    actionItems.forEach(item => {
        item.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-5px)';
            this.style.boxShadow = '0 10px 25px rgba(0,0,0,0.15)';
        });
        
        item.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
            this.style.boxShadow = '0 5px 15px rgba(0,0,0,0.1)';
        });
        
        // Adicionar data-action baseado no conteúdo
        const title = item.querySelector('h4').textContent;
        const category = item.closest('.action-category').querySelector('h3').textContent;
        let actionType = '';
        
        if (category.includes('Casa')) {
            actionType = 'home';
        } else if (category.includes('Transporte')) {
            actionType = 'transport';
        } else if (category.includes('Consumo')) {
            actionType = 'consumption';
        }
        
        const actionId = `${actionType}_${title.toLowerCase().replace(/ /g, '_')}`;
        item.setAttribute('data-action', actionId);
        
        // Atualizar o botão onclick
        const button = item.querySelector('.action-complete-btn');
        if (button) {
            button.setAttribute('onclick', `completeAction('${actionId}')`);
        }
    });
});
</script>

    <!-- Footer -->
    <footer>
        <div class="container">
            <div class="footer-content">
                <div class="footer-column">
                    <h3>EcoClima</h3>
                    <p>Dando voz aos dados. Impulsionando a ação.</p>
                    <div class="social-links">
                        <a href="#"><i>f</i></a>
                        <a href="#"><i>t</i></a>
                        <a href="#"><i>in</i></a>
                        <a href="#"><i>ig</i></a>
                    </div>
                </div>
                
                <div class="footer-column">
                    <h3>Links Rápidos</h3>
                    <ul>
                        <li><a href="#dashboard">Dashboard</a></li>
                        <li><a href="doacoes.php">Doações</a></li>
                        <li><a href="sobre.php">Sobre</a></li>
                        <li><a href="aj.php">Como Ajudar</a></li>
                    </ul>
                </div>
                
                
                
                <div class="footer-column">
                    <h3>Inscreva-se</h3>
                    <p>Receba atualizações sobre nossos projetos e relatórios climáticos.</p>
                    <form>
                        <input type="email" placeholder="Seu e-mail" style="padding: 10px; width: 100%; margin-bottom: 10px; border-radius: 4px; border: none;">
                        <button type="submit" class="btn btn-primary" style="width: 100%;">Inscrever</button>
                    </form>
                </div>
            </div>
            
            <div class="copyright">
                <p>&copy; 2023 EcoClima - Todos os direitos reservados. ONG dedicada ao combate das mudanças climáticas (ODS 13).</p>
                <p>Fontes de dados: Global Carbon Project, NOAA, NASA, IPCC, Our World in Data</p>
            </div>
        </div>
    </footer>

    <!-- Modal for data sources -->
    <div id="data-modal" class="modal-footer">
        <div class="footer-modal-content">
            <span class="footer-close-modal">&times;</span>
            <h3>Fontes de Dados</h3>
            <p>Os dados apresentados neste site são provenientes das seguintes fontes confiáveis:</p>
            <ul>
                <li>Global Carbon Project - Dados de emissões de CO2</li>
                <li>NOAA - Dados de concentração de CO2 na atmosfera</li>
                <li>NASA - Dados de temperatura global</li>
                <li>IPCC - Dados setoriais e projeções</li>
                <li>Our World in Data - Dados históricos e comparativos</li>
            </ul>
        </div>
    </div>

    <script src="https://unpkg.com/leaflet@1.7.1/dist/leaflet.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="js/database.js"></script>
    <script src="js/main.js"></script>
    <script src="js/dashboard.js"></script>
    <script src="https://unpkg.com/leaflet@1.7.1/dist/leaflet.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="js/dashboard.js"></script>
    <script> 
    let currentActionId = '';
let currentChallenges = [];

function showChallengeSelectionModal(actionId, challenges) {
    currentActionId = actionId;
    currentChallenges = challenges;
    
    const modal = document.getElementById('challengeModal');
    const optionsContainer = document.getElementById('challengeOptions');
    
    // Limpar opções anteriores
    optionsContainer.innerHTML = '';
    
    // Buscar informações detalhadas dos desafios
    challenges.forEach(challenge => {
        const challengeInfo = getChallengeInfo(challenge.challengeId);
        
        const optionDiv = document.createElement('div');
        optionDiv.className = 'challenge-option';
        optionDiv.onclick = () => selectChallenge(challenge);
        
        optionDiv.innerHTML = `
            <div class="challenge-info">
                <div class="challenge-details">
                    <div class="challenge-title">${challengeInfo.title}</div>
                    <div class="challenge-description">${challengeInfo.description}</div>
                    <div class="challenge-rewards">
                        ⭐ ${challengeInfo.points} pontos • 🌱 ${challengeInfo.co2}kg CO₂ economizados
                    </div>
                </div>
                <div class="difficulty-badge ${challengeInfo.difficulty}">
                    ${challengeInfo.difficultyText}
                </div>
            </div>
        `;
        
        optionsContainer.appendChild(optionDiv);
    });
    
    modal.style.display = 'flex'; // Usar flex para centralizar
}

function selectChallenge(challenge) {
    console.log('Desafio selecionado:', challenge);
    
    // Registrar ação para o desafio selecionado
    document.getElementById('actionChallengeId').value = challenge.challengeId;
    document.getElementById('actionType').value = challenge.actionType;
    document.getElementById('actionForm').submit();
    
    closeChallengeModal();
}

function closeChallengeModal() {
    const modal = document.getElementById('challengeModal');
    modal.style.display = 'none';
    currentActionId = '';
    currentChallenges = [];
}

// Fechar modal ao pressionar ESC
document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        closeChallengeModal();
    }
});

// Função auxiliar para buscar informações do desafio
function getChallengeInfo(challengeId) {
    const challengeInfo = {
        1: { 
            title: 'Transporte Sustentável', 
            description: 'Use meios de transporte ecológicos por uma semana',
            points: 120, 
            co2: 18.5, 
            difficulty: 'medium', 
            difficultyText: 'Médio' 
        },
        2: { 
            title: 'Alimentação Consciente', 
            description: 'Reduza o consumo de carne e alimentos processados',
            points: 80, 
            co2: 12.3, 
            difficulty: 'easy', 
            difficultyText: 'Fácil' 
        },
        3: { 
            title: 'Casa Verde', 
            description: 'Implemente melhorias de eficiência energética em casa',
            points: 100, 
            co2: 15.7, 
            difficulty: 'medium', 
            difficultyText: 'Médio' 
        },
        4: { 
            title: 'Consumo Responsável', 
            description: 'Adote hábitos de consumo consciente e sustentável',
            points: 60, 
            co2: 9.8, 
            difficulty: 'easy', 
            difficultyText: 'Fácil' 
        },
        5: { 
            title: 'Água e Energia', 
            description: 'Reduza o consumo de água e energia no dia a dia',
            points: 90, 
            co2: 14.2, 
            difficulty: 'medium', 
            difficultyText: 'Médio' 
        },
        6: { 
            title: 'Desafio Zero Waste', 
            description: 'Reduza drasticamente sua produção de lixo',
            points: 200, 
            co2: 32.5, 
            difficulty: 'hard', 
            difficultyText: 'Difícil' 
        }
    };
    
    return challengeInfo[challengeId] || { 
        title: 'Desafio ' + challengeId, 
        description: 'Desafio personalizado',
        points: 0, 
        co2: 0, 
        difficulty: 'medium', 
        difficultyText: 'Médio' 
    };
}
</script>
</body>
</html>