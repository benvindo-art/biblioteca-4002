-- Banco de dados: biblioteca_4002
CREATE DATABASE IF NOT EXISTS biblioteca_4002;
USE biblioteca_4002;

-- Tabela de usuários
CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    senha VARCHAR(255) NOT NULL,
    tipo ENUM('aluno', 'professor') NOT NULL,
    storage_used BIGINT DEFAULT 0,
    max_storage BIGINT DEFAULT 2147483648, -- 2GB em bytes
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabela de livros
CREATE TABLE livros (
    id INT AUTO_INCREMENT PRIMARY KEY,
    titulo VARCHAR(200) NOT NULL,
    autor VARCHAR(100),
    descricao TEXT,
    disciplina VARCHAR(100),
    arquivo_nome VARCHAR(255) NOT NULL,
    arquivo_tamanho BIGINT NOT NULL,
    arquivo_tipo VARCHAR(50),
    capa_nome VARCHAR(255),
    usuario_id INT,
    visibilidade ENUM('publico', 'privado') DEFAULT 'publico',
    download_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
);

-- Tabela de livros salvos por alunos
CREATE TABLE livros_salvos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    aluno_id INT,
    livro_id INT,
    saved_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (aluno_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (livro_id) REFERENCES livros(id) ON DELETE CASCADE,
    UNIQUE KEY unique_save (aluno_id, livro_id)
);

-- Tabela de disciplinas
CREATE TABLE disciplinas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    professor_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (professor_id) REFERENCES usuarios(id) ON DELETE CASCADE
);