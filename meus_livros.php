<?php
require_once 'config/database.php';
redirectIfNotLogged();

$database = new Database();
$db = $database->getConnection();

$user_id = $_SESSION['user_id'];
$user_type = $_SESSION['user_type'];

if (isProfessor()) {
    // Livros publicados pelo professor
    $query = "SELECT * FROM livros WHERE usuario_id = :user_id ORDER BY created_at DESC";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    $livros = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $titulo_pagina = "Meus Livros Publicados";
    $mensagem_vazio = "Você ainda não publicou nenhum livro.";
} else {
    // Livros salvos pelo aluno
    $query = "SELECT l.*, u.nome as autor_nome 
              FROM livros_salvos ls 
              JOIN livros l ON ls.livro_id = l.id 
              JOIN usuarios u ON l.usuario_id = u.id 
              WHERE ls.aluno_id = :user_id 
              ORDER BY ls.saved_at DESC";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    $livros = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $titulo_pagina = "Meus Livros Salvos";
    $mensagem_vazio = "Você ainda não salvou nenhum livro.";
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $titulo_pagina; ?> - Biblioteca Virtual</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .book-item {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 15px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        
        .book-item:hover {
            transform: translateY(-3px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.15);
        }
        
        .book-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 24px;
        }
    </style>
</head>
<body>
    <?php include 'dashboard.php'; ?>
    
    <div class="main-content">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h3><i class="fas fa-book me-2"></i><?php echo $titulo_pagina; ?></h3>
                
                <?php if (isProfessor()): ?>
                <a href="upload.php" class="btn btn-primary">
                    <i class="fas fa-plus me-2"></i>Novo Livro
                </a>
                <?php endif; ?>
            </div>
            
            <?php if (count($livros) > 0): ?>
                <div class="row">
                    <?php foreach ($livros as $livro): ?>
                    <div class="col-md-6 mb-3">
                        <div class="book-item">
                            <div class="row align-items-center">
                                <div class="col-auto">
                                    <div class="book-icon">
                                        <i class="fas fa-book"></i>
                                    </div>
                                </div>
                                <div class="col">
                                    <h6 class="mb-1"><?php echo htmlspecialchars($livro['titulo']); ?></h6>
                                    <p class="text-muted small mb-1">
                                        <i class="fas fa-user me-1"></i>
                                        <?php echo htmlspecialchars($livro['autor_nome'] ?? $livro['autor']); ?>
                                    </p>
                                    <div class="d-flex justify-content-between">
                                        <span class="badge bg-primary">
                                            <?php echo htmlspecialchars($livro['disciplina']); ?>
                                        </span>
                                        <small class="text-muted">
                                            <?php echo date('d/m/Y', strtotime($livro['created_at'])); ?>
                                        </small>
                                    </div>
                                </div>
                                <div class="col-auto">
                                    <div class="btn-group">
                                        <a href="visualizar_livro.php?id=<?php echo $livro['id']; ?>" 
                                           class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="download.php?id=<?php echo $livro['id']; ?>" 
                                           class="btn btn-sm btn-outline-success">
                                            <i class="fas fa-download"></i>
                                        </a>
                                        
                                        <?php if (isProfessor()): ?>
                                        <button class="btn btn-sm btn-outline-danger" 
                                                onclick="deleteBook(<?php echo $livro['id']; ?>)">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                        <?php else: ?>
                                        <button class="btn btn-sm btn-outline-warning" 
                                                onclick="toggleSave(<?php echo $livro['id']; ?>)">
                                            <i class="fas fa-times"></i>
                                        </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="text-center py-5">
                    <i class="fas fa-book fa-4x text-muted mb-3"></i>
                    <h4 class="text-muted"><?php echo $mensagem_vazio; ?></h4>
                    <?php if (isProfessor()): ?>
                        <a href="upload.php" class="btn btn-primary mt-3">
                            <i class="fas fa-plus me-2"></i>Publicar seu primeiro livro
                        </a>
                    <?php else: ?>
                        <a href="biblioteca.php" class="btn btn-primary mt-3">
                            <i class="fas fa-search me-2"></i>Explorar biblioteca
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        function deleteBook(livroId) {
            if (confirm('Tem certeza que deseja excluir este livro?\nEsta ação não pode ser desfeita.')) {
                $.ajax({
                    url: 'excluir_livro.php',
                    method: 'POST',
                    data: { livro_id: livroId },
                    success: function(response) {
                        const data = JSON.parse(response);
                        if (data.success) {
                            location.reload();
                        } else {
                            alert(data.message || 'Erro ao excluir livro');
                        }
                    }
                });
            }
        }
        
        function toggleSave(livroId) {
            $.ajax({
                url: 'salvar_livro.php',
                method: 'POST',
                data: { livro_id: livroId },
                success: function(response) {
                    const data = JSON.parse(response);
                    if (data.success) {
                        location.reload();
                    }
                }
            });
        }
    </script>
</body>
</html>