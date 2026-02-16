<?php
require_once 'config/database.php';
redirectIfNotLogged();

if (!isProfessor()) {
    header("Location: dashboard.php");
    exit();
}

$database = new Database();
$db = $database->getConnection();

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Verificar armazenamento disponível
$query = "SELECT storage_used, max_storage FROM usuarios WHERE id = :user_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$storage = $stmt->fetch(PDO::FETCH_ASSOC);
$storage_available = $storage['max_storage'] - $storage['storage_used'];

// Processar upload
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titulo = trim($_POST['titulo']);
    $autor = trim($_POST['autor']);
    $descricao = trim($_POST['descricao']);
    $disciplina = trim($_POST['disciplina']);
    $visibilidade = $_POST['visibilidade'];
    
    // Verificar se arquivo foi enviado
    if (isset($_FILES['arquivo']) && $_FILES['arquivo']['error'] === UPLOAD_ERR_OK) {
        $arquivo = $_FILES['arquivo'];
        $arquivo_tamanho = $arquivo['size'];
        $arquivo_tipo = strtolower(pathinfo($arquivo['name'], PATHINFO_EXTENSION));
        $arquivo_nome = uniqid() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $arquivo['name']);
        
        // Verificar tamanho do arquivo
        if ($arquivo_tamanho > $storage_available) {
            $error = "Arquivo muito grande! Espaço disponível: " . formatBytes($storage_available);
        } elseif ($arquivo_tamanho > 500 * 1024 * 1024) { // Limite de 50MB por arquivo
            $error = "Arquivo muito grande! Máximo permitido: 500MB";
        } elseif (!in_array($arquivo_tipo, ['pdf', 'docx', 'doc', 'txt'])) {
            $error = "Formato não permitido! Use PDF, DOCX ou TXT";
        } else {
            // Processar capa (opcional)
            $capa_nome = null;
            if (isset($_FILES['capa']) && $_FILES['capa']['error'] === UPLOAD_ERR_OK) {
                $capa = $_FILES['capa'];
                $capa_tipo = strtolower(pathinfo($capa['name'], PATHINFO_EXTENSION));
                
                if (in_array($capa_tipo, ['jpg', 'jpeg', 'png', 'gif'])) {
                    $capa_nome = uniqid() . '_capa.' . $capa_tipo;
                    move_uploaded_file($capa['tmp_name'], 'uploads/capas/' . $capa_nome);
                }
            }
            
            // Mover arquivo principal
            $upload_dir = 'uploads/livros/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            if (move_uploaded_file($arquivo['tmp_name'], $upload_dir . $arquivo_nome)) {
                // Inserir no banco de dados
                $query = "INSERT INTO livros (titulo, autor, descricao, disciplina, 
                          arquivo_nome, arquivo_tamanho, arquivo_tipo, capa_nome, 
                          usuario_id, visibilidade) 
                          VALUES (:titulo, :autor, :descricao, :disciplina, 
                          :arquivo_nome, :arquivo_tamanho, :arquivo_tipo, :capa_nome, 
                          :usuario_id, :visibilidade)";
                
                $stmt = $db->prepare($query);
                $stmt->bindParam(':titulo', $titulo);
                $stmt->bindParam(':autor', $autor);
                $stmt->bindParam(':descricao', $descricao);
                $stmt->bindParam(':disciplina', $disciplina);
                $stmt->bindParam(':arquivo_nome', $arquivo_nome);
                $stmt->bindParam(':arquivo_tamanho', $arquivo_tamanho);
                $stmt->bindParam(':arquivo_tipo', $arquivo_tipo);
                $stmt->bindParam(':capa_nome', $capa_nome);
                $stmt->bindParam(':usuario_id', $user_id);
                $stmt->bindParam(':visibilidade', $visibilidade);
                
                if ($stmt->execute()) {
                    // Atualizar storage usado
                    $query = "UPDATE usuarios 
                              SET storage_used = storage_used + :tamanho 
                              WHERE id = :user_id";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':tamanho', $arquivo_tamanho);
                    $stmt->bindParam(':user_id', $user_id);
                    $stmt->execute();
                    
                    $_SESSION['storage_used'] += $arquivo_tamanho;
                    $success = "Livro enviado com sucesso!";
                } else {
                    $error = "Erro ao salvar informações no banco de dados.";
                    unlink($upload_dir . $arquivo_nome);
                }
            } else {
                $error = "Erro ao fazer upload do arquivo.";
            }
        }
    } else {
        $error = "Por favor, selecione um arquivo.";
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload de Livro - Biblioteca Virtual</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .upload-container {
            max-width: 800px;
            margin: 0 auto;
        }
        
        .file-upload {
            border: 2px dashed #dee2e6;
            border-radius: 10px;
            padding: 40px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .file-upload:hover {
            border-color: #667eea;
            background-color: rgba(102, 126, 234, 0.05);
        }
        
        .file-upload.dragover {
            border-color: #667eea;
            background-color: rgba(102, 126, 234, 0.1);
        }
        
        .file-info {
            background-color: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
            margin-top: 10px;
        }
        
        .storage-info {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 10px;
            padding: 20px;
        }
    </style>
</head>
<body>
    <?php include 'dashboard.php'; ?>
    
    <div class="main-content">
        <div class="container-fluid upload-container mt-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h3><i class="fas fa-upload me-2"></i>Upload de Livro</h3>
                <a href="meus_livros.php" class="btn btn-outline-primary">
                    <i class="fas fa-book me-2"></i>Meus Livros
                </a>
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
            
            <div class="storage-info mb-4">
                <h5 class="mb-2"><i class="fas fa-hdd me-2"></i>Armazenamento</h5>
                <p class="mb-1">
                    Espaço disponível: <strong><?php echo formatBytes($storage_available); ?></strong>
                </p>
                <div class="progress" style="height: 8px;">
                    <div class="progress-bar bg-white" 
                         role="progressbar" 
                         style="width: <?php echo ($storage['storage_used'] / $storage['max_storage']) * 100; ?>%">
                    </div>
                </div>
                <small class="d-block mt-2">
                    <?php echo formatBytes($storage['storage_used']); ?> usado de 
                    <?php echo formatBytes($storage['max_storage']); ?>
                </small>
            </div>
            
            <form method="POST" action="" enctype="multipart/form-data" id="uploadForm">
                <div class="card mb-4">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">Informações do Livro</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="titulo" class="form-label">Título *</label>
                                <input type="text" class="form-control" id="titulo" name="titulo" required>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="autor" class="form-label">Autor</label>
                                <input type="text" class="form-control" id="autor" name="autor">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="descricao" class="form-label">Descrição</label>
                            <textarea class="form-control" id="descricao" name="descricao" rows="3"></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="disciplina" class="form-label">Disciplina *</label>
                                <input type="text" class="form-control" id="disciplina" name="disciplina" required
                                       placeholder="Ex: Matemática, Português">
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="visibilidade" class="form-label">Visibilidade *</label>
                                <select class="form-select" id="visibilidade" name="visibilidade" required>
                                    <option value="publico">Público</option>
                                    <option value="privado">Privado</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="card mb-4">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">Arquivo do Livro *</h5>
                    </div>
                    <div class="card-body">
                        <div class="file-upload" id="fileDropArea">
                            <i class="fas fa-cloud-upload-alt fa-3x text-primary mb-3"></i>
                            <h5>Arraste e solte seu arquivo aqui</h5>
                            <p class="text-muted">ou</p>
                            <button type="button" class="btn btn-primary" id="browseBtn">
                                <i class="fas fa-folder-open me-2"></i>Selecionar Arquivo
                            </button>
                            <input type="file" id="arquivo" name="arquivo" accept=".pdf,.docx,.doc,.txt" 
                                   required class="d-none">
                            <p class="text-muted mt-3">
                                Formatos permitidos: PDF, DOCX, DOC, TXT<br>
                                Tamanho máximo: 50MB
                            </p>
                        </div>
                        <div id="fileInfo" class="file-info d-none">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <i class="fas fa-file text-primary me-2"></i>
                                    <span id="fileName"></span>
                                    <small class="text-muted d-block" id="fileSize"></small>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-danger" id="removeFile">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="card mb-4">
                    <div class="card-header bg-white">
                        <h5 class="mb-0">Capa do Livro (Opcional)</h5>
                    </div>
                    <div class="card-body">
                        <div class="file-upload" id="capaDropArea">
                            <i class="fas fa-image fa-3x text-success mb-3"></i>
                            <h5>Adicionar capa</h5>
                            <p class="text-muted">ou</p>
                            <button type="button" class="btn btn-success" id="browseCapaBtn">
                                <i class="fas fa-image me-2"></i>Selecionar Imagem
                            </button>
                            <input type="file" id="capa" name="capa" accept="image/*" 
                                   class="d-none">
                            <p class="text-muted mt-3">
                                Formatos: JPG, PNG, GIF<br>
                                Tamanho máximo: 5MB
                            </p>
                        </div>
                        <div id="capaInfo" class="file-info d-none">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <i class="fas fa-image text-success me-2"></i>
                                    <span id="capaName"></span>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-danger" id="removeCapa">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                            <div id="capaPreview" class="mt-2"></div>
                        </div>
                    </div>
                </div>
                
                <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                    <a href="dashboard.php" class="btn btn-outline-secondary me-md-2">
                        Cancelar
                    </a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-upload me-2"></i>Publicar Livro
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        $(document).ready(function() {
            // Upload do arquivo principal
            const fileInput = $('#arquivo');
            const browseBtn = $('#browseBtn');
            const fileDropArea = $('#fileDropArea');
            const fileInfo = $('#fileInfo');
            const fileName = $('#fileName');
            const fileSize = $('#fileSize');
            const removeFileBtn = $('#removeFile');
            
            browseBtn.click(function() {
                fileInput.click();
            });
            
            fileInput.change(function() {
                if (this.files.length > 0) {
                    updateFileInfo(this.files[0]);
                }
            });
            
            // Drag and drop
            fileDropArea.on('dragover', function(e) {
                e.preventDefault();
                $(this).addClass('dragover');
            });
            
            fileDropArea.on('dragleave', function(e) {
                e.preventDefault();
                $(this).removeClass('dragover');
            });
            
            fileDropArea.on('drop', function(e) {
                e.preventDefault();
                $(this).removeClass('dragover');
                const files = e.originalEvent.dataTransfer.files;
                if (files.length > 0) {
                    fileInput.prop('files', files);
                    updateFileInfo(files[0]);
                }
            });
            
            removeFileBtn.click(function() {
                fileInput.val('');
                fileInfo.addClass('d-none');
            });
            
            function updateFileInfo(file) {
                fileName.text(file.name);
                fileSize.text(formatBytes(file.size));
                fileInfo.removeClass('d-none');
            }
            
            // Upload da capa
            const capaInput = $('#capa');
            const browseCapaBtn = $('#browseCapaBtn');
            const capaDropArea = $('#capaDropArea');
            const capaInfo = $('#capaInfo');
            const capaName = $('#capaName');
            const capaPreview = $('#capaPreview');
            const removeCapaBtn = $('#removeCapa');
            
            browseCapaBtn.click(function() {
                capaInput.click();
            });
            
            capaInput.change(function() {
                if (this.files.length > 0) {
                    updateCapaInfo(this.files[0]);
                }
            });
            
            capaDropArea.on('dragover', function(e) {
                e.preventDefault();
                $(this).addClass('dragover');
            });
            
            capaDropArea.on('dragleave', function(e) {
                e.preventDefault();
                $(this).removeClass('dragover');
            });
            
            capaDropArea.on('drop', function(e) {
                e.preventDefault();
                $(this).removeClass('dragover');
                const files = e.originalEvent.dataTransfer.files;
                if (files.length > 0) {
                    capaInput.prop('files', files);
                    updateCapaInfo(files[0]);
                }
            });
            
            removeCapaBtn.click(function() {
                capaInput.val('');
                capaInfo.addClass('d-none');
            });
            
            function updateCapaInfo(file) {
                capaName.text(file.name);
                capaInfo.removeClass('d-none');
                
                if (file.type.startsWith('image/')) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        capaPreview.html(`
                            <img src="${e.target.result}" 
                                 class="img-thumbnail" 
                                 style="max-width: 200px; max-height: 150px;">
                        `);
                    };
                    reader.readAsDataURL(file);
                }
            }
            
            // Validação do formulário
            $('#uploadForm').submit(function(e) {
                const arquivo = fileInput[0].files[0];
                if (!arquivo) {
                    alert('Por favor, selecione um arquivo para upload.');
                    e.preventDefault();
                    return false;
                }
                
                if (arquivo.size > 500 * 1024 * 1024) {
                    alert('O arquivo é muito grande! Máximo permitido: 500MB');
                    e.preventDefault();
                    return false;
                }
                
                const allowedTypes = ['pdf', 'docx', 'doc', 'txt'];
                const fileExt = arquivo.name.split('.').pop().toLowerCase();
                
                if (!allowedTypes.includes(fileExt)) {
                    alert('Formato não permitido! Use PDF, DOCX, DOC ou TXT.');
                    e.preventDefault();
                    return false;
                }
                
                return true;
            });
            
            // Função para formatar bytes
            function formatBytes(bytes, decimals = 2) {
                if (bytes === 0) return '0 Bytes';
                const k = 1024;
                const dm = decimals < 0 ? 0 : decimals;
                const sizes = ['Bytes', 'KB', 'MB', 'GB'];
                const i = Math.floor(Math.log(bytes) / Math.log(k));
                return parseFloat((bytes / Math.pow(k, i)).toFixed(dm)) + ' ' + sizes[i];
            }
        });
    </script>
</body>
</html>