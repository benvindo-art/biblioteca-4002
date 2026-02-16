<?php
require_once 'config/database.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $database = new Database();
    $db = $database->getConnection();
    
    $nome = trim($_POST['nome']);
    $email = trim($_POST['email']);
    $senha = $_POST['senha'];
    $confirmar_senha = $_POST['confirmar_senha'];
    $tipo = $_POST['tipo'];
    
    // Validações
    if (strlen($senha) < 6) {
        $error = "A senha deve ter pelo menos 6 caracteres!";
    } elseif ($senha !== $confirmar_senha) {
        $error = "As senhas não coincidem!";
    } else {
        // Verificar se email já existe
        $query = "SELECT id FROM usuarios WHERE email = :email";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $error = "Este email já está cadastrado!";
        } else {
            // Criar usuário
            $hashed_password = password_hash($senha, PASSWORD_DEFAULT);
            
            $query = "INSERT INTO usuarios (nome, email, senha, tipo) 
                      VALUES (:nome, :email, :senha, :tipo)";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':nome', $nome);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':senha', $hashed_password);
            $stmt->bindParam(':tipo', $tipo);
            
            if ($stmt->execute()) {
                $success = "Cadastro realizado com sucesso!";
                header("refresh:2;url=login.php");
            } else {
                $error = "Erro ao cadastrar. Tente novamente!";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastro - Biblioteca Virtual</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
        }
        .register-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
        }
        .btn-register {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: white;
            border: none;
            padding: 12px;
            border-radius: 10px;
            font-weight: 600;
            transition: transform 0.3s;
        }
        .btn-register:hover {
            transform: translateY(-2px);
            color: white;
        }
        .user-type-btn {
            border: 2px solid #dee2e6;
            padding: 15px;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s;
        }
        .user-type-btn.active {
            border-color: #667eea;
            background-color: rgba(102, 126, 234, 0.1);
        }
        .user-type-btn i {
            font-size: 24px;
            margin-bottom: 10px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-7">
                <div class="register-card p-4 p-md-5 mt-4">
                    <div class="text-center mb-4">
                        <i class="fas fa-user-plus fa-3x text-primary mb-3"></i>
                        <h2 class="fw-bold">Criar Conta</h2>
                        <p class="text-muted">Junte-se à nossa biblioteca virtual</p>
                    </div>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <?php echo $error; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($success): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <?php echo $success; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="" id="registerForm">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="nome" class="form-label">Nome Completo</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-user"></i></span>
                                    <input type="text" class="form-control" id="nome" name="nome" required>
                                </div>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label">Email</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                    <input type="email" class="form-control" id="email" name="email" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="senha" class="form-label">Senha</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                    <input type="password" class="form-control" id="senha" name="senha" required>
                                </div>
                                <small class="text-muted">Mínimo 6 caracteres</small>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="confirmar_senha" class="form-label">Confirmar Senha</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                    <input type="password" class="form-control" id="confirmar_senha" name="confirmar_senha" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <label class="form-label">Tipo de Usuário</label>
                            <div class="row text-center">
                                <div class="col-md-6 mb-3">
                                    <div class="user-type-btn" data-type="aluno">
                                        <i class="fas fa-graduation-cap text-primary"></i>
                                        <h5>Aluno</h5>
                                        <p class="text-muted small">Acesse livros e materiais</p>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <div class="user-type-btn" data-type="professor">
                                        <i class="fas fa-chalkboard-teacher text-success"></i>
                                        <h5>Professor</h5>
                                        <p class="text-muted small">Compartilhe materiais</p>
                                    </div>
                                </div>
                            </div>
                            <input type="hidden" name="tipo" id="tipo" value="aluno" required>
                        </div>
                        
                        <div class="d-grid mb-3">
                            <button type="submit" class="btn btn-register">
                                <i class="fas fa-user-plus me-2"></i>Criar Conta
                            </button>
                        </div>
                        
                        <div class="text-center">
                            <p class="mb-0">Já tem uma conta? 
                                <a href="login.php" class="text-decoration-none">Faça login</a>
                            </p>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        $(document).ready(function() {
            // Seleção de tipo de usuário
            $('.user-type-btn').click(function() {
                $('.user-type-btn').removeClass('active');
                $(this).addClass('active');
                $('#tipo').val($(this).data('type'));
            });
            
            // Validação de senha
            $('#registerForm').submit(function(e) {
                const senha = $('#senha').val();
                const confirmar = $('#confirmar_senha').val();
                
                if (senha.length < 6) {
                    alert('A senha deve ter pelo menos 6 caracteres!');
                    e.preventDefault();
                    return false;
                }
                
                if (senha !== confirmar) {
                    alert('As senhas não coincidem!');
                    e.preventDefault();
                    return false;
                }
                
                return true;
            });
        });
    </script>
</body>
</html>