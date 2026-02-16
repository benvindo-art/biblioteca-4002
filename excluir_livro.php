<?php
require_once 'config/database.php';
redirectIfNotLogged();

if (!isProfessor()) {
    echo json_encode(['success' => false, 'message' => 'Acesso negado']);
    exit();
}

$database = new Database();
$db = $database->getConnection();

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $livro_id = $_POST['livro_id'];
    
    // Verificar se o livro pertence ao professor
    $query = "SELECT * FROM livros WHERE id = :id AND usuario_id = :user_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $livro_id);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    $livro = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$livro) {
        echo json_encode(['success' => false, 'message' => 'Livro não encontrado ou acesso negado']);
        exit();
    }
    
    // Excluir arquivo físico
    $arquivo_path = 'uploads/livros/' . $livro['arquivo_nome'];
    if (file_exists($arquivo_path)) {
        unlink($arquivo_path);
    }
    
    // Excluir capa se existir
    if ($livro['capa_nome']) {
        $capa_path = 'uploads/capas/' . $livro['capa_nome'];
        if (file_exists($capa_path)) {
            unlink($capa_path);
        }
    }
    
    // Atualizar storage usado
    $query = "UPDATE usuarios 
              SET storage_used = storage_used - :tamanho 
              WHERE id = :user_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':tamanho', $livro['arquivo_tamanho']);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    
    $_SESSION['storage_used'] -= $livro['arquivo_tamanho'];
    
    // Excluir do banco de dados
    $query = "DELETE FROM livros WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $livro_id);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Livro excluído com sucesso']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Erro ao excluir livro']);
    }
}
?>