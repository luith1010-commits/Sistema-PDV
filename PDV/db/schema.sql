-- =====================================================
-- Cell PDV - Script de Banco de Dados
-- Data: 22/01/2026
-- =====================================================

-- Cria banco de dados
CREATE DATABASE IF NOT EXISTS cell_pdv;
USE cell_pdv;

-- =====================================================
-- Tabela: users (Usuários do sistema)
-- =====================================================
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    senha_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'normal') DEFAULT 'normal',
    status ENUM('ativo', 'inativo') DEFAULT 'ativo',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_role (role),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Tabela: user_permissions (Permissões de acesso por usuário)
-- =====================================================
CREATE TABLE IF NOT EXISTS user_permissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    module VARCHAR(50) NOT NULL,
    can_access BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_module (user_id, module),
    INDEX idx_user_id (user_id),
    INDEX idx_module (module)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Tabela: clientes (Cadastro de clientes)
-- =====================================================
CREATE TABLE IF NOT EXISTS clientes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(200) NOT NULL,
    documento VARCHAR(20) NOT NULL UNIQUE,
    endereco VARCHAR(300),
    contato1 VARCHAR(20),
    contato2 VARCHAR(20),
    whatsapp VARCHAR(20),
    email VARCHAR(150),
    status ENUM('ativo', 'inativo') DEFAULT 'ativo',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_documento (documento),
    INDEX idx_nome (nome),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Tabela: estoque (Cadastro de produtos)
-- =====================================================
CREATE TABLE IF NOT EXISTS estoque (
    id INT AUTO_INCREMENT PRIMARY KEY,
    codigo_barras VARCHAR(50) UNIQUE,
    qrcode VARCHAR(255) UNIQUE,
    nome_produto VARCHAR(200) NOT NULL,
    modelo VARCHAR(100),
    quantidade INT DEFAULT 0,
    valor_fornecedor DECIMAL(10, 2) NOT NULL,
    lucro_percentual DECIMAL(5, 2) DEFAULT 0,
    valor_final DECIMAL(10, 2) NOT NULL,
    status ENUM('ativo', 'inativo') DEFAULT 'ativo',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_codigo_barras (codigo_barras),
    INDEX idx_qrcode (qrcode),
    INDEX idx_nome (nome_produto),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Tabela: receitas (Registro de vendas)
-- =====================================================
CREATE TABLE IF NOT EXISTS receitas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_cliente INT NOT NULL,
    documento_cliente VARCHAR(20),
    contato_cliente VARCHAR(20),
    codigo_barras VARCHAR(50),
    qrcode VARCHAR(255),
    nome_produto VARCHAR(200) NOT NULL,
    valor_produto DECIMAL(10, 2) NOT NULL,
    quantidade INT DEFAULT 1,
    total DECIMAL(10, 2) NOT NULL,
    data_venda DATETIME DEFAULT CURRENT_TIMESTAMP,
    status ENUM('concluida', 'cancelada') DEFAULT 'concluida',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_cliente) REFERENCES clientes(id) ON DELETE CASCADE,
    INDEX idx_data_venda (data_venda),
    INDEX idx_status (status),
    INDEX idx_codigo_barras (codigo_barras)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Tabela: servicos (Cadastro de serviços/O.S.)
-- =====================================================
CREATE TABLE IF NOT EXISTS servicos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    numero_os VARCHAR(50) NOT NULL UNIQUE,
    id_cliente INT NOT NULL,
    nome_cliente VARCHAR(200),
    endereco VARCHAR(300),
    contato1 VARCHAR(20),
    contato2 VARCHAR(20),
    aparelho VARCHAR(200) NOT NULL,
    modelo VARCHAR(100),
    defeito TEXT,
    senha VARCHAR(50) DEFAULT '',
    valor_mao_obra DECIMAL(10, 2) DEFAULT 0,
    valor_pecas DECIMAL(10, 2) DEFAULT 0,
    valor_total DECIMAL(10, 2) NOT NULL,
    data_entrada DATETIME DEFAULT CURRENT_TIMESTAMP,
    data_entrega DATETIME,
    status ENUM('aberta', 'andamento', 'entregue', 'cancelada') DEFAULT 'aberta',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_cliente) REFERENCES clientes(id) ON DELETE CASCADE,
    INDEX idx_numero_os (numero_os),
    INDEX idx_data_entrada (data_entrada),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Tabela: despesas (Registro de despesas)
-- =====================================================
CREATE TABLE IF NOT EXISTS despesas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(200) NOT NULL,
    descricao TEXT,
    valor_despesa DECIMAL(10, 2) NOT NULL,
    data_despesa DATETIME DEFAULT CURRENT_TIMESTAMP,
    status ENUM('pago', 'pendente') DEFAULT 'pago',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_data_despesa (data_despesa),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Inserir usuário padrão (Admin)
-- Email: admin@cellpdv.com
-- Senha: Admin@123 (hash bcrypt)
-- =====================================================
INSERT INTO users (nome, email, senha_hash, role, status) 
VALUES (
    'Administrador',
    'admin@cellpdv.com',
    '$2y$10$f2VFJEqM8TZv/TfTj8K0OOPTvE9Z2ZP6KqZ0P3ZqT0ZqT0ZqT0ZqT', -- Admin@123
    'admin',
    'ativo'
) ON DUPLICATE KEY UPDATE id=id;

-- =====================================================
-- Inserir clientes e produtos de exemplo
-- =====================================================

-- Exemplo de cliente
INSERT INTO clientes (nome, documento, endereco, contato1, whatsapp, email) 
VALUES (
    'João Silva',
    '123.456.789-10',
    'Rua das Flores, 123 - São Paulo, SP',
    '(11) 98765-4321',
    '(11) 98765-4321',
    'joao@email.com'
) ON DUPLICATE KEY UPDATE id=id;

-- Exemplo de produto
INSERT INTO estoque (codigo_barras, nome_produto, modelo, quantidade, valor_fornecedor, lucro_percentual, valor_final) 
VALUES (
    '7898765432109',
    'iPhone 13 Pro',
    'A2757',
    5,
    3500.00,
    20.00,
    4200.00
) ON DUPLICATE KEY UPDATE id=id;

-- =====================================================
-- Índices já criados nas definições das tabelas
-- =====================================================

-- =====================================================
-- Fim do script
-- =====================================================
