<?php
session_start();

// Se já estiver logado, redireciona para dashboard
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

// Conexão com banco para mostrar estatísticas públicas
$host = "0.0.0.0";
$db_name = "biblioteca_virtual";
$username = "root";
$password = "root";

try {
    $conn = new PDO(
        "mysql:host=$host;dbname=$db_name",
        $username,
        $password
    );
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Buscar estatísticas públicas
    $query = "SELECT 
                COUNT(*) as total_livros,
                COUNT(DISTINCT disciplina) as total_disciplinas,
                COUNT(DISTINCT usuario_id) as total_professores
              FROM livros 
              WHERE visibilidade = 'publico'";
    
    $stmt = $conn->query($query);
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Buscar livros mais baixados
    $query = "SELECT titulo, disciplina, download_count 
              FROM livros 
              WHERE visibilidade = 'publico' 
              ORDER BY download_count DESC 
              LIMIT 5";
    $livros_populares = $conn->query($query)->fetchAll(PDO::FETCH_ASSOC);
    
    // Buscar disciplinas disponíveis
    $query = "SELECT DISTINCT disciplina, COUNT(*) as total 
              FROM livros 
              WHERE visibilidade = 'publico' 
              GROUP BY disciplina 
              ORDER BY total DESC 
              LIMIT 6";
    $disciplinas = $conn->query($query)->fetchAll(PDO::FETCH_ASSOC);
    
} catch(PDOException $e) {
    // Se não conseguir conectar, usa valores padrão
    $stats = ['total_livros' => 0, 'total_disciplinas' => 0, 'total_professores' => 0];
    $livros_populares = [];
    $disciplinas = [];
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Biblioteca Virtual - Acesso ao Conhecimento</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #4361ee;
            --secondary: #3a0ca3;
            --accent: #7209b7;
            --light: #f8f9fa;
            --dark: #212529;
            --success: #4cc9f0;
        }
        
        * {
            font-family: 'Poppins', sans-serif;
        }
        
        body {
            background-color: #f8f9fa;
            overflow-x: hidden;
        }
        
        /* Navbar */
        .navbar {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            box-shadow: 0 4px 20px rgba(67, 97, 238, 0.2);
            padding: 15px 0;
        }
        
        .navbar-brand {
            font-weight: 700;
            font-size: 1.8rem;
            color: white !important;
        }
        
        .navbar-brand i {
            color: #4cc9f0;
        }
        
        .nav-link {
            color: rgba(255,255,255,0.9) !important;
            font-weight: 500;
            margin: 0 10px;
            transition: all 0.3s;
        }
        
        .nav-link:hover {
            color: white !important;
            transform: translateY(-2px);
        }
        
        .btn-login {
            background: rgba(255,255,255,0.15);
            border: 2px solid rgba(255,255,255,0.3);
            color: white;
            font-weight: 600;
            padding: 8px 25px;
            border-radius: 30px;
            transition: all 0.3s;
        }
        
        .btn-login:hover {
            background: white;
            color: var(--primary);
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        
        /* Hero Section */
        .hero {
            background: linear-gradient(135deg, rgba(67, 97, 238, 0.9) 0%, rgba(58, 12, 163, 0.9) 100%), 
                        url('https://images.unsplash.com/photo-1481627834876-b7833e8f5570?ixlib=rb-1.2.1&auto=format&fit=crop&w=1920&q=80');
            background-size: cover;
            background-position: center;
            color: white;
            padding: 100px 0;
            clip-path: polygon(0 0, 100% 0, 100% 90%, 0 100%);
            margin-bottom: 50px;
        }
        
        .hero h1 {
            font-size: 3.5rem;
            font-weight: 700;
            margin-bottom: 20px;
            text-shadow: 2px 2px 10px rgba(0,0,0,0.3);
        }
        
        .hero p {
            font-size: 1.2rem;
            opacity: 0.9;
            margin-bottom: 30px;
            max-width: 600px;
        }
        
        .btn-hero {
            background: linear-gradient(135deg, #4cc9f0 0%, #4895ef 100%);
            color: white;
            border: none;
            padding: 15px 40px;
            font-size: 1.1rem;
            font-weight: 600;
            border-radius: 50px;
            transition: all 0.3s;
            box-shadow: 0 10px 30px rgba(76, 201, 240, 0.4);
        }
        
        .btn-hero:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(76, 201, 240, 0.6);
            color: white;
        }
        
        /* Stats Section */
        .stats-section {
            margin: 80px 0;
        }
        
        .stat-card {
            background: white;
            border-radius: 20px;
            padding: 30px;
            text-align: center;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            transition: transform 0.3s, box-shadow 0.3s;
            height: 100%;
            border: 1px solid rgba(0,0,0,0.05);
        }
        
        .stat-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.12);
        }
        
        .stat-icon {
            width: 80px;
            height: 80px;
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 32px;
        }
        
        .icon-books { background: linear-gradient(135deg, #ff9a9e 0%, #fad0c4 100%); }
        .icon-subjects { background: linear-gradient(135deg, #a1c4fd 0%, #c2e9fb 100%); }
        .icon-teachers { background: linear-gradient(135deg, #ffecd2 0%, #fcb69f 100%); }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 10px;
        }
        
        /* Features Section */
        .features-section {
            background: white;
            padding: 80px 0;
            margin: 80px 0;
            clip-path: polygon(0 10%, 100% 0, 100% 90%, 0 100%);
        }
        
        .feature-card {
            background: white;
            border-radius: 20px;
            padding: 40px 30px;
            text-align: center;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
            transition: all 0.3s;
            height: 100%;
            border: 2px solid transparent;
        }
        
        .feature-card:hover {
            border-color: var(--primary);
            transform: translateY(-5px);
        }
        
        .feature-icon {
            width: 100px;
            height: 100px;
            border-radius: 25px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 25px;
            font-size: 40px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
        }
        
        /* Popular Books */
        .book-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 8px 25px rgba(0,0,0,0.08);
            transition: transform 0.3s, box-shadow 0.3s;
            height: 100%;
        }
        
        .book-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 35px rgba(0,0,0,0.15);
        }
        
        .book-cover {
            height: 200px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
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
            background: linear-gradient(135deg, #4cc9f0 0%, #4895ef 100%);
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        /* Footer */
        .footer {
            background: linear-gradient(135deg, var(--dark) 0%, #343a40 100%);
            color: white;
            padding: 60px 0 20px;
            margin-top: 100px;
        }
        
        .footer h5 {
            color: #4cc9f0;
            margin-bottom: 20px;
            font-weight: 600;
        }
        
        .footer-links a {
            color: rgba(255,255,255,0.7);
            text-decoration: none;
            display: block;
            margin-bottom: 10px;
            transition: all 0.3s;
        }
        
        .footer-links a:hover {
            color: white;
            transform: translateX(5px);
        }
        
        .copyright {
            border-top: 1px solid rgba(255,255,255,0.1);
            padding-top: 20px;
            margin-top: 40px;
            text-align: center;
            color: rgba(255,255,255,0.5);
            font-size: 0.9rem;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .hero h1 {
                font-size: 2.5rem;
            }
            
            .hero {
                padding: 60px 0;
                text-align: center;
            }
            
            .stat-number {
                font-size: 2rem;
            }
        }
        
        /* Animation */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .animate-fade-in-up {
            animation: fadeInUp 0.6s ease-out;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark fixed-top">
        <div class="container">
            <a class="navbar-brand" href="#">
                <i class="fas fa-book-open me-2"></i>Biblioteca Virtual
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="#home">Início</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#stats">Estatísticas</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#features">Funcionalidades</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#books">Livros Populares</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#subjects">Disciplinas</a>
                    </li>
                    <li class="nav-item ms-2">
                        <a href="login.php" class="btn btn-login">
                            <i class="fas fa-sign-in-alt me-2"></i>Entrar
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section id="home" class="hero">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6 animate-fade-in-up">
                    <h1>Conhecimento ao alcance de todos</h1>
                    <p>Uma plataforma completa onde professores compartilham conhecimento e alunos acessam materiais de estudo organizados por disciplina. Transforme sua experiência de aprendizado.</p>
                    <div class="d-flex flex-wrap gap-3">
                        <a href="register.php" class="btn btn-hero">
                            <i class="fas fa-user-plus me-2"></i>Criar Conta Gratuita
                        </a>
                        <a href="#features" class="btn btn-outline-light" style="padding: 15px 30px; border-radius: 50px;">
                            <i class="fas fa-play-circle me-2"></i>Ver Funcionalidades
                        </a>
                    </div>
                </div>
                <div class="col-lg-6 text-center d-none d-lg-block animate-fade-in-up" style="animation-delay: 0.2s;">
                    <div style="font-size: 200px; color: rgba(255,255,255,0.1);">
                        <i class="fas fa-book-reader"></i>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section id="stats" class="stats-section">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="display-5 fw-bold mb-3">Nossa Biblioteca em Números</h2>
                <p class="text-muted">Conectamos professores e alunos através do conhecimento</p>
            </div>
            
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="stat-card">
                        <div class="stat-icon icon-books">
                            <i class="fas fa-book"></i>
                        </div>
                        <div class="stat-number"><?php echo $stats['total_livros']; ?>+</div>
                        <h5>Livros Disponíveis</h5>
                        <p class="text-muted">Materiais educacionais em diversos formatos</p>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="stat-card">
                        <div class="stat-icon icon-subjects">
                            <i class="fas fa-graduation-cap"></i>
                        </div>
                        <div class="stat-number"><?php echo $stats['total_disciplinas']; ?>+</div>
                        <h5>Disciplinas</h5>
                        <p class="text-muted">Matérias organizadas para fácil acesso</p>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="stat-card">
                        <div class="stat-icon icon-teachers">
                            <i class="fas fa-chalkboard-teacher"></i>
                        </div>
                        <div class="stat-number"><?php echo $stats['total_professores']; ?>+</div>
                        <h5>Professores</h5>
                        <p class="text-muted">Educadores compartilhando conhecimento</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section id="features" class="features-section">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="display-5 fw-bold mb-3">Funcionalidades Incríveis</h2>
                <p class="text-muted">Tudo o que você precisa para uma experiência completa de aprendizado</p>
            </div>
            
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-upload"></i>
                        </div>
                        <h4 class="mb-3">Upload Fácil</h4>
                        <p class="text-muted">Professores podem enviar materiais em PDF, DOCX e TXT com até 2GB de armazenamento.</p>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-search"></i>
                        </div>
                        <h4 class="mb-3">Busca Inteligente</h4>
                        <p class="text-muted">Encontre livros por disciplina, autor ou palavra-chave com nosso sistema de busca avançado.</p>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-mobile-alt"></i>
                        </div>
                        <h4 class="mb-3">Acesso Multiplataforma</h4>
                        <p class="text-muted">Acesse de qualquer dispositivo: computador, tablet ou smartphone.</p>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-save"></i>
                        </div>
                        <h4 class="mb-3">Biblioteca Pessoal</h4>
                        <p class="text-muted">Alunos podem salvar livros favoritos em sua biblioteca pessoal com 2GB de espaço.</p>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-download"></i>
                        </div>
                        <h4 class="mb-3">Download Direto</h4>
                        <p class="text-muted">Baixe materiais para estudar offline quando e onde quiser.</p>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <h4 class="mb-3">Estatísticas Detalhadas</h4>
                        <p class="text-muted">Professores acompanham downloads e alunos monitoram seu progresso.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Popular Books Section -->
    <section id="books" class="py-5">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="display-5 fw-bold mb-3">Livros Mais Populares</h2>
                <p class="text-muted">Os materiais mais baixados pelos alunos</p>
            </div>
            
            <div class="row g-4">
                <?php if (count($livros_populares) > 0): ?>
                    <?php foreach ($livros_populares as $livro): ?>
                    <div class="col-md-4 col-lg-2-4">
                        <div class="book-card">
                            <div class="book-cover">
                                <i class="fas fa-book"></i>
                            </div>
                            <div class="book-info">
                                <h6 class="mb-2 text-truncate"><?php echo htmlspecialchars($livro['titulo']); ?></h6>
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="disciplina-badge">
                                        <?php echo htmlspecialchars($livro['disciplina']); ?>
                                    </span>
                                    <small class="text-muted">
                                        <i class="fas fa-download me-1"></i>
                                        <?php echo $livro['download_count']; ?>
                                    </small>
                                </div>
                                <div class="text-center">
                                    <small class="text-muted">Faça login para acessar</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12 text-center py-5">
                        <i class="fas fa-book fa-4x text-muted mb-3"></i>
                        <h4 class="text-muted">Nenhum livro disponível ainda</h4>
                        <p class="text-muted">Seja o primeiro a compartilhar conhecimento!</p>
                        <a href="register.php" class="btn btn-primary">
                            <i class="fas fa-user-plus me-2"></i>Cadastrar como Professor
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Subjects Section -->
    <section id="subjects" class="py-5 bg-light">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="display-5 fw-bold mb-3">Disciplinas Disponíveis</h2>
                <p class="text-muted">Conteúdo organizado por área de conhecimento</p>
            </div>
            
            <div class="row g-3">
                <?php if (count($disciplinas) > 0): ?>
                    <?php foreach ($disciplinas as $disciplina): ?>
                    <div class="col-md-4 col-lg-2">
                        <div class="card text-center p-3 border-0 shadow-sm hover-shadow">
                            <div class="mb-2">
                                <i class="fas fa-book-open fa-2x text-primary"></i>
                            </div>
                            <h6 class="mb-1"><?php echo htmlspecialchars($disciplina['disciplina']); ?></h6>
                            <small class="text-muted"><?php echo $disciplina['total']; ?> livros</small>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12">
                        <div class="alert alert-info text-center">
                            <i class="fas fa-info-circle me-2"></i>
                            Disciplinas serão exibidas assim que professores publicarem materiais.
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="py-5">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8 text-center">
                    <div class="card border-0 shadow-lg p-5" style="background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%); color: white; border-radius: 30px;">
                        <h2 class="display-6 fw-bold mb-3">Pronto para transformar seu aprendizado?</h2>
                        <p class="mb-4 opacity-90">Junte-se a milhares de alunos e professores que já usam nossa plataforma.</p>
                        <div class="d-flex flex-wrap justify-content-center gap-3">
                            <a href="register.php?tipo=aluno" class="btn btn-light btn-lg px-4 py-3" style="border-radius: 50px;">
                                <i class="fas fa-graduation-cap me-2"></i>Cadastrar como Aluno
                            </a>
                            <a href="register.php?tipo=professor" class="btn btn-outline-light btn-lg px-4 py-3" style="border-radius: 50px;">
                                <i class="fas fa-chalkboard-teacher me-2"></i>Cadastrar como Professor
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="row">
                <div class="col-lg-4 mb-4">
                    <h5><i class="fas fa-book-open me-2"></i>Biblioteca Virtual</h5>
                    <p class="mt-3" style="color: rgba(255,255,255,0.7);">
                        Uma plataforma dedicada a democratizar o acesso ao conhecimento, conectando professores e alunos através de materiais educacionais de qualidade.
                    </p>
                    <div class="mt-4">
                        <a href="#" class="btn btn-outline-light btn-sm me-2"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" class="btn btn-outline-light btn-sm me-2"><i class="fab fa-twitter"></i></a>
                        <a href="#" class="btn btn-outline-light btn-sm me-2"><i class="fab fa-instagram"></i></a>
                        <a href="#" class="btn btn-outline-light btn-sm"><i class="fab fa-linkedin-in"></i></a>
                    </div>
                </div>
                
                <div class="col-lg-2 col-md-4 mb-4">
                    <h5>Links Rápidos</h5>
                    <div class="footer-links">
                        <a href="#home"><i class="fas fa-chevron-right me-2"></i>Início</a>
                        <a href="#features"><i class="fas fa-chevron-right me-2"></i>Funcionalidades</a>
                        <a href="#books"><i class="fas fa-chevron-right me-2"></i>Livros</a>
                        <a href="#subjects"><i class="fas fa-chevron-right me-2"></i>Disciplinas</a>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-4 mb-4">
                    <h5>Área do Usuário</h5>
                    <div class="footer-links">
                        <a href="login.php"><i class="fas fa-sign-in-alt me-2"></i>Login</a>
                        <a href="register.php"><i class="fas fa-user-plus me-2"></i>Cadastro</a>
                        <a href="biblioteca.php"><i class="fas fa-search me-2"></i>Biblioteca</a>
                        <a href="dashboard.php"><i class="fas fa-tachometer-alt me-2"></i>Dashboard</a>
                    </div>
                </div>
                
                <div class="col-lg-3 col-md-4 mb-4">
                    <h5>Contato</h5>
                    <div class="footer-links">
                        <a href="#"><i class="fas fa-envelope me-2"></i>suporte@biblioteca.edu</a>
                        <a href="#"><i class="fas fa-phone me-2"></i>(+258) 84 123 4567</a>
                        <a href="#"><i class="fas fa-map-marker-alt me-2"></i>Maputo, Moçambique</a>
                    </div>
                </div>
            </div>
            
            <div class="copyright">
                <p class="mb-0">&copy; <?php echo date('Y'); ?> Biblioteca Virtual. Todos os direitos reservados.</p>
                <p class="mb-0">Desenvolvido com <i class="fas fa-heart text-danger"></i> para a educação</p>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <script>
        $(document).ready(function() {
            // Smooth scrolling
            $('a[href^="#"]').on('click', function(e) {
                e.preventDefault();
                var target = $(this.getAttribute('href'));
                if(target.length) {
                    $('html, body').stop().animate({
                        scrollTop: target.offset().top - 80
                    }, 1000);
                }
            });
            
            // Navbar background on scroll
            $(window).scroll(function() {
                if ($(window).scrollTop() > 50) {
                    $('.navbar').css('background', 'linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%)');
                } else {
                    $('.navbar').css('background', 'linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%)');
                }
            });
            
            // Animation on scroll
            function checkScroll() {
                $('.animate-fade-in-up').each(function() {
                    var elementTop = $(this).offset().top;
                    var elementBottom = elementTop + $(this).outerHeight();
                    var viewportTop = $(window).scrollTop();
                    var viewportBottom = viewportTop + $(window).height();
                    
                    if (elementBottom > viewportTop && elementTop < viewportBottom - 100) {
                        $(this).addClass('animate-fade-in-up');
                    }
                });
            }
            
            $(window).scroll(checkScroll);
            checkScroll();
            
            // Tipo de usuário no cadastro via URL
            const urlParams = new URLSearchParams(window.location.search);
            const tipo = urlParams.get('tipo');
            if (tipo) {
                localStorage.setItem('preferredUserType', tipo);
            }
            
            // Hover effects
            $('.card, .book-card, .feature-card').hover(
                function() {
                    $(this).css('transition', 'all 0.3s ease');
                },
                function() {
                    $(this).css('transition', 'all 0.3s ease');
                }
            );
        });
    </script>
</body>
</html>