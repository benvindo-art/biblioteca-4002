<?php
require_once 'config/database.php';
redirectIfNotLogged();

$database = new Database();
$db = $database->getConnection();

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Buscar informações do usuário
$query = "SELECT * FROM usuarios WHERE id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $user_id);
$stmt->execute();
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Atualizar perfil
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome']);
    $email = trim($_POST['email']);
    $senha_atual = $_POST['senha_atual'] ?? '';
    $nova_senha = $_POST['nova_senha'] ?? '';
    
    // Verificar se email já existe (se mudou)
    if ($email !== $user['email']) {
        $query = "SELECT id FROM usuarios WHERE email = :email AND id != :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':id', $user_id);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $error = "Este email já está em uso!";
        }
    }
    
    if (!$error) {
        // Atualizar informações básicas
        $query = "UPDATE usuarios SET nome = :nome, email = :email WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':nome', $nome);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':id', $user_id);
        
        if ($stmt->execute()) {
            $_SESSION['user_name'] = $nome;
            $_SESSION['user_email'] = $email;
            
            // Atualizar senha se fornecida
            if (!empty($senha_atual) && !empty($nova_senha)) {
                if (password_verify($senha_atual, $user['senha'])) {
                    $hashed_password = password_hash($nova_senha, PASSWORD_DEFAULT);
                    $query = "UPDATE usuarios SET senha = :senha WHERE id = :id";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':senha', $hashed_password);
                    $stmt->bindParam(':id', $user_id);
                    $stmt->execute();
                    $success = "Perfil e senha atualizados com sucesso!";
                } else {
                    $error = "Senha atual incorreta!";
                }
            } else {
                $success = "Perfil atualizado com sucesso!";
            }
        }
    }
}

// Calcular estatísticas
$storage_percent = ($user['storage_used'] / $user['max_storage']) * 100;
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meu Perfil - Biblioteca Virtual</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .profile-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px 0;
            border-radius: 0 0 20px 20px;
        }
        
        .profile-avatar {
            width: 120px;
            height: 120px;
            background: rgba(255,255,255,0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 48px;
            border: 4px solid white;
        }
        
        .storage-card {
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
        <!-- Profile Header -->
        <div class="profile-header mb-5">
            <div class="container">
                <div class="row align-items-center">
                    <div class="col-md-2 text-center">
                        <div class="profile-avatar mx-auto">
                            <i class="fas fa-user"></i>
                        </div>
                    </div>
                    <div class="col-md-10">
                        <h1 class="mb-2"><?php echo htmlspecialchars($user['nome']); ?></h1>
                        <p class="mb-1">
                            <i class="fas fa-envelope me-2"></i><?php echo htmlspecialchars($user['email']); ?>
                        </p>
                        <p class="mb-0">
                            <i class="fas fa-user-tag me-2"></i>
                            <span class="badge bg-light text-dark">
                                <?php echo $user['tipo'] === 'professor' ? 'Professor' : 'Aluno'; ?>
                            </span>
                        </p>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="container">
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
            
            <div class="row">
                <!-- Formulário de Edição -->
                <div class="col-lg-8 mb-4">
                    <div class="card shadow">
                        <div class="card-header bg-white">
                            <h5 class="mb-0"><i class="fas fa-edit me-2"></i>Editar Perfil</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="" id="profileForm">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="nome" class="form-label">Nome Completo</label>
                                        <input type="text" class="form-control" id="nome" name="nome" 
                                               value="<?php echo htmlspecialchars($user['nome']); ?>" required>
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label for="email" class="form-label">Email</label>
                                        <input type="email" class="form-control" id="email" name="email" 
                                               value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                    </div>
                                </div>
                                
                                <hr class="my-4">
                                
                                <h6 class="mb-3">Alterar Senha (opcional)</h6>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="senha_atual" class="form-label">Senha Atual</label>
                                        <input type="password" class="form-control" id="senha_atual" name="senha_atual">
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label for="nova_senha" class="form-label">Nova Senha</label>
                                        <input type="password" class="form-control" id="nova_senha" name="nova_senha">
                                        <small class="text-muted">Deixe em branco para não alterar</small>
                                    </div>
                                </div>
                                
                                <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save me-2"></i>Salvar Alterações
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                
                <!-- Informações de Armazenamento -->
                <div class="col-lg-4 mb-4">
                    <div class="storage-card">
                        <h5 class="mb-4">
                            <i class="fas fa-hdd me-2"></i>Armazenamento
                        </h5>
                        
                        <div class="mb-4">
                            <div class="d-flex justify-content-between mb-2">
                                <span>Espaço usado</span>
                                <span><?php echo formatBytes($user['storage_used']); ?></span>
                            </div>
                            <div class="progress" style="height: 10px;">
                                <div class="progress-bar <?php echo $storage_percent > 80 ? 'bg-danger' : ($storage_percent > 60 ? 'bg-warning' : 'bg-success'); ?>" 
                                     role="progressbar" 
                                     style="width: <?php echo $storage_percent; ?>%">
                                </div>
                            </div>
                            <div class="text-end mt-1">
                                <small class="text-muted">
                                    <?php echo number_format($storage_percent, 1); ?>%
                                </small>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <div class="d-flex justify-content-between">
                                <span>Total disponível:</span>
                                <strong><?php echo formatBytes($user['max_storage']); ?></strong>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span>Espaço livre:</span>
                                <strong><?php echo formatBytes($user['max_storage'] - $user['storage_used']); ?></strong>
                            </div>
                        </div>
                        
                        <div class="alert alert-info">
                            <small>
                                <i class="fas fa-info-circle me-2"></i>
                                <?php if (isProfessor()): ?>
                                    Você pode armazenar até 2GB de livros para compartilhar com os alunos.
                                <?php else: ?>
                                    Você pode armazenar até 2GB de livros salvos. Faça download dos livros para liberar espaço.
                                <?php endif; ?>
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        $(document).ready(function() {
            // Validação do formulário
            $('#profileForm').submit(function(e) {
                const novaSenha = $('#nova_senha').val();
                const senhaAtual = $('#senha_atual').val();
                
                if (novaSenha && novaSenha.length < 6) {
                    alert('A nova senha deve ter pelo menos 6 caracteres!');
                    e.preventDefault();
                    return false;
                }
                
                if (novaSenha && !senhaAtual) {
                    alert('Por favor, digite sua senha atual para alterá-la!');
                    e.preventDefault();
                    return false;
                }
                
                return true;
            });
        });
    </script>
</body>
</html>