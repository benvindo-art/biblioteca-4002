<?php
session_start();

class Database {
    private $host = "0.0.0.0";
    private $db_name = "biblioteca_virtual";
    private $username = "root"; // Altere conforme necessário
    private $password = "root"; // Altere conforme necessário
    public $conn;

    public function getConnection() {
        $this->conn = null;
        try {
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name,
                $this->username,
                $this->password
            );
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->exec("set names utf8");
        } catch(PDOException $exception) {
            echo "Erro de conexão: " . $exception->getMessage();
        }
        return $this->conn;
    }
}

// Funções úteis
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function redirectIfNotLogged() {
    if (!isLoggedIn()) {
        header("Location: login.php");
        exit();
    }
}

function getUserType() {
    return $_SESSION['user_type'] ?? null;
}

function isProfessor() {
    return getUserType() === 'professor';
}

function isAluno() {
    return getUserType() === 'aluno';
}

// Converter bytes para formato legível
function formatBytes($bytes, $precision = 2) {
    $units = array('B', 'KB', 'MB', 'GB', 'TB');
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= pow(1024, $pow);
    return round($bytes, $precision) . ' ' . $units[$pow];
}

?>