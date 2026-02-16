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
$query = "SELECT l.*, u.nome as autor_nome 
          FROM livros l 
          JOIN usuarios u ON l.usuario_id = u.id 
          WHERE l.id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $livro_id);
$stmt->execute();
$livro = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$livro) {
    header("Location: biblioteca.php");
    exit();
}

// Verificar se aluno já salvou o livro
$is_saved = false;
if (isAluno()) {
    $query = "SELECT id FROM livros_salvos WHERE aluno_id = :aluno_id AND livro_id = :livro_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':aluno_id', $user_id);
    $stmt->bindParam(':livro_id', $livro_id);
    $stmt->execute();
    $is_saved = $stmt->rowCount() > 0;
}

// Incrementar visualizações (opcional)
$query = "UPDATE livros SET download_count = download_count + 1 WHERE id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $livro_id);
$stmt->execute();
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($livro['titulo']); ?> - Biblioteca Virtual</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .book-cover-large {
            height: 400px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 72px;
            border-radius: 15px;
            overflow: hidden;
        }
        
        .book-cover-large img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .book-meta {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
        }
        
        .pdf-viewer {
            width: 100%;
            height: 600px;
            border: 1px solid #dee2e6;
            border-radius: 10px;
            overflow: hidden;
        }
    </style>
</head>
<body>
    <?php include 'dashboard.php'; ?>
    
    <div class="main-content">
        <div class="container-fluid">
            <nav aria-label="breadcrumb" class="mb-4">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="biblioteca.php">Biblioteca</a></li>
                    <li class="breadcrumb-item active"><?php echo htmlspecialchars($livro['titulo']); ?></li>
                </ol>
            </nav>
            
            <div class="row mb-4">
                <div class="col-lg-4">
                    <div class="book-cover-large mb-4">
                        <?php if ($livro['capa_nome']): ?>
                            <img src="uploads/capas/<?php echo htmlspecialchars($livro['capa_nome']); ?>" 
                                 alt="<?php echo htmlspecialchars($livro['titulo']); ?>">
                        <?php else: ?>
                            <i class="fas fa-book"></i>
                        <?php endif; ?>
                    </div>
                    
                    <div class="book-meta">
                        <h5 class="mb-3">Informações</h5>
                        <div class="mb-3">
                            <strong><i class="fas fa-book me-2"></i>Título:</strong><br>
                            <?php echo htmlspecialchars($livro['titulo']); ?>
                        </div>
                        
                        <div class="mb-3">
                            <strong><i class="fas fa-user me-2"></i>Autor:</strong><br>
                            <?php echo htmlspecialchars($livro['autor_nome']); ?>
                        </div>
                        
                        <div class="mb-3">
                            <strong><i class="fas fa-graduation-cap me-2"></i>Disciplina:</strong><br>
                            <span class="badge bg-primary">
                                <?php echo htmlspecialchars($livro['disciplina']); ?>
                            </span>
                        </div>
                        
                        <div class="mb-3">
                            <strong><i class="fas fa-file me-2"></i>Formato:</strong><br>
                            <?php echo strtoupper($livro['arquivo_tipo']); ?>
                        </div>
                        
                        <div class="mb-3">
                            <strong><i class="fas fa-weight me-2"></i>Tamanho:</strong><br>
                            <?php echo formatBytes($livro['arquivo_tamanho']); ?>
                        </div>
                        
                        <div class="mb-3">
                            <strong><i class="fas fa-calendar me-2"></i>Publicado em:</strong><br>
                            <?php echo date('d/m/Y', strtotime($livro['created_at'])); ?>
                        </div>
                        
                        <div class="mb-3">
                            <strong><i class="fas fa-download me-2"></i>Downloads:</strong><br>
                            <?php echo $livro['download_count']; ?>
                        </div>
                        
                        <div class="d-grid gap-2">
                            <a href="download.php?id=<?php echo $livro['id']; ?>" 
                               class="btn btn-primary">
                                <i class="fas fa-download me-2"></i>Baixar Livro
                            </a>
                            
                            <?php if (isAluno()): ?>
                            <button class="btn <?php echo $is_saved ? 'btn-warning' : 'btn-outline-warning'; ?>" 
                                    onclick="toggleSave(<?php echo $livro['id']; ?>, this)">
                                <i class="fas <?php echo $is_saved ? 'fa-bookmark' : 'fa-save'; ?> me-2"></i>
                                <?php echo $is_saved ? 'Remover dos Salvos' : 'Salvar Livro'; ?>
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-header bg-white">
                            <h4 class="mb-0"><?php echo htmlspecialchars($livro['titulo']); ?></h4>
                        </div>
                        <div class="card-body">
                            <h5 class="mb-3">Descrição</h5>
                            <p class="mb-4"><?php echo nl2br(htmlspecialchars($livro['descricao'])); ?></p>
                            
                            <h5 class="mb-3">Pré-visualização</h5>
                            <div class="pdf-viewer">
                                <?php if ($livro['arquivo_tipo'] === 'pdf'): ?>
                                    <iframe src="uploads/livros/<?php echo htmlspecialchars($livro['arquivo_nome']); ?>" 
                                            width="100%" 
                                            height="100%"
                                            style="border: none;">
                                        Seu navegador não suporta PDFs. 
                                        <a href="download.php?id=<?php echo $livro['id']; ?>">Baixe o arquivo</a>.
                                    </iframe>
                                <?php else: ?>
                                    <div class="d-flex align-items-center justify-content-center h-100">
                                        <div class="text-center">
                                            <i class="fas fa-file fa-4x text-muted mb-3"></i>
                                            <h5>Pré-visualização não disponível</h5>
                                            <p class="text-muted">Este formato não suporta pré-visualização no navegador.</p>
                                            <a href="download.php?id=<?php echo $livro['id']; ?>" 
                                               class="btn btn-primary">
                                                <i class="fas fa-download me-2"></i>Baixar para visualizar
                                            </a>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        function toggleSave(livroId, button) {
            $.ajax({
                url: 'salvar_livro.php',
                method: 'POST',
                data: { livro_id: livroId },
                success: function(response) {
                    const data = JSON.parse(response);
                    if (data.success) {
                        if (data.action === 'saved') {
                            $(button).removeClass('btn-outline-warning').addClass('btn-warning');
                            $(button).find('i').removeClass('fa-save').addClass('fa-bookmark');
                            $(button).html('<i class="fas fa-bookmark me-2"></i>Remover dos Salvos');
                        } else {
                            $(button).removeClass('btn-warning').addClass('btn-outline-warning');
                            $(button).find('i').removeClass('fa-bookmark').addClass('fa-save');
                            $(button).html('<i class="fas fa-save me-2"></i>Salvar Livro');
                        }
                    }
                }
            });
        }
    </script>
</body>
</html>