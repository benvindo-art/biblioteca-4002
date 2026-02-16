<?php
require_once 'config/database.php';
redirectIfNotLogged();

$database = new Database();
$db = $database->getConnection();

if (!isset($_GET['id'])) {
    header("Location: biblioteca.php");
    exit();
}

$livro_id = $_GET['id'];
$user_id = $_SESSION['user_id'];

// Buscar informações do livro
$query = "SELECT * FROM livros WHERE id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $livro_id);
$stmt->execute();
$livro = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$livro) {
    header("Location: biblioteca.php");
    exit();
}

// Atualizar contador de downloads
$query = "UPDATE livros SET download_count = download_count + 1 WHERE id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $livro_id);
$stmt->execute();

// Verificar se aluno quer salvar o livro
if (isAluno()) {
    $query = "SELECT storage_used, max_storage FROM usuarios WHERE id = :user_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    $storage = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Verificar se há espaço para salvar
    if (($storage['storage_used'] + $livro['arquivo_tamanho']) <= $storage['max_storage']) {
        // Oferecer opção de salvar
        if (!isset($_GET['action'])) {
            header("Location: salvar_livro.php?id=" . $livro_id . "&download=true");
            exit();
        }
    }
}

// Forçar download do arquivo
$filepath = 'uploads/livros/' . $livro['arquivo_nome'];

if (file_exists($filepath)) {
    header('Content-Description: File Transfer');
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . basename($livro['titulo'] . '.' . $livro['arquivo_tipo']) . '"');
    header('Expires: 0');
    header('Cache-Control: must-revalidate');
    header('Pragma: public');
    header('Content-Length: ' . filesize($filepath));
    readfile($filepath);
    exit();
} else {
    header("Location: biblioteca.php?error=file_not_found");
    exit();
}
?>