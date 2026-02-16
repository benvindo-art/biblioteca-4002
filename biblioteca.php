<?php
require_once 'config/database.php';
redirectIfNotLogged();

$database = new Database();
$db = $database->getConnection();

$user_id = $_SESSION['user_id'];
$user_type = $_SESSION['user_type'];

// Filtros
$disciplina = $_GET['disciplina'] ?? '';
$autor = $_GET['autor'] ?? '';
$search = $_GET['search'] ?? '';

// Construir query
$query = "SELECT l.*, u.nome as autor_nome, 
          CASE WHEN ls.id IS NOT NULL THEN 1 ELSE 0 END as is_saved
          FROM livros l 
          JOIN usuarios u ON l.usuario_id = u.id 
          LEFT JOIN livros_salvos ls ON l.id = ls.livro_id AND ls.aluno_id = :user_id 
          WHERE l.visibilidade = 'publico'";

$params = [':user_id' => $user_id];

if (!empty($disciplina)) {
    $query .= " AND l.disciplina = :disciplina";
    $params[':disciplina'] = $disciplina;
}

if (!empty($autor)) {
    $query .= " AND l.autor LIKE :autor";
    $params[':autor'] = "%$autor%";
}

if (!empty($search)) {
    $query .= " AND (l.titulo LIKE :search OR l.descricao LIKE :search)";
    $params[':search'] = "%$search%";
}

$query .= " ORDER BY l.created_at DESC";

$stmt = $db->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$livros = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Buscar disciplinas para filtro
$query = "SELECT DISTINCT disciplina FROM livros ORDER BY disciplina";
$disciplinas = $db->query($query)->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Biblioteca - Biblioteca Virtual</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .book-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            transition: transform 0.3s, box-shadow 0.3s;
            height: 100%;
        }
        
        .book-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.15);
        }
        
        .book-cover {
            height: 200px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 48px;
        }
        
        .book-cover img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .book-info {
            padding: 20px;
        }
        
        .disciplina-badge {
            position: absolute;
            top: 10px;
            right: 10px;
        }
        
        .filter-sidebar {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
    <?php include 'dashboard.php'; ?>
    
    <div class="main-content">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h3><i class="fas fa-search me-2"></i>Biblioteca</h3>
                <div class="d-flex">
                    <form method="GET" action="" class="d-flex">
                        <input type="text" name="search" class="form-control me-2" 
                               placeholder="Buscar livros..." value="<?php echo htmlspecialchars($search); ?>">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i>
                        </button>
                    </form>
                </div>
            </div>
            
            <div class="row">
                <!-- Sidebar de Filtros -->
                <div class="col-lg-3 mb-4">
                    <div class="filter-sidebar">
                        <h5 class="mb-3"><i class="fas fa-filter me-2"></i>Filtros</h5>
                        
                        <form method="GET" action="" id="filterForm">
                            <div class="mb-3">
                                <label class="form-label">Disciplina</label>
                                <select name="disciplina" class="form-select" onchange="this.form.submit()">
                                    <option value="">Todas</option>
                                    <?php foreach ($disciplinas as $disc): ?>
                                        <option value="<?php echo htmlspecialchars($disc); ?>" 
                                            <?php echo $disciplina == $disc ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($disc); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Autor</label>
                                <input type="text" name="autor" class="form-control" 
                                       value="<?php echo htmlspecialchars($autor); ?>"
                                       placeholder="Filtrar por autor">
                            </div>
                            
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-filter me-2"></i>Aplicar Filtros
                                </button>
                                <a href="biblioteca.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-times me-2"></i>Limpar Filtros
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Lista de Livros -->
                <div class="col-lg-9">
                    <?php if (count($livros) > 0): ?>
                        <div class="row g-4">
                            <?php foreach ($livros as $livro): ?>
                            <div class="col-md-6 col-lg-4">
                                <div class="book-card">
                                    <div class="book-cover">
                                        <?php if ($livro['capa_nome']): ?>
                                            <img src="uploads/capas/<?php echo htmlspecialchars($livro['capa_nome']); ?>" 
                                                 alt="<?php echo htmlspecialchars($livro['titulo']); ?>">
                                        <?php else: ?>
                                            <i class="fas fa-book"></i>
                                        <?php endif; ?>
                                        <span class="disciplina-badge badge bg-primary">
                                            <?php echo htmlspecialchars($livro['disciplina']); ?>
                                        </span>
                                    </div>
                                    
                                    <div class="book-info">
                                        <h6 class="text-truncate"><?php echo htmlspecialchars($livro['titulo']); ?></h6>
                                        <p class="text-muted small mb-2">
                                            <i class="fas fa-user me-1"></i>
                                            <?php echo htmlspecialchars($livro['autor_nome']); ?>
                                        </p>
                                        
                                        <p class="small text-truncate-2 mb-3">
                                            <?php echo htmlspecialchars(substr($livro['descricao'], 0, 100)); ?>
                                            <?php echo strlen($livro['descricao']) > 100 ? '...' : ''; ?>
                                        </p>
                                        
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="badge bg-secondary">
                                                <?php echo strtoupper($livro['arquivo_tipo']); ?>
                                            </span>
                                            
                                            <div class="btn-group">
                                                <a href="visualizar_livro.php?id=<?php echo $livro['id']; ?>" 
                                                   class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                
                                                <?php if (isAluno()): ?>
                                                <button class="btn btn-sm <?php echo $livro['is_saved'] ? 'btn-warning' : 'btn-outline-warning'; ?>"
                                                        onclick="toggleSave(<?php echo $livro['id']; ?>, this)">
                                                    <i class="fas <?php echo $livro['is_saved'] ? 'fa-bookmark' : 'fa-save'; ?>"></i>
                                                </button>
                                                <?php endif; ?>
                                                
                                                <a href="download.php?id=<?php echo $livro['id']; ?>" 
                                                   class="btn btn-sm btn-outline-success">
                                                    <i class="fas fa-download"></i>
                                                </a>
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
                            <h4 class="text-muted">Nenhum livro encontrado</h4>
                            <p class="text-muted">Tente ajustar seus filtros de busca</p>
                        </div>
                    <?php endif; ?>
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
                        } else {
                            $(button).removeClass('btn-warning').addClass('btn-outline-warning');
                            $(button).find('i').removeClass('fa-bookmark').addClass('fa-save');
                        }
                    }
                }
            });
        }
    </script>
</body>
</html>