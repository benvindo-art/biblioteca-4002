<?php
require_once 'config/database.php';
redirectIfNotLogged();

$database = new Database();
$db = $database->getConnection();

$user_id = $_SESSION['user_id'];
$user_type = $_SESSION['user_type'];

// Buscar estatísticas
$stats = [];

// Livros disponíveis
$query = "SELECT COUNT(*) as total FROM livros WHERE visibilidade = 'publico'";
$stmt = $db->query($query);
$stats['total_livros'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Meus livros (se professor) ou livros salvos (se aluno)
if (isProfessor()) {
    $query = "SELECT COUNT(*) as total FROM livros WHERE usuario_id = :user_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    $stats['meus_livros'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
} else {
    $query = "SELECT COUNT(*) as total FROM livros_salvos WHERE aluno_id = :user_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    $stats['livros_salvos'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
}

// Armazenamento usado
$query = "SELECT storage_used, max_storage FROM usuarios WHERE id = :user_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$storage = $stmt->fetch(PDO::FETCH_ASSOC);
$storage_used = $storage['storage_used'];
$max_storage = $storage['max_storage'];
$storage_percent = ($storage_used / $max_storage) * 100;
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Biblioteca Virtual</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary: #667eea;
            --secondary: #764ba2;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
        }
        
        body {
            background-color: #f8f9fa;
        }
        
        .sidebar {
            background: linear-gradient(180deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            min-height: 100vh;
            position: fixed;
            width: 250px;
            transition: all 0.3s;
        }
        
        .main-content {
            margin-left: 250px;
            padding: 20px;
            transition: all 0.3s;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                margin-left: -250px;
            }
            .main-content {
                margin-left: 0;
            }
            .sidebar.active {
                margin-left: 0;
            }
            .main-content.active {
                margin-left: 250px;
            }
        }
        
        .sidebar .nav-link {
            color: rgba(255,255,255,0.8);
            padding: 12px 20px;
            margin: 5px 10px;
            border-radius: 10px;
            transition: all 0.3s;
        }
        
        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            color: white;
            background: rgba(255,255,255,0.1);
        }
        
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            transition: transform 0.3s;
            border: none;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            margin-bottom: 15px;
        }
        
        .progress {
            height: 10px;
            border-radius: 5px;
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <nav class="sidebar">
        <div class="sidebar-header p-4">
            <h4 class="text-center">
                <i class="fas fa-book-open me-2"></i>
                Biblioteca
            </h4>
        </div>
        
        <ul class="nav flex-column">
            <li class="nav-item">
                <a href="dashboard.php" class="nav-link active">
                    <i class="fas fa-home me-2"></i> Dashboard
                </a>
            </li>
            
            <?php if (isProfessor()): ?>
            <li class="nav-item">
                <a href="upload.php" class="nav-link">
                    <i class="fas fa-upload me-2"></i> Upload Livro
                </a>
            </li>
            <li class="nav-item">
                <a href="meus_livros.php" class="nav-link">
                    <i class="fas fa-book me-2"></i> Meus Livros
                </a>
            </li>
            <?php endif; ?>
            
            <li class="nav-item">
                <a href="biblioteca.php" class="nav-link">
                    <i class="fas fa-search me-2"></i> Biblioteca
                </a>
            </li>
            
            <?php if (isAluno()): ?>
            <li class="nav-item">
                <a href="meus_livros.php" class="nav-link">
                    <i class="fas fa-save me-2"></i> Livros Salvos
                </a>
            </li>
            <?php endif; ?>
            
            <li class="nav-item">
                <a href="perfil.php" class="nav-link">
                    <i class="fas fa-user me-2"></i> Meu Perfil
                </a>
            </li>
            
            <li class="nav-item mt-4">
                <a href="logout.php" class="nav-link text-danger">
                    <i class="fas fa-sign-out-alt me-2"></i> Sair
                </a>
            </li>
        </ul>
        
        <div class="sidebar-footer p-3 position-absolute bottom-0 w-100">
            <div class="text-center small">
                <p class="mb-1">Armazenamento</p>
                <div class="progress mb-2">
                    <div class="progress-bar <?php echo $storage_percent > 80 ? 'bg-danger' : ($storage_percent > 60 ? 'bg-warning' : 'bg-success'); ?>" 
                         role="progressbar" 
                         style="width: <?php echo $storage_percent; ?>%">
                    </div>
                </div>
                <p class="mb-0">
                    <?php echo formatBytes($storage_used); ?> / <?php echo formatBytes($max_storage); ?>
                </p>
            </div>
        </div>
    </nav>
    
    <!-- Main Content -->
    <div class="main-content">
        <!-- Top Bar -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <button class="btn btn-primary d-md-none" id="sidebarToggle">
                <i class="fas fa-bars"></i>
            </button>
            <h3 class="mb-0">Dashboard</h3>
            <div class="d-flex align-items-center">
                <span class="me-3">Olá, <?php echo $_SESSION['user_name']; ?>!</span>
                <div class="dropdown">
                    <button class="btn btn-outline-primary dropdown-toggle" type="button" 
                            data-bs-toggle="dropdown">
                        <i class="fas fa-user-circle"></i>
                    </button>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="perfil.php">
                            <i class="fas fa-user me-2"></i>Perfil
                        </a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="logout.php">
                            <i class="fas fa-sign-out-alt me-2"></i>Sair
                        </a></li>
                    </ul>
                </div>
            </div>
        </div>
        
        <!-- Stats Cards -->
        <div class="row g-4 mb-4">
            <div class="col-md-4">
                <div class="stat-card">
                    <div class="stat-icon bg-primary bg-opacity-10 text-primary">
                        <i class="fas fa-book"></i>
                    </div>
                    <h5 class="card-title">Livros Disponíveis</h5>
                    <h2 class="fw-bold"><?php echo $stats['total_livros']; ?></h2>
                    <p class="text-muted mb-0">Total na biblioteca</p>
                </div>
            </div>
            
            <?php if (isProfessor()): ?>
            <div class="col-md-4">
                <div class="stat-card">
                    <div class="stat-icon bg-success bg-opacity-10 text-success">
                        <i class="fas fa-upload"></i>
                    </div>
                    <h5 class="card-title">Meus Livros</h5>
                    <h2 class="fw-bold"><?php echo $stats['meus_livros']; ?></h2>
                    <p class="text-muted mb-0">Publicados por você</p>
                </div>
            </div>
            <?php else: ?>
            <div class="col-md-4">
                <div class="stat-card">
                    <div class="stat-icon bg-warning bg-opacity-10 text-warning">
                        <i class="fas fa-save"></i>
                    </div>
                    <h5 class="card-title">Livros Salvos</h5>
                    <h2 class="fw-bold"><?php echo $stats['livros_salvos']; ?></h2>
                    <p class="text-muted mb-0">Na sua coleção</p>
                </div>
            </div>
            <?php endif; ?>
            
            <div class="col-md-4">
                <div class="stat-card">
                    <div class="stat-icon bg-info bg-opacity-10 text-info">
                        <i class="fas fa-hdd"></i>
                    </div>
                    <h5 class="card-title">Armazenamento</h5>
                    <h2 class="fw-bold"><?php echo formatBytes($storage_used); ?></h2>
                    <div class="progress mt-2">
                        <div class="progress-bar <?php echo $storage_percent > 80 ? 'bg-danger' : ($storage_percent > 60 ? 'bg-warning' : 'bg-success'); ?>" 
                             role="progressbar" 
                             style="width: <?php echo $storage_percent; ?>%">
                        </div>
                    </div>
                    <p class="text-muted mb-0 mt-2">
                        <?php echo number_format($storage_percent, 1); ?>% usado
                    </p>
                </div>
            </div>
        </div>
        
        <!-- Recent Books -->
        <div class="row">
            <div class="col-12">
                <div class="card stat-card">
                    <div class="card-header bg-white border-0">
                        <h5 class="mb-0">
                            <i class="fas fa-clock me-2"></i>Livros Recentes
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php
                        $query = "SELECT l.*, u.nome as autor_nome 
                                  FROM livros l 
                                  JOIN usuarios u ON l.usuario_id = u.id 
                                  WHERE l.visibilidade = 'publico' 
                                  ORDER BY l.created_at DESC 
                                  LIMIT 5";
                        $stmt = $db->query($query);
                        $livros = $stmt->fetchAll(PDO::FETCH_ASSOC);
                        
                        if (count($livros) > 0):
                        ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Título</th>
                                        <th>Autor</th>
                                        <th>Disciplina</th>
                                        <th>Data</th>
                                        <th>Ações</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($livros as $livro): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($livro['titulo']); ?></td>
                                        <td><?php echo htmlspecialchars($livro['autor_nome']); ?></td>
                                        <td>
                                            <span class="badge bg-primary">
                                                <?php echo htmlspecialchars($livro['disciplina']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('d/m/Y', strtotime($livro['created_at'])); ?></td>
                                        <td>
                                            <a href="visualizar_livro.php?id=<?php echo $livro['id']; ?>" 
                                               class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-book fa-3x text-muted mb-3"></i>
                            <p class="text-muted">Nenhum livro disponível ainda.</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        $(document).ready(function() {
            // Toggle sidebar on mobile
            $('#sidebarToggle').click(function() {
                $('.sidebar').toggleClass('active');
                $('.main-content').toggleClass('active');
            });
        });
    </script>
</body>
</html>