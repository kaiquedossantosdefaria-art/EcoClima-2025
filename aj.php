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
    
    $query = "INSERT INTO view_history (user_id, section_viewed) VALUES (:user_id, 'como_ajudar')";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $_SESSION['user_id']);
    $stmt->execute();
}

// Buscar estatísticas do usuário se estiver logado
$challengeManager = new ChallengeManager();
$userStats = [];
if ($is_logged_in) {
    if (isset($_SESSION['user_id'])) {
    $userStats = $challengeManager->getUserStats($_SESSION['user_id']);
    $activeChallenges = $challengeManager->getActiveChallenges($_SESSION['user_id']);
}
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Como Ajudar - EcoClima</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&family=Roboto:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
    <link rel="icon" type="image/x-icon" href="images/logosemt.ico">
    <style>
        :root {
            --impact-high: #4CAF50;
            --impact-medium: #FF9800;
            --impact-low: #F44336;
        }
        
        .help-hero {
            padding: 140px 0 80px;
            background: linear-gradient(135deg, var(--light-blue) 0%, var(--light-green) 100%);
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        
        .hero-particles {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
        }
        
        .particle {
            position: absolute;
            background: rgba(255,255,255,0.3);
            border-radius: 50%;
            animation: float 6s infinite ease-in-out;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(180deg); }
        }
        
        .help-section {
            padding: 100px 0;
            background-color: var(--neutral-white);
        }
        
        .help-section.alternate {
            background-color: var(--neutral-light);
        }
        
        .help-section.dark {
            background: linear-gradient(135deg, var(--dark-blue) 0%, var(--dark-green) 100%);
            color: white;
        }
        
        .help-section.dark h2,
        .help-section.dark h3,
        .help-section.dark h4 {
            color: white;
        }
        
        .impact-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 30px;
            margin-top: 50px;
        }
        
        .impact-card {
            background: white;
            border-radius: 20px;
            padding: 35px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            transition: all 0.4s ease;
            position: relative;
            overflow: hidden;
            border: 2px solid transparent;
        }
        
        .impact-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 5px;
            background: var(--primary-blue);
        }
        
        .impact-card:hover {
            transform: translateY(-10px);
            border-color: var(--primary-green);
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
        }
        
        .impact-card.high-impact:hover::before { background: var(--impact-high); }
        .impact-card.medium-impact:hover::before { background: var(--impact-medium); }
        .impact-card.low-impact:hover::before { background: var(--impact-low); }
        
        .card-header {
            display: flex;
            align-items: center;
            margin-bottom: 25px;
        }
        
        .impact-icon {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 20px;
            font-size: 1.8rem;
            background: var(--light-blue);
            color: var(--primary-blue);
        }
        
        .impact-badge {
            padding: 6px 15px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: bold;
            text-transform: uppercase;
            margin-left: auto;
        }
        
        .badge-high { background: var(--light-green); color: var(--dark-green); }
        .badge-medium { background: #fff3cd; color: #856404; }
        .badge-low { background: #f8d7da; color: #721c24; }
        
        .impact-meter {
            width: 100%;
            height: 12px;
            background: #e0e0e0;
            border-radius: 6px;
            margin: 20px 0;
            overflow: hidden;
            position: relative;
        }
        
        .impact-level {
            height: 100%;
            border-radius: 6px;
            transition: width 1s ease-in-out;
        }
        
        .impact-stats {
            display: flex;
            justify-content: space-between;
            margin: 25px 0;
            padding: 20px;
            background: var(--neutral-light);
            border-radius: 12px;
        }
        
        .stat-item {
            text-align: center;
            flex: 1;
        }
        
        .stat-value {
            font-size: 1.8rem;
            font-weight: bold;
            color: var(--primary-blue);
            display: block;
        }
        
        .stat-label {
            font-size: 0.85rem;
            color: var(--neutral-gray);
        }
        
        .action-list {
            margin: 25px 0;
        }
        
        .action-item {
            display: flex;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .action-item:last-child {
            border-bottom: none;
        }
        
        .action-check {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            background: var(--light-green);
            color: var(--dark-green);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
            flex-shrink: 0;
            font-size: 0.8rem;
        }
        
        .resources-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 25px;
            margin-top: 40px;
        }
        
        .resource-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            text-align: center;
            border: 2px solid transparent;
        }
        
        .resource-card:hover {
            transform: translateY(-5px);
            border-color: var(--primary-blue);
        }
        
        .resource-icon {
            font-size: 2.5rem;
            color: var(--primary-blue);
            margin-bottom: 20px;
        }
        
        .reference-section {
            background: white;
            border-radius: 15px;
            padding: 40px;
            margin-top: 40px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }
        
        .reference-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
            margin-top: 30px;
        }
        
        .reference-card {
            padding: 20px;
            background: var(--neutral-light);
            border-radius: 10px;
            border-left: 4px solid var(--primary-blue);
        }
        
        .progress-section {
            background: white;
            border-radius: 20px;
            padding: 40px;
            margin: 50px 0;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .progress-circle {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            background: conic-gradient(var(--primary-green) 0% 25%, var(--light-blue) 25% 100%);
            margin: 0 auto 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }
        
        .progress-circle::before {
            content: '';
            position: absolute;
            width: 120px;
            height: 120px;
            background: white;
            border-radius: 50%;
        }
        
        .progress-text {
            position: relative;
            z-index: 1;
            font-weight: bold;
            font-size: 1.5rem;
            color: var(--dark-blue);
        }
        
        .interactive-demo {
            background: white;
            border-radius: 20px;
            padding: 40px;
            margin: 50px 0;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .demo-controls {
            display: flex;
            gap: 20px;
            margin: 30px 0;
            flex-wrap: wrap;
        }
        
        .demo-btn {
            padding: 12px 24px;
            border: 2px solid var(--primary-blue);
            background: white;
            color: var(--primary-blue);
            border-radius: 25px;
            cursor: pointer;
            transition: all 0.3s;
            font-weight: 500;
        }
        
        .demo-btn.active {
            background: var(--primary-blue);
            color: white;
        }
        
        .demo-result {
            background: var(--neutral-light);
            padding: 25px;
            border-radius: 15px;
            margin-top: 30px;
            display: none;
        }
        
        .demo-result.active {
            display: block;
            animation: fadeIn 0.5s ease;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .cta-section {
            text-align: center;
            padding: 80px 0;
            background: linear-gradient(135deg, var(--primary-blue) 0%, var(--primary-green) 100%);
            color: white;
        }
        
        .cta-section h2 {
            color: white;
            margin-bottom: 20px;
        }
        
        .btn-white {
            background: white;
            color: var(--primary-blue);
            border: none;
        }
        
        .btn-white:hover {
            background: var(--neutral-light);
            transform: translateY(-2px);
        }
        
        @media (max-width: 768px) {
            .impact-grid {
                grid-template-columns: 1fr;
            }
            
            .card-header {
                flex-direction: column;
                text-align: center;
            }
            
            .impact-icon {
                margin-right: 0;
                margin-bottom: 15px;
            }
            
            .impact-badge {
                margin-left: 0;
                margin-top: 10px;
            }
            
            .impact-stats {
                flex-direction: column;
                gap: 15px;
            }
            
            .demo-controls {
                justify-content: center;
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
                    <li><a href="index.php#dashboard">Dashboard</a></li>
                    <li><a href="doacoes.php">Doações</a></li>
                    <li><a href="sobre.php">Sobre</a></li>
                    <li><a href="aj.php" class="active">Como Ajudar</a></li>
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
    <section class="help-hero">
        <div class="hero-particles" id="particles"></div>
        <div class="container">
            <h1 style="font-size: 3.5rem; margin-bottom: 1.5rem;">Seu Poder de Mudança</h1>
            <p style="font-size: 1.4rem; max-width: 800px; margin: 0 auto 2.5rem;">Descubra como suas ações diárias podem ter um impacto real no combate às mudanças climáticas</p>
            
            <?php if ($is_logged_in && !empty($userStats)): ?>
            <div style="background: rgba(255,255,255,0.9); padding: 25px; border-radius: 15px; display: inline-block; backdrop-filter: blur(10px);">
                <h3 style="margin-bottom: 15px; color: var(--dark-blue);">Seu Impacto Atual</h3>
                <div style="display: flex; gap: 30px; justify-content: center;">
                    <div style="text-align: center;">
                        <div style="font-size: 2rem; font-weight: bold; color: var(--primary-green);"><?php echo $userStats['total_actions'] ?? 0; ?></div>
                        <div style="font-size: 0.9rem; color: var(--neutral-gray);">Ações Realizadas</div>
                    </div>
                    <div style="text-align: center;">
                        <div style="font-size: 2rem; font-weight: bold; color: var(--primary-green);"><?php echo number_format($userStats['total_co2_saved'] ?? 0, 1); ?>kg</div>
                        <div style="font-size: 0.9rem; color: var(--neutral-gray);">CO₂ Economizado</div>
                    </div>
                    <div style="text-align: center;">
                        <div style="font-size: 2rem; font-weight: bold; color: var(--primary-green);"><?php echo $userStats['total_points'] ?? 0; ?></div>
                        <div style="font-size: 0.9rem; color: var(--neutral-gray);">Pontos Ganhos</div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Impact Calculator Section -->
    <section class="help-section">
        <div class="container">
            <div class="section-title">
                <h2>Calculadora de Impacto Pessoal</h2>
                <p>Veja como suas escolhas diárias se traduzem em redução de emissões</p>
            </div>
            
            <div class="interactive-demo">
                <h3 style="text-align: center; margin-bottom: 30px;">Simule o Impacto das Suas Ações</h3>
                
                <div class="demo-controls">
                    <button class="demo-btn active" data-action="transport">🚗 Transporte</button>
                    <button class="demo-btn" data-action="energy">⚡ Energia</button>
                    <button class="demo-btn" data-action="food">🍎 Alimentação</button>
                    <button class="demo-btn" data-action="consumption">🛒 Consumo</button>
                </div>
                
                <div id="transport-demo" class="demo-result active">
                    <h4>Impacto do Transporte</h4>
                    <p>Substituir o carro por alternativas sustentáveis:</p>
                    <div class="impact-stats">
                        <div class="stat-item">
                            <span class="stat-value">2.4t</span>
                            <span class="stat-label">CO₂/ano economizado</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-value">R$ 5.200</span>
                            <span class="stat-label">Economia anual</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-value">15 árvores</span>
                            <span class="stat-label">Equivalente em absorção</span>
                        </div>
                    </div>
                </div>
                
                <div id="energy-demo" class="demo-result">
                    <h4>Impacto Energético</h4>
                    <p>Otimização do consumo de energia residencial:</p>
                    <div class="impact-stats">
                        <div class="stat-item">
                            <span class="stat-value">1.2t</span>
                            <span class="stat-label">CO₂/ano economizado</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-value">R$ 1.800</span>
                            <span class="stat-label">Economia anual</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-value">8 árvores</span>
                            <span class="stat-label">Equivalente em absorção</span>
                        </div>
                    </div>
                </div>
                
                <div id="food-demo" class="demo-result">
                    <h4>Impacto Alimentar</h4>
                    <p>Redução do consumo de carne e desperdício:</p>
                    <div class="impact-stats">
                        <div class="stat-item">
                            <span class="stat-value">0.8t</span>
                            <span class="stat-label">CO₂/ano economizado</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-value">R$ 2.400</span>
                            <span class="stat-label">Economia anual</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-value">5 árvores</span>
                            <span class="stat-label">Equivalente em absorção</span>
                        </div>
                    </div>
                </div>
                
                <div id="consumption-demo" class="demo-result">
                    <h4>Impacto do Consumo</h4>
                    <p>Consumo consciente e redução de resíduos:</p>
                    <div class="impact-stats">
                        <div class="stat-item">
                            <span class="stat-value">0.6t</span>
                            <span class="stat-label">CO₂/ano economizado</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-value">R$ 3.000</span>
                            <span class="stat-label">Economia anual</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-value">4 árvores</span>
                            <span class="stat-label">Equivalente em absorção</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- High Impact Actions Section -->
    <section class="help-section alternate">
        <div class="container">
            <div class="section-title">
                <h2>Ações de Alto Impacto</h2>
                <p>Mudanças que fazem a maior diferença na sua pegada de carbono</p>
            </div>
            
            <div class="impact-grid">
                <div class="impact-card high-impact">
                    <div class="card-header">
                        <div class="impact-icon">
                            <i class="fas fa-car-alt"></i>
                        </div>
                        <h3>Mobilidade Elétrica</h3>
                        <span class="impact-badge badge-high">Alto Impacto</span>
                    </div>
                    
                    <p>Transição para veículos elétricos ou híbridos pode reduzir em até 70% as emissões de transporte pessoal.</p>
                    
                    <div class="impact-meter">
                        <div class="impact-level" style="background: var(--impact-high); width: 90%;"></div>
                    </div>
                    
                    <div class="impact-stats">
                        <div class="stat-item">
                            <span class="stat-value">2.5t</span>
                            <span class="stat-label">CO₂/ano</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-value">R$ 4.500</span>
                            <span class="stat-label">Economia</span>
                        </div>
                    </div>
                    
                    <div class="action-list">
                        <div class="action-item">
                            <div class="action-check"><i class="fas fa-check"></i></div>
                            <span>Substitua um veículo a combustão por elétrico</span>
                        </div>
                        <div class="action-item">
                            <div class="action-check"><i class="fas fa-check"></i></div>
                            <span>Use transporte público para trajetos longos</span>
                        </div>
                        <div class="action-item">
                            <div class="action-check"><i class="fas fa-check"></i></div>
                            <span>Adote bicicleta elétrica para deslocamentos médios</span>
                        </div>
                    </div>
                </div>
                
                <div class="impact-card high-impact">
                    <div class="card-header">
                        <div class="impact-icon">
                            <i class="fas fa-solar-panel"></i>
                        </div>
                        <h3>Energia Solar Residencial</h3>
                        <span class="impact-badge badge-high">Alto Impacto</span>
                    </div>
                    
                    <p>Instalação de painéis solares pode suprir até 100% da energia residencial com emissão zero.</p>
                    
                    <div class="impact-meter">
                        <div class="impact-level" style="background: var(--impact-high); width: 85%;"></div>
                    </div>
                    
                    <div class="impact-stats">
                        <div class="stat-item">
                            <span class="stat-value">3.2t</span>
                            <span class="stat-label">CO₂/ano</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-value">R$ 3.200</span>
                            <span class="stat-label">Economia</span>
                        </div>
                    </div>
                    
                    <div class="action-list">
                        <div class="action-item">
                            <div class="action-check"><i class="fas fa-check"></i></div>
                            <span>Instale painéis solares no telhado</span>
                        </div>
                        <div class="action-item">
                            <div class="action-check"><i class="fas fa-check"></i></div>
                            <span>Opte por energia renovável na concessionária</span>
                        </div>
                        <div class="action-item">
                            <div class="action-check"><i class="fas fa-check"></i></div>
                            <span>Use aquecedor solar para água</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Medium Impact Actions Section -->
    <section class="help-section">
        <div class="container">
            <div class="section-title">
                <h2>Ações de Médio Impacto</h2>
                <p>Mudanças significativas com implementação mais acessível</p>
            </div>
            
            <div class="impact-grid">
                <div class="impact-card medium-impact">
                    <div class="card-header">
                        <div class="impact-icon">
                            <i class="fas fa-home"></i>
                        </div>
                        <h3>Eficiência Energética</h3>
                        <span class="impact-badge badge-medium">Médio Impacto</span>
                    </div>
                    
                    <p>Otimização do consumo energético residencial através de tecnologias e hábitos eficientes.</p>
                    
                    <div class="impact-meter">
                        <div class="impact-level" style="background: var(--impact-medium); width: 65%;"></div>
                    </div>
                    
                    <div class="impact-stats">
                        <div class="stat-item">
                            <span class="stat-value">1.5t</span>
                            <span class="stat-label">CO₂/ano</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-value">R$ 1.800</span>
                            <span class="stat-label">Economia</span>
                        </div>
                    </div>
                    
                    <div class="action-list">
                        <div class="action-item">
                            <div class="action-check"><i class="fas fa-check"></i></div>
                            <span>Substitua todas as lâmpadas por LED</span>
                        </div>
                        <div class="action-item">
                            <div class="action-check"><i class="fas fa-check"></i></div>
                            <span>Use eletrodomésticos com eficiência A++</span>
                        </div>
                        <div class="action-item">
                            <div class="action-check"><i class="fas fa-check"></i></div>
                            <span>Instale termostatos inteligentes</span>
                        </div>
                    </div>
                </div>
                
                <div class="impact-card medium-impact">
                    <div class="card-header">
                        <div class="impact-icon">
                            <i class="fas fa-utensils"></i>
                        </div>
                        <h3>Alimentação Sustentável</h3>
                        <span class="impact-badge badge-medium">Médio Impacto</span>
                    </div>
                    
                    <p>Mudanças na dieta que reduzem significativamente a pegada de carbono alimentar.</p>
                    
                    <div class="impact-meter">
                        <div class="impact-level" style="background: var(--impact-medium); width: 60%;"></div>
                    </div>
                    
                    <div class="impact-stats">
                        <div class="stat-item">
                            <span class="stat-value">0.9t</span>
                            <span class="stat-label">CO₂/ano</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-value">R$ 1.200</span>
                            <span class="stat-label">Economia</span>
                        </div>
                    </div>
                    
                    <div class="action-list">
                        <div class="action-item">
                            <div class="action-check"><i class="fas fa-check"></i></div>
                            <span>Reduza consumo de carne vermelha em 50%</span>
                        </div>
                        <div class="action-item">
                            <div class="action-check"><i class="fas fa-check"></i></div>
                            <span>Compre de produtores locais e sazonais</span>
                        </div>
                        <div class="action-item">
                            <div class="action-check"><i class="fas fa-check"></i></div>
                            <span>Elimine o desperdício de alimentos</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Scientific References Section -->
    <section class="help-section alternate">
        <div class="container">
            <div class="section-title">
                <h2>Base Científica e Referências</h2>
                <p>Nossas recomendações são baseadas em pesquisas científicas e dados de fontes confiáveis</p>
            </div>
            
            <div class="reference-section">
                <h3 style="text-align: center; margin-bottom: 30px;">Fontes e Pesquisas</h3>
                
                <div class="reference-grid">
                    <div class="reference-card">
                        <h4><i class="fas fa-globe-americas"></i> IPCC - Painel Intergovernamental sobre Mudanças Climáticas</h4>
                        <p>Relatórios de avaliação sobre as mudanças climáticas, impactos e estratégias de mitigação.</p>
                        <a href="https://www.ipcc.ch" target="_blank" style="font-size: 0.9rem; color: var(--primary-blue);">Acessar Relatórios →</a>
                    </div>
                    
                    <div class="reference-card">
                        <h4><i class="fas fa-satellite"></i> NASA Climate Change</h4>
                        <p>Dados de satélite, pesquisas e visualizações sobre mudanças climáticas globais.</p>
                        <a href="https://climate.nasa.gov" target="_blank" style="font-size: 0.9rem; color: var(--primary-blue);">Explorar Dados →</a>
                    </div>
                    
                    <div class="reference-card">
                        <h4><i class="fas fa-chart-line"></i> Global Carbon Project</h4>
                        <p>Dados anuais sobre emissões globais de carbono e orçamento de carbono.</p>
                        <a href="https://www.globalcarbonproject.org" target="_blank" style="font-size: 0.9rem; color: var(--primary-blue);">Ver Dados →</a>
                    </div>
                    
                    <div class="reference-card">
                        <h4><i class="fas fa-database"></i> Our World in Data</h4>
                        <p>Dados e pesquisas sobre mudanças climáticas e desenvolvimento sustentável.</p>
                        <a href="https://ourworldindata.org/climate-change" target="_blank" style="font-size: 0.9rem; color: var(--primary-blue);">Acessar Estatísticas →</a>
                    </div>
                </div>
                
                <div style="margin-top: 40px; padding: 25px; background: var(--neutral-light); border-radius: 12px;">
                    <h4 style="margin-bottom: 15px;">Metodologia de Cálculo</h4>
                    <p>Nossos cálculos de impacto são baseados em:</p>
                    <ul style="columns: 2; margin-top: 15px;">
                        <li>Fatores de emissão do IPCC</li>
                        <li>Dados de consumo médio brasileiro</li>
                        <li>Pesquisas de ciclo de vida de produtos</li>
                        <li>Dados de eficiência energética</li>
                        <li>Estudos de pegada hídrica e carbono</li>
                        <li>Análises de custo-benefício ambiental</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="cta-section">
        <div class="container">
            <h2>Pronto para Fazer a Diferença?</h2>
            <p style="max-width: 600px; margin: 0 auto 30px; font-size: 1.1rem;">Junte-se a milhares de pessoas que já estão transformando suas ações diárias em impacto positivo para o planeta.</p>
            
            <?php if ($is_logged_in): ?>
                <a href="index.php#sustainable-actions" class="btn btn-white">Continuar Minhas Ações</a>
            <?php else: ?>
                <a href="cadastro.php" class="btn btn-white">Começar Minha Jornada</a>
                <a href="login.php" class="btn btn-outline" style="margin-left: 15px; background: transparent; color: white; border-color: white;">Fazer Login</a>
            <?php endif; ?>
        </div>
    </section>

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
                        <li><a href="index.php">Início</a></li>
                        <li><a href="index.php#dashboard">Dashboard</a></li>
                        <li><a href="doacoes.php">Doações</a></li>
                        <li><a href="sobre.php">Sobre</a></li>
                        <li><a href="como_ajudar.php">Como Ajudar</a></li>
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
                <p>Fontes de dados: Global Carbon Project, NOAA, NASA, IPCC, Our World in Data, World Resources Institute</p>
            </div>
        </div>
    </footer>

    <script>
        // Partículas animadas no hero
        document.addEventListener('DOMContentLoaded', function() {
            createParticles();
            setupDemoInteractivity();
        });
        
        function createParticles() {
            const container = document.getElementById('particles');
            const particleCount = 15;
            
            for (let i = 0; i < particleCount; i++) {
                const particle = document.createElement('div');
                particle.className = 'particle';
                
                // Posição aleatória
                const size = Math.random() * 60 + 20;
                const left = Math.random() * 100;
                const top = Math.random() * 100;
                const delay = Math.random() * 5;
                
                particle.style.width = `${size}px`;
                particle.style.height = `${size}px`;
                particle.style.left = `${left}%`;
                particle.style.top = `${top}%`;
                particle.style.animationDelay = `${delay}s`;
                particle.style.opacity = Math.random() * 0.3 + 0.1;
                
                container.appendChild(particle);
            }
        }
        
        function setupDemoInteractivity() {
            const demoButtons = document.querySelectorAll('.demo-btn');
            const demoResults = document.querySelectorAll('.demo-result');
            
            demoButtons.forEach(button => {
                button.addEventListener('click', function() {
                    // Remover classe active de todos os botões
                    demoButtons.forEach(btn => btn.classList.remove('active'));
                    // Adicionar classe active ao botão clicado
                    this.classList.add('active');
                    
                    // Obter o tipo de ação
                    const action = this.getAttribute('data-action');
                    
                    // Esconder todos os resultados
                    demoResults.forEach(result => result.classList.remove('active'));
                    
                    // Mostrar o resultado correspondente
                    document.getElementById(`${action}-demo`).classList.add('active');
                });
            });
        }
        
        // Animação dos medidores de impacto
        function animateMeters() {
            const meters = document.querySelectorAll('.impact-level');
            meters.forEach(meter => {
                const width = meter.style.width;
                meter.style.width = '0%';
                setTimeout(() => {
                    meter.style.width = width;
                }, 500);
            });
        }
        
        // Iniciar animação quando a página carregar
        window.addEventListener('load', animateMeters);
        
        // Efeito de digitação no título
        document.addEventListener('DOMContentLoaded', function() {
            const title = document.querySelector('.help-hero h1');
            if (title) {
                title.style.opacity = '0';
                setTimeout(() => {
                    title.style.transition = 'opacity 1s ease-in';
                    title.style.opacity = '1';
                }, 300);
            }
        });
    </script>
</body>
</html>