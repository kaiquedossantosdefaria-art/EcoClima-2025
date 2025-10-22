<?php
session_start();
require_once 'config/database.php';

if (isset($_SESSION['session_token'])) {
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        // Invalidar sessão no banco de dados
        $query = "UPDATE user_sessions SET expires_at = NOW() WHERE session_token = :token";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':token', $_SESSION['session_token']);
        $stmt->execute();
        
        // Registrar logout na auditoria
        if (isset($_SESSION['user_id'])) {
            $query = "INSERT INTO audit_log (user_id, action, table_name, record_id) 
                     VALUES (:user_id, 'USER_LOGOUT', 'users', :user_id)";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':user_id', $_SESSION['user_id']);
            $stmt->execute();
        }
        
    } catch (Exception $e) {
        error_log("Logout error: " . $e->getMessage());
    }
}

// Limpar todos os dados da sessão
$_SESSION = array();

// Destruir a sessão
session_destroy();

// Limpar cookie de "Lembrar-me"
setcookie('EcoClima_remember', '', time() - 3600, "/");

// Redirecionar para a página de login
header("Location: login.php");
exit();
?>