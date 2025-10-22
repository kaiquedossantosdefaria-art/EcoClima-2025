<?php
class Database {
    private $host = 'localhost';
    private $db_name = 'ecoclima';
    private $username = 'root';
    private $password = '';
    public $conn;

    public function getConnection() {
        $this->conn = null;
        
        try {
            $this->conn = new PDO("mysql:host=" . $this->host . ";dbname=" . $this->db_name, $this->username, $this->password);
            $this->conn->exec("set names utf8");
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            // Debug: Verificar se conectou
            error_log("Conexão com o banco estabelecida com sucesso");
            
        } catch(PDOException $exception) {
            error_log("Erro de conexão: " . $exception->getMessage());
            throw new Exception("Erro de conexão com o banco de dados: " . $exception->getMessage());
            // header("Location:createdb.php");
        }
        
        return $this->conn;
    }
}

$host = "localhost";
$dbname = "ecoclima";
$username = "root";
$password = "";
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    header("Location:config/createdb.php");
    die("Erro ao conectar com o banco de dados: " . $e->getMessage());
}

class UserManager {
    private $db;

    public function __construct() {
        try {
            $database = new Database();
            $this->db = $database->getConnection();
            
            // Verificar se a conexão foi estabelecida
            if ($this->db === null) {
                throw new Exception("Falha ao obter conexão com o banco de dados.");
            }
            
            error_log("UserManager inicializado com sucesso");
            
        } catch (Exception $e) {
            error_log("Erro no construtor do UserManager: " . $e->getMessage());
            throw $e;
        }
    }

    // Método simplificado para teste
    public function testConnection() {
        try {
            $stmt = $this->db->query("SELECT 1");
            return $stmt->fetchColumn() === 1;
        } catch (Exception $e) {
            error_log("Teste de conexão falhou: " . $e->getMessage());
            return false;
        }
    }

    // Cadastrar novo usuário (versão simplificada)
    public function registerUser($userData) {
        error_log("Tentando registrar usuário: " . $userData['email']);
        
        // Primeiro, testar a conexão
        if (!$this->testConnection()) {
            throw new Exception("Sem conexão com o banco de dados.");
        }

        try {
            // Verificar se email já existe
            $query = "SELECT id FROM users WHERE email = :email";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':email', $userData['email']);
            
            if (!$stmt->execute()) {
                throw new Exception("Erro ao verificar email.");
            }

            if ($stmt->rowCount() > 0) {
                throw new Exception("Email já cadastrado.");
            }

            // Verificar se username já existe
            $query = "SELECT id FROM users WHERE username = :username";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':username', $userData['username']);
            
            if (!$stmt->execute()) {
                throw new Exception("Erro ao verificar username.");
            }

            if ($stmt->rowCount() > 0) {
                throw new Exception("Nome de usuário já existe.");
            }

            // Inserir usuário (SEM TRANSACTION por enquanto)
            $password_hash = password_hash($userData['password'], PASSWORD_DEFAULT);

            $query = "INSERT INTO users (username, email, password_hash, full_name) 
                     VALUES (:username, :email, :password_hash, :full_name)";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':username', $userData['username']);
            $stmt->bindParam(':email', $userData['email']);
            $stmt->bindParam(':password_hash', $password_hash);
            $stmt->bindParam(':full_name', $userData['full_name']);
            
            if ($stmt->execute()) {
                $user_id = $this->db->lastInsertId();
                error_log("Usuário registrado com ID: " . $user_id);
                
                return [
                    'success' => true,
                    'user_id' => $user_id,
                    'message' => 'Usuário criado com sucesso'
                ];
            } else {
                throw new Exception("Erro ao executar inserção.");
            }

        } catch (PDOException $e) {
            error_log("Erro PDO no registerUser: " . $e->getMessage());
            throw new Exception("Erro de banco de dados: " . $e->getMessage());
        } catch (Exception $e) {
            error_log("Erro geral no registerUser: " . $e->getMessage());
            throw $e;
        }
    }

    // Login simplificado
    public function loginUser($email, $password) {
        error_log("Tentando login para: " . $email);
        
        if (!$this->testConnection()) {
            throw new Exception("Sem conexão com o banco de dados.");
        }

        try {
            // Buscar usuário
            $query = "SELECT * FROM users WHERE email = :email AND is_active = TRUE";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':email', $email);
            
            if (!$stmt->execute()) {
                throw new Exception("Erro ao buscar usuário.");
            }

            if ($stmt->rowCount() == 0) {
                throw new Exception("Email ou senha incorretos.");
            }

            $user = $stmt->fetch();

            // Verificar senha
            if (!password_verify($password, $user['password_hash'])) {
                throw new Exception("Email ou senha incorretos.");
            }

            error_log("Login bem-sucedido para: " . $email);
            
            return [
                'user' => $user,
                'success' => true
            ];

        } catch (Exception $e) {
            error_log("Erro no loginUser: " . $e->getMessage());
            throw $e;
        }
    }
}

// Função auxiliar para debug
function debugDatabase() {
    try {
        $database = new Database();
        $conn = $database->getConnection();
        return $conn !== null;
    } catch (Exception $e) {
        error_log("Debug failed: " . $e->getMessage());
        return false;
    }
}

// Adicione esta classe ao arquivo database.php
class ChallengeManager {
    private $db;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }

    // Buscar desafios ativos
    public function getActiveChallenges($user_id = null) {
        try {
            $query = "SELECT sc.*, 
                             uc.status as user_status,
                             uc.progress as user_progress,
                             uc.start_date as user_start_date
                      FROM sustainable_challenges sc
                      LEFT JOIN user_challenges uc ON sc.id = uc.challenge_id AND uc.user_id = :user_id
                      WHERE sc.is_active = TRUE
                      ORDER BY sc.difficulty, sc.points_reward DESC";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->execute();
            
            return $stmt->fetchAll();
        } catch (Exception $e) {
            error_log("Erro ao buscar desafios: " . $e->getMessage());
            return [];
        }
    }

    // Aceitar um desafio
    public function acceptChallenge($user_id, $challenge_id) {
        try {
            $this->db->beginTransaction();

            // Verificar se já aceitou o desafio
            $query = "SELECT id FROM user_challenges WHERE user_id = :user_id AND challenge_id = :challenge_id";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->bindParam(':challenge_id', $challenge_id);
            $stmt->execute();

            if ($stmt->rowCount() > 0) {
                throw new Exception("Você já aceitou este desafio.");
            }

            // Aceitar desafio
            $query = "INSERT INTO user_challenges (user_id, challenge_id, status) VALUES (:user_id, :challenge_id, 'active')";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->bindParam(':challenge_id', $challenge_id);
            $stmt->execute();

            // Registrar ação
            $query = "INSERT INTO user_actions (user_id, action_type, action_details) 
                     VALUES (:user_id, 'challenge_accepted', :details)";
            $stmt = $this->db->prepare($query);
            $details = json_encode(['challenge_id' => $challenge_id]);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->bindParam(':details', $details);
            $stmt->execute();

            $this->db->commit();
            return true;

        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
/*
    // Registrar Ação NOVA
    public function completeActionForMultipleChallenges($user_id, $challenge_ids, $action_type, $details = []) {
        try {
            $this->db->beginTransaction();
            
            $results = [];
            foreach ($challenge_ids as $challenge_id) {
                // Verificar se o usuário está participando deste desafio
                $query = "SELECT id FROM user_challenges 
                         WHERE user_id = :user_id AND challenge_id = :challenge_id AND status = 'active'";
                $stmt = $this->db->prepare($query);
                $stmt->bindParam(':user_id', $user_id);
                $stmt->bindParam(':challenge_id', $challenge_id);
                $stmt->execute();
                
                if ($stmt->rowCount() > 0) {
                    // Registrar ação para este desafio
                    $result = $this->completeSingleAction($user_id, $challenge_id, $action_type, $details);
                    $results[] = $result;
                }
            }
            
            $this->db->commit();
            return $results;
            
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
*/
    // Registrar ação completada
    public function completeAction($user_id, $challenge_id, $action_type, $details = []) {
        try {
            $this->db->beginTransaction();
    
            // VERIFICAR SE O USUÁRIO ESTÁ PARTICIPANDO DESTE DESAFIO
            $query = "SELECT id FROM user_challenges 
                     WHERE user_id = :user_id AND challenge_id = :challenge_id AND status = 'active'";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->bindParam(':challenge_id', $challenge_id);
            $stmt->execute();
    
            if ($stmt->rowCount() === 0) {
                throw new Exception("Você não está participando deste desafio ou ele não está ativo.");
            }
    
            // Buscar informações do desafio
            $query = "SELECT sc.* FROM sustainable_challenges sc 
                     WHERE sc.id = :challenge_id";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':challenge_id', $challenge_id);
            $stmt->execute();
            $challenge = $stmt->fetch();
    
            if (!$challenge) {
                throw new Exception("Desafio não encontrado.");
            }
    
            // Registrar ação completada
            $query = "INSERT INTO completed_actions (user_id, challenge_id, action_type, points_earned, co2_saved_kg, details) 
                     VALUES (:user_id, :challenge_id, :action_type, :points, :co2_saved, :details)";
            $stmt = $this->db->prepare($query);
            
            // Calcular pontos base (pode ser personalizado por tipo de ação)
            $points = 5; // Pontos base por ação
            $co2_saved = 2.5; // kg de CO2 economizados por ação
            
            $stmt->bindParam(':user_id', $user_id);
            $stmt->bindParam(':challenge_id', $challenge_id);
            $stmt->bindParam(':action_type', $action_type);
            $stmt->bindParam(':points', $points);
            $stmt->bindParam(':co2_saved', $co2_saved);
            $stmt->bindParam(':details', json_encode($details));
            $stmt->execute();
    
            // Atualizar progresso do desafio (AGORA FUNCIONANDO CORRETAMENTE)
            $this->updateChallengeProgress($user_id, $challenge_id);
    
            $this->db->commit();
            return ['points' => $points, 'co2_saved' => $co2_saved];
    
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    // Atualizar progresso do desafio
    // MÉTODO CORRIGIDO - Agora funciona com múltiplos desafios
private function updateChallengeProgress($user_id, $challenge_id) {
    try {
        // Verificar se o usuário está participando deste desafio
        $query = "SELECT id FROM user_challenges 
                 WHERE user_id = :user_id AND challenge_id = :challenge_id AND status = 'active'";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->bindParam(':challenge_id', $challenge_id);
        $stmt->execute();
        
        // Se o usuário não está participando, não atualizar progresso
        if ($stmt->rowCount() === 0) {
            error_log("Usuário $user_id não está participando do desafio $challenge_id");
            return;
        }
        
        // Contar ações completadas para este desafio específico
        $query = "SELECT COUNT(*) as action_count FROM completed_actions 
                 WHERE user_id = :user_id AND challenge_id = :challenge_id";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->bindParam(':challenge_id', $challenge_id);
        $stmt->execute();
        $result = $stmt->fetch();
        $action_count = $result['action_count'];
        
        error_log("Desafio $challenge_id - Ações completadas: $action_count");

        // Calcular progresso (cada desafio requer 5 ações para completar)
        $progress = min(100, ($action_count / 5) * 100);
        
        error_log("Progresso calculado: $progress%");

        // Atualizar progresso
        $query = "UPDATE user_challenges SET progress = :progress 
                 WHERE user_id = :user_id AND challenge_id = :challenge_id";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':progress', $progress);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->bindParam(':challenge_id', $challenge_id);
        $stmt->execute();

        // Se completou 5 ações, marcar desafio como concluído
        if ($action_count >= 5) {
            error_log("Desafio $challenge_id COMPLETADO pelo usuário $user_id");
            
            $query = "UPDATE user_challenges SET status = 'completed', completion_date = NOW() 
                     WHERE user_id = :user_id AND challenge_id = :challenge_id";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->bindParam(':challenge_id', $challenge_id);
            $stmt->execute();

            // Dar recompensa completa
            $this->awardChallengeCompletion($user_id, $challenge_id);
        }
        
    } catch (Exception $e) {
        error_log("Erro em updateChallengeProgress: " . $e->getMessage());
        throw $e;
    }
}

    // Dar recompensa ao completar desafio
    private function awardChallengeCompletion($user_id, $challenge_id) {
        $query = "SELECT sc.points_reward, sc.co2_saved_kg FROM sustainable_challenges sc 
                 WHERE sc.id = :challenge_id";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(':challenge_id', $challenge_id);
        $stmt->execute();
        $challenge = $stmt->fetch();

        if ($challenge) {
            $query = "INSERT INTO user_actions (user_id, action_type, action_details, points_earned) 
                     VALUES (:user_id, 'challenge_completed', :details, :points)";
            $stmt = $this->db->prepare($query);
            $details = json_encode([
                'challenge_id' => $challenge_id,
                'points_reward' => $challenge['points_reward'],
                'co2_saved' => $challenge['co2_saved_kg']
            ]);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->bindParam(':details', $details);
            $stmt->bindParam(':points', $challenge['points_reward']);
            $stmt->execute();
        }
    }

    // Buscar estatísticas do usuário
    public function getUserStats($user_id) {
        try {
            $stats = [
                'total_points' => 0,
                'total_co2_saved' => 0,
                'completed_challenges' => 0,
                'active_challenges' => 0,
                'total_actions' => 0
            ];

            // Total de pontos
            $query = "SELECT SUM(points_earned) as total_points FROM user_actions WHERE user_id = :user_id";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->execute();
            $result = $stmt->fetch();
            $stats['total_points'] = $result['total_points'] ?? 0;

            // Total de CO2 economizado
            $query = "SELECT SUM(co2_saved_kg) as total_co2 FROM completed_actions WHERE user_id = :user_id";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->execute();
            $result = $stmt->fetch();
            $stats['total_co2_saved'] = $result['total_co2'] ?? 0;

            // Desafios completados
            $query = "SELECT COUNT(*) as completed FROM user_challenges WHERE user_id = :user_id AND status = 'completed'";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->execute();
            $result = $stmt->fetch();
            $stats['completed_challenges'] = $result['completed'] ?? 0;

            // Desafios ativos
            $query = "SELECT COUNT(*) as active FROM user_challenges WHERE user_id = :user_id AND status = 'active'";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->execute();
            $result = $stmt->fetch();
            $stats['active_challenges'] = $result['active'] ?? 0;

            // Total de ações
            $query = "SELECT COUNT(*) as total_actions FROM completed_actions WHERE user_id = :user_id";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->execute();
            $result = $stmt->fetch();
            $stats['total_actions'] = $result['total_actions'] ?? 0;

            return $stats;

        } catch (Exception $e) {
            error_log("Erro ao buscar estatísticas: " . $e->getMessage());
            return [];
        }
    }
}

?>

