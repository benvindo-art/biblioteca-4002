<?php
require_once 'config/database.php';
redirectIfNotLogged();

if (!isAluno()) {
    echo json_encode(['success' => false, 'message' => 'Apenas alunos podem salvar livros']);
    exit();
}

$database = new Database();
$db = $database->getConnection();

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $livro_id = $_POST['livro_id'];
    
    // Verificar se já está salvo
    $query = "SELECT id FROM livros_salvos WHERE aluno_id = :aluno_id AND livro_id = :livro_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':aluno_id', $user_id);
    $stmt->bindParam(':livro_id', $livro_id);
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        // Remover dos salvos
        $query = "DELETE FROM livros_salvos WHERE aluno_id = :aluno_id AND livro_id = :livro_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':aluno_id', $user_id);
        $stmt->bindParam(':livro_id', $livro_id);
        
        if ($stmt->execute()) {
            // Buscar tamanho do livro
            $query = "SELECT arquivo_tamanho FROM livros WHERE id = :livro_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':livro_id', $livro_id);
            $stmt->execute();
            $livro = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Atualizar storage
            $query = "UPDATE usuarios SET storage_used = storage_used - :tamanho WHERE id = :user_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':tamanho', $livro['arquivo_tamanho']);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->execute();
            
            $_SESSION['storage_used'] -= $livro['arquivo_tamanho'];
            
            echo json_encode(['success' => true, 'action' => 'removed']);
        }
    } else {
        // Verificar espaço disponível
        $query = "SELECT storage_used, max_storage FROM usuarios WHERE id = :user_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        $storage = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Buscar tamanho do livro
        $query = "SELECT arquivo_tamanho FROM livros WHERE id = :livro_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':livro_id', $livro_id);
        $stmt->execute();
        $livro = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (($storage['storage_used'] + $livro['arquivo_tamanho']) > $storage['max_storage']) {
            echo json_encode(['success' => false, 'message' => 'Espaço insuficiente!']);
            exit();
        }
        
        // Salvar livro
        $query = "INSERT INTO livros_salvos (aluno_id, livro_id) VALUES (:aluno_id, :livro_id)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':aluno_id', $user_id);
        $stmt->bindParam(':livro_id', $livro_id);
        
        if ($stmt->execute()) {
            // Atualizar storage
            $query = "UPDATE usuarios SET storage_used = storage_used + :tamanho WHERE id = :user_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':tamanho', $livro['arquivo_tamanho']);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->execute();
            
            $_SESSION['storage_used'] += $livro['arquivo_tamanho'];
            
            echo json_encode(['success' => true, 'action' => 'saved']);
        }
    }
} elseif (isset($_GET['id'])) {
    $livro_id = $_GET['id'];
    $download = isset($_GET['download']);
    
    // Mostrar diálogo para salvar
    if ($download) {
        $query = "SELECT * FROM livros WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $livro_id);
        $stmt->execute();
        $livro = $stmt->fetch(PDO::FETCH_ASSOC);
        ?>
        <!DOCTYPE html>
        <html lang="pt">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Download - Biblioteca Virtual</title>
            <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
        </head>
        <body class="bg-light">
            <div class="container py-5">
                <div class="row justify-content-center">
                    <div class="col-md-6">
                        <div class="card shadow">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0">
                                    <i class="fas fa-download me-2"></i>Download do Livro
                                </h5>
                            </div>
                            <div class="card-body">
                                <h5><?php echo htmlspecialchars($livro['titulo']); ?></h5>
                                <p class="text-muted">Tamanho: <?php echo formatBytes($livro['arquivo_tamanho']); ?></p>
                                
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i>
                                    Deseja salvar este livro na sua biblioteca pessoal?
                                    <br>
                                    <small>Isso ocupará <?php echo formatBytes($livro['arquivo_tamanho']); ?> do seu espaço.</small>
                                </div>
                                
                                <div class="d-grid gap-2">
                                    <a href="download.php?id=<?php echo $livro_id; ?>&action=download_only" 
                                       class="btn btn-outline-primary">
                                        <i class="fas fa-download me-2"></i>Apenas Baixar
                                    </a>
                                    
                                    <a href="javascript:void(0);" onclick="saveAndDownload(<?php echo $livro_id; ?>)" 
                                       class="btn btn-primary">
                                        <i class="fas fa-save me-2"></i>Salvar e Baixar
                                    </a>
                                    
                                    <a href="visualizar_livro.php?id=<?php echo $livro_id; ?>" 
                                       class="btn btn-outline-secondary">
                                        <i class="fas fa-times me-2"></i>Cancelar
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
            <script>
                function saveAndDownload(livroId) {
                    $.ajax({
                        url: 'salvar_livro.php',
                        method: 'POST',
                        data: { livro_id: livroId },
                        success: function(response) {
                            const data = JSON.parse(response);
                            if (data.success) {
                                window.location.href = 'download.php?id=' + livroId + '&action=download_only';
                            } else {
                                alert(data.message || 'Erro ao salvar livro');
                            }
                        }
                    });
                }
            </script>
        </body>
        </html>
        <?php
    }
}
?>