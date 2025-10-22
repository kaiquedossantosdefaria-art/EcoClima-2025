<?php
// Configurações de conexão
$host = "localhost";
$user = "root";      // altere se necessário
$pass = "";          // altere se necessário
$dbname = "EcoClima"; // nome do banco de dados a ser criado

$sql = file_get_contents("../bd.sql");
if ($sql === false) {
    die("Erro ao ler o arquivo bd.sql");
}

$pdo = new PDO("mysql:host=$host", $user, $pass);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
// Executar comandos SQL (dividindo por ;)
$commands = array_filter(array_map('trim', explode(';', $sql)));


foreach ($commands as $command) {
    if (!empty($command)) {
        $pdo->exec($command);
    }
}

header("Location:../index.php");
?>