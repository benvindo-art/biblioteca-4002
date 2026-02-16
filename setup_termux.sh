#!/data/data/com.termux/files/usr/bin/bash

echo "========================================"
echo "  INSTALAÇÃO BIBLIOTECA VIRTUAL - Termux"
echo "========================================"
echo ""

# Verificar se está no diretório certo
if [ ! -f "index.php" ]; then
    echo "❌ ERRO: Execute este script na pasta do projeto!"
    echo "Use: cd /caminho/para/biblioteca_virtual"
    exit 1
fi

echo "1. Criando diretórios de upload..."
mkdir -p uploads/livros uploads/capas

echo "2. Dando permissões..."
chmod 755 uploads/
chmod 755 uploads/livros/
chmod 755 uploads/capas/

echo "3. Criando arquivos de configuração..."
# Já deve ter o .user.ini e .htaccess

echo "4. Verificando estrutura..."
echo "Estrutura atual:"
find . -type f -name "*.php" | head -10
echo "..."

echo ""
echo "✅ CONFIGURAÇÃO LOCAL CONCLUÍDA!"
echo ""
echo "📋 PRÓXIMOS PASSOS:"
echo ""
echo "A) CONFIGURAR BANCO DE DADOS:"
echo "   1. Abra o AWebServer"
echo "   2. Toque em 'phpMyAdmin'"
echo "   3. Faça login (usuário: root, senha: [deixe em branco])"
echo "   4. Crie banco: biblioteca_virtual"
echo "   5. Cole o SQL do início do projeto"
echo ""
echo "B) TESTAR ACESSO:"
echo "   1. No AWebServer, toque em 'Start'"
echo "   2. Anote o IP (ex: 192.168.1.100:8080)"
echo "   3. No navegador, acesse:"
echo "      http://SEU-IP:8080/biblioteca_virtual/"
echo ""
echo "C) SE PRECISAR DE AJUDA COM PERMISSÕES:"
echo "   No Termux, execute:"
echo "   termux-setup-storage"
echo "   E conceda permissão ao armazenamento"
echo ""
echo "========================================"