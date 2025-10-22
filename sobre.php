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
    
    $query = "INSERT INTO view_history (user_id, section_viewed) VALUES (:user_id, 'sobre')";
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
    <title>Sobre Nós - EcoClima</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&family=Roboto:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
    <link rel="icon" type="image/x-icon" href="images/logosemt.ico">
    <style>
        .team-section {
            padding: 100px 0;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        }
        
        .team-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
            margin-top: 50px;
        }
        
        .team-member {
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        
        .team-member::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 5px;
            background: var(--primary-blue);
        }
        
        .team-member:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
        }
        
        .member-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            margin: 0 auto 20px;
            background: linear-gradient(135deg, var(--light-blue), var(--light-green));
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            color: var(--primary-blue);
            border: 4px solid white;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .member-name {
            font-size: 1.4rem;
            color: var(--dark-blue);
            margin-bottom: 8px;
        }
        
        .member-role {
            color: var(--primary-blue);
            font-weight: 600;
            margin-bottom: 15px;
            padding: 5px 15px;
            background: var(--light-blue);
            border-radius: 20px;
            display: inline-block;
        }
        
        .member-bio {
            color: var(--neutral-gray);
            line-height: 1.6;
            margin-bottom: 20px;
        }
        
        .member-contributions {
            background: var(--neutral-light);
            padding: 15px;
            border-radius: 10px;
            margin-top: 15px;
            text-align: left;
        }
        
        .contributions-title {
            font-size: 0.9rem;
            font-weight: 600;
            color: var(--dark-blue);
            margin-bottom: 8px;
            display: flex;
            align-items: center;
        }
        
        .contributions-title i {
            margin-right: 8px;
            color: var(--primary-green);
        }
        
        .contributions-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .contributions-list li {
            padding: 5px 0;
            font-size: 0.85rem;
            color: var(--neutral-gray);
            position: relative;
            padding-left: 20px;
        }
        
        .contributions-list li::before {
            content: '✓';
            position: absolute;
            left: 0;
            color: var(--primary-green);
            font-weight: bold;
        }
        
        .school-section {
            padding: 100px 0;
            background: white;
        }
        
        .school-content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 50px;
            align-items: center;
        }
        
        .school-info h3 {
            font-size: 2.2rem;
            color: var(--dark-blue);
            margin-bottom: 25px;
        }
        
        .school-info p {
            color: var(--neutral-gray);
            margin-bottom: 20px;
            line-height: 1.7;
            font-size: 1.1rem;
        }
        
        .school-image {
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 15px 40px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
        }
        
        .school-image:hover {
            transform: scale(1.02);
        }
        
        .school-image img {
            width: 100%;
            height: auto;
            display: block;
        }
        
        .project-timeline {
            background: var(--neutral-light);
            padding: 25px;
            border-radius: 15px;
            margin-top: 30px;
        }
        
        .timeline-title {
            font-size: 1.2rem;
            color: var(--dark-blue);
            margin-bottom: 20px;
            text-align: center;
        }
        
        .timeline-steps {
            display: flex;
            justify-content: space-between;
            position: relative;
        }
        
        .timeline-steps::before {
            content: '';
            position: absolute;
            top: 20px;
            left: 0;
            right: 0;
            height: 3px;
            background: var(--primary-blue);
            z-index: 1;
        }
        
        .timeline-step {
            text-align: center;
            position: relative;
            z-index: 2;
            flex: 1;
        }
        
        .step-number {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--primary-blue);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 10px;
            font-weight: bold;
        }
        
        .step-label {
            font-size: 0.85rem;
            color: var(--neutral-gray);
            font-weight: 500;
        }
        
        @media (max-width: 768px) {
            .team-grid {
                grid-template-columns: 1fr;
            }
            
            .school-content {
                grid-template-columns: 1fr;
            }
            
            .school-image {
                order: -1;
            }
            
            .timeline-steps {
                flex-direction: column;
                gap: 20px;
            }
            
            .timeline-steps::before {
                display: none;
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
    <section class="about-hero">
        <div class="container">
            <h2>Sobre Nós</h2>
            <p>Conheça a equipe por trás do EcoClima - alunos da ETEC de Taubaté apaixonados por tecnologia e sustentabilidade, unidos para combater as mudanças climáticas através da inovação.</p>
        </div>
    </section>

    <!-- Team Section -->
    <section class="team-section">
        <div class="container">
            <div class="section-title">
                <h2>Nossa Equipe</h2>
                <p>Conheça os talentosos alunos responsáveis pelo desenvolvimento do EcoClima</p>
            </div>
            
            <div class="team-grid">
                <!-- Eloa -->
                <div class="team-member">
                    <div class="member-avatar">
                        <i class="fas fa-file-alt"></i>
                    </div>
                    <h3 class="member-name">Eloá</h3>
                    <p class="member-role">Documentação e Apresentação</p>
                    <p class="member-bio">Responsável pela criação da documentação completa do projeto e materiais de apresentação que comunicam nossa missão de forma clara e impactante.</p>
                    <div class="member-contributions">
                        <div class="contributions-title">
                            <i class="fas fa-tasks"></i>
                            Principais Contribuições
                        </div>
                        <ul class="contributions-list">
                            <li>Desenvolvimento da documentação do projeto</li>
                            <li>Criação do banner de apresentação</li>
                            <li>Organização dos materiais visuais</li>
                            <li>Preparação da apresentação final</li>
                        </ul>
                    </div>
                </div>
                
                <!-- José Gabriel -->
                <div class="team-member">
                    <div class="member-avatar">
                        <i class="fas fa-search"></i>
                    </div>
                    <h3 class="member-name">José Gabriel</h3>
                    <p class="member-role">Pesquisa e Análise</p>
                    <p class="member-bio">Especialista em pesquisa de mercado e análise de dados, garantindo que o EcoClima atenda às reais necessidades dos usuários interessados em sustentabilidade.</p>
                    <div class="member-contributions">
                        <div class="contributions-title">
                            <i class="fas fa-tasks"></i>
                            Principais Contribuições
                        </div>
                        <ul class="contributions-list">
                            <li>Pesquisa de mercado e concorrência</li>
                            <li>Análise de necessidades do usuário</li>
                            <li>Definição de funcionalidades principais</li>
                            <li>Estudo de viabilidade do projeto</li>
                        </ul>
                    </div>
                </div>
                
                <!-- Kaique -->
                <div class="team-member">
                    <div class="member-avatar">
                        <i class="fas fa-code"></i>
                    </div>
                    <h3 class="member-name">Kaique</h3>
                    <p class="member-role">Desenvolvedor Full-Stack</p>
                    <p class="member-bio">Desenvolveu a estrutura técnica do EcoClima, implementando funcionalidades tanto no front-end quanto no back-end para criar uma experiência completa e funcional.</p>
                    <div class="member-contributions">
                        <div class="contributions-title">
                            <i class="fas fa-tasks"></i>
                            Principais Contribuições
                        </div>
                        <ul class="contributions-list">
                            <li>Desenvolvimento do código front-end e back-end</li>
                            <li>Implementação do sistema de banco de dados</li>
                            <li>Criação da estrutura de autenticação</li>
                        </ul>
                    </div>
                </div>
                
                <!-- Kauã Oliveira -->
                <div class="team-member">
                    <div class="member-avatar">
                        <i class="fas fa-lightbulb"></i>
                    </div>
                    <h3 class="member-name">Kauã Oliveira</h3>
                    <p class="member-role">Pesquisa e Concept</p>
                    <p class="member-bio">Responsável pela pesquisa inicial e desenvolvimento do conceito do projeto, definindo a direção criativa e as bases do que se tornaria o EcoClima.</p>
                    <div class="member-contributions">
                        <div class="contributions-title">
                            <i class="fas fa-tasks"></i>
                            Principais Contribuições
                        </div>
                        <ul class="contributions-list">
                            <li>Pesquisa inicial e desenvolvimento do conceito</li>
                            <li>Definição do escopo do projeto</li>
                            <li>Análise de tendências em tecnologia verde</li>
                            <li>Planejamento estratégico inicial</li>
                        </ul>
                    </div>
                </div>
                
                <!-- Maria Clara -->
                <div class="team-member">
                    <div class="member-avatar">
                        <i class="fas fa-file-powerpoint"></i>
                    </div>
                    <h3 class="member-name">Maria Clara</h3>
                    <p class="member-role">Documentação e Design</p>
                    <p class="member-bio">Trabalhou na criação da documentação e materiais visuais de apresentação, garantindo que o projeto fosse comunicado de forma profissional e atraente.</p>
                    <div class="member-contributions">
                        <div class="contributions-title">
                            <i class="fas fa-tasks"></i>
                            Principais Contribuições
                        </div>
                        <ul class="contributions-list">
                            <li>Elaboração da documentação do projeto</li>
                            <li>Design do banner de apresentação</li>
                            <li>Preparação de materiais visuais</li>
                            <li>Organização da apresentação final</li>
                        </ul>
                    </div>
                </div>
                
                <!-- Thiago -->
                <div class="team-member">
                    <div class="member-avatar">
                        <i class="fas fa-bug"></i>
                    </div>
                    <h3 class="member-name">Thiago</h3>
                    <p class="member-role">Desenvolvedor e Quality Assurance</p>
                    <p class="member-bio">Contribuiu com o desenvolvimento do site e foi responsável por identificar e corrigir erros, garantindo a qualidade e estabilidade da plataforma EcoClima.</p>
                    <div class="member-contributions">
                        <div class="contributions-title">
                            <i class="fas fa-tasks"></i>
                            Principais Contribuições
                        </div>
                        <ul class="contributions-list">
                            <li>Desenvolvimento de funcionalidades do site</li>
                            <li>Identificação e correção de bugs</li>
                            <li>Testes de qualidade e usabilidade</li>
                            <li>Otimização do código e performance</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- School Section -->
    <section class="school-section">
        <div class="container">
            <div class="school-content">
                <div class="school-info">
                    <h3>ETEC de Taubaté</h3>
                    <p>Nossa equipe é formada por alunos da Escola Técnica Estadual de Taubaté, uma instituição de ensino que valoriza a inovação, tecnologia e responsabilidade social.</p>
                    <p>Através do programa de formação técnica, desenvolvemos habilidades que nos permitem criar soluções reais para problemas complexos, como as mudanças climáticas.</p>
                    <p>O EcoClima nasceu como um projeto acadêmico e evoluiu para uma iniciativa com potencial de impacto global, graças ao apoio e incentivo de nossos professores.</p>
                    
                    <div class="project-timeline">
                        <div class="timeline-title">Linha do Tempo do Projeto</div>
                        <div class="timeline-steps">
                            <div class="timeline-step">
                                <div class="step-number">1</div>
                                <div class="step-label">Pesquisa</div>
                            </div>
                            <div class="timeline-step">
                                <div class="step-number">2</div>
                                <div class="step-label">Planejamento</div>
                            </div>
                            <div class="timeline-step">
                                <div class="step-number">3</div>
                                <div class="step-label">Desenvolvimento</div>
                            </div>
                            <div class="timeline-step">
                                <div class="step-number">4</div>
                                <div class="step-label">Documentação</div>
                            </div>
                            <div class="timeline-step">
                                <div class="step-number">5</div>
                                <div class="step-label">Apresentação</div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="school-image">
                    <img src="images/etec_taubate.jpg" alt="ETEC de Taubaté">
                </div>
            </div>
        </div>
    </section>

    <!-- Collaboration Section -->
    <section class="help-section alternate">
        <div class="container">
            <div class="section-title">
                <h2>Nossa Metodologia de Trabalho</h2>
                <p>Como seis talentos distintos se uniram para criar uma solução inovadora</p>
            </div>
            
            <div style="max-width: 800px; margin: 0 auto;">
                <div style="background: white; padding: 30px; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.1);">
                    <h3 style="text-align: center; margin-bottom: 25px; color: var(--dark-blue);">Abordagem Colaborativa</h3>
                    
                    <div style="display: grid; grid-template-columns: auto-fit, minmax(250px, 1fr); gap: 20px;">
                        <div style="text-align: center; padding: 20px;">
                            <div style="font-size: 2.5rem; margin-bottom: 15px;">🔍</div>
                            <h4 style="color: var(--dark-blue); margin-bottom: 10px;">Fase de Pesquisa</h4>
                            <p style="color: var(--neutral-gray); font-size: 0.9rem;">Kauã e José Gabriel conduziram pesquisas de mercado e análise de necessidades para definir o escopo do projeto.</p>
                        </div>
                        
                        <div style="text-align: center; padding: 20px;">
                            <div style="font-size: 2.5rem; margin-bottom: 15px;">💻</div>
                            <h4 style="color: var(--dark-blue); margin-bottom: 10px;">Fase de Desenvolvimento</h4>
                            <p style="color: var(--neutral-gray); font-size: 0.9rem;">Kaique e Thiago trabalharam no desenvolvimento técnico e garantia de qualidade do site EcoClima.</p>
                        </div>
                        
                        <div style="text-align: center; padding: 20px;">
                            <div style="font-size: 2.5rem; margin-bottom: 15px;">📋</div>
                            <h4 style="color: var(--dark-blue); margin-bottom: 10px;">Fase de Documentação</h4>
                            <p style="color: var(--neutral-gray); font-size: 0.9rem;">Eloá e Maria Clara criaram a documentação completa e materiais de apresentação do projeto.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <div><br></div>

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
                        <li><a href="doacoes.php">Doações</a></li>
                        <li><a href="sobre.php">Sobre</a></li>
                        <li><a href="como_ajudar.php">Como Ajudar</a></li>
                    </ul>
                </div>
                
                <div class="footer-column">
                    <h3>Contato</h3>
                    <p>ETEC de Taubaté</p>
                    <p>Taubaté, SP - Brasil</p>
                    <p>Email: contato@ecoclima.org</p>
                </div>
            </div>
            
            <div class="copyright">
                <p>&copy; 2023 EcoClima - Todos os direitos reservados. ONG dedicada ao combate das mudanças climáticas (ODS 13).</p>
                <p>Desenvolvido por alunos da ETEC de Taubaté.</p>
            </div>
        </div>
    </footer>

    <script>
        // Animação suave ao rolar a página
        document.addEventListener('DOMContentLoaded', function() {
            // Animação dos cards da equipe
            const teamMembers = document.querySelectorAll('.team-member');
            teamMembers.forEach((member, index) => {
                member.style.opacity = '0';
                member.style.transform = 'translateY(30px)';
                
                setTimeout(() => {
                    member.style.transition = 'all 0.6s ease';
                    member.style.opacity = '1';
                    member.style.transform = 'translateY(0)';
                }, 200 * index);
            });
            
            // Animação da linha do tempo
            const timelineSteps = document.querySelectorAll('.timeline-step');
            timelineSteps.forEach((step, index) => {
                step.style.opacity = '0';
                
                setTimeout(() => {
                    step.style.transition = 'opacity 0.5s ease';
                    step.style.opacity = '1';
                }, 300 * index);
            });
        });
    </script>
</body>
</html>