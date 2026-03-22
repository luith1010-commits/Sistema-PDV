# Cell PDV - Sistema de Ponto de Venda

## Instruções de Instalação e Configuração

---

## 📋 Pré-requisitos

- **PHP:** 7.4 ou superior
- **MySQL:** 5.7 ou superior
- **Apache:** Com módulo mod_rewrite ativado (opcional)
- **XAMPP:** Recomendado para desenvolvimento local

---

## 🚀 Instalação Local (XAMPP)

### 1. **Preparar o Diretório**

```bash
# O projeto já está em:
c:\xampp\htdocs\Cell pdv\public_html
```

### 2. **Criar o Banco de Dados**

1. Abra o **phpMyAdmin** em seu navegador:

    ```
    http://localhost/phpmyadmin
    ```

2. Faça login com seu usuário MySQL (padrão: root, sem senha)

3. Clique em **Nova** (ou New) para criar um novo banco

4. Preencha:
    - **Nome do banco:** `cell_pdv`
    - **Cotação:** `utf8mb4_unicode_ci`

5. Clique em **Criar**

### 3. **Importar Script SQL**

1. Selecione o banco **cell_pdv** que acabou de criar

2. Vá para a aba **SQL**

3. Copie e cole todo o conteúdo do arquivo:

    ```
    public_html/db/schema.sql
    ```

4. Clique em **Executar**

5. Aguarde até ver a mensagem de sucesso

### 4. **Configurar Arquivo .env**

1. Abra o arquivo `.env` localizado em:

    ```
    public_html/.env
    ```

2. Edite as credenciais (se necessário):

    ```php
    DB_HOST=localhost
    DB_USER=root
    DB_PASSWORD=  # Deixe vazio se não houver senha no seu MySQL
    DB_NAME=cell_pdv
    ```

3. Se tiver MySQL com senha, preencha `DB_PASSWORD`:

    ```php
    DB_PASSWORD=sua_senha_aqui
    ```

4. Salve o arquivo

### 5. **Acessar a Aplicação**

Abra seu navegador e acesse:

```
http://localhost/Cell%20pdv/public_html/auth/login.php
```

Ou acesse diretamente a raiz:

```
http://localhost/Cell%20pdv/public_html/
```

---

## 🔑 Credenciais Padrão

Após importar o SQL, use as credenciais padrão:

- **Email:** `admin@cellpdv.com`
- **Senha:** `Admin@123`

> ⚠️ **IMPORTANTE:** Altere a senha do admin assim que conseguir acessar!

---

## 📱 Funcionalidades Implementadas

### ✅ Autenticação

- Login com sessão PHP
- Hash bcrypt de senhas
- Controle de acesso por role (Admin/Normal)
- Logout automático

### ✅ Dashboard

- 6 Cards com métricas (Vendas, Serviços, Despesas, Balanço)
- Gráfico de barras simples em JavaScript puro
- Indicador de situação financeira (Positiva/Negativa)
- Ranking de despesas

### ✅ Módulo Estoque

- CRUD completo de produtos
- Campo código de barras e QRCode
- Cálculo automático de lucro
- Busca e filtro por nome/código

### ✅ Módulo Vendas

- Formulário com busca de cliente
- **Integração com Scanner** (código de barras/QRCode)
- Preenchimento automático de dados do produto
- Cálculo de total
- Listagem de vendas registradas

### ✅ Módulo Serviços (O.S.)

- Cadastro completo de ordem de serviço
- Campos para aparelho, defeito, valores de mão de obra e peças
- Data entrada e data entrega
- Edição e cancelamento

### ✅ Módulo Clientes

- CRUD de clientes
- Campos: Nome, Documento, Endereço, Contatos, WhatsApp
- Integração com WhatsApp (botão direto)
- Busca por nome/documento

### ✅ Módulo Despesas

- Cadastro de despesas com descrição
- Cálculo automático e listagem
- Status de pagamento (Pago/Pendente)

### ✅ Módulo Relatórios

- Demonstrativo de vendas
- Demonstrativo de serviços
- Demonstrativo de estoque
- Demonstrativo de despesas
- Filtro por data
- Opção de impressão
- Cálculo de totais

### ✅ Segurança

- XSS Protection
- SQL Injection Prevention
- Validação de inputs
- Controle de acesso
- Sessões seguras

### ✅ Design

- Tailwind CSS (layout responsivo)
- Tema claro/escuro
- Mobile-first
- Cards com sombreamento
- Ícones Font Awesome
- Micro-animações

---

## 🔍 Como Usar a Funcionalidade de Scanner

### Via Aplicativo de Scanner (Recomendado)

1. **Acesse o módulo Vendas ou Estoque**

2. **Posicione o cursor no campo "Código de Barras / QRCode"**

3. **Escaneie o código** com seu leitor de código de barras/QRCode

4. **O sistema preencherá automaticamente** os dados do produto

5. **Pressione Enter ou Tab** para confirmar

### Digitação Manual

Se não tiver scanner, você pode digitar manualmente:

1. Abra o campo de código
2. Digite ou copie o código de barras/QRCode
3. Pressione **Enter**
4. Os dados do produto serão carregados

---

## 🌐 Deploy em Hospedagem (Linux/cPanel)

### Passo 1: Acessar o cPanel

1. Faça login no cPanel de sua hospedagem
2. Navegue até **File Manager**

### Passo 2: Fazer Upload dos Arquivos

1. Acesse a pasta **public_html** do seu domínio

2. Crie uma pasta chamada `cell_pdv`:

    ```
    /public_html/cell_pdv/
    ```

3. Faça upload de **todos os arquivos** do projeto (exceto `.env.example`)

4. Certifique-se de que as permissões estão corretas:
    - Arquivos: `644`
    - Pastas: `755`

### Passo 3: Criar Banco de Dados MySQL

1. No cPanel, vá em **MySQL Databases**

2. Crie um novo banco:
    - **Nome:** `seu_usuario_cell_pdv` (o cPanel adiciona seu username)

3. Crie um usuário MySQL:
    - **Nome:** `seu_usuario_pdv`
    - **Senha:** Gere uma senha forte

4. Associe o usuário ao banco com **todas as permissões**

5. Anote as credenciais

### Passo 4: Importar Script SQL

1. No cPanel, acesse **phpMyAdmin**

2. Selecione seu banco `seu_usuario_cell_pdv`

3. Vá para a aba **SQL**

4. Cole o conteúdo de `db/schema.sql`

5. Clique em **Go** ou **Executar**

### Passo 5: Configurar Arquivo .env

1. Edite o arquivo `.env` na pasta `cell_pdv`:

```php
DB_HOST=localhost
DB_USER=seu_usuario_pdv
DB_PASSWORD=sua_senha_mysql
DB_NAME=seu_usuario_cell_pdv
APP_URL=https://seudominio.com.br/cell_pdv
```

2. Salve o arquivo

### Passo 6: Configurar Domínio/Subdomínio (Opcional)

Se quiser acessar via `https://cellpdv.seudominio.com.br`:

1. No cPanel, vá em **Addon Domains** ou **Subdomains**

2. Crie um subdomínio apontando para `/public_html/cell_pdv`

3. Aguarde a propagação DNS (até 24h)

### Passo 7: Acessar a Aplicação

Acesse seu sistema via:

```
https://seudominio.com.br/cell_pdv/
```

Ou via subdomínio:

```
https://cellpdv.seudominio.com.br/
```

---

## 🔐 Segurança em Produção

### Alterações Recomendadas

1. **Alterar Credenciais Padrão**

    ```
    Login em admin@cellpdv.com
    Mude a senha assim que acessar
    ```

2. **Remover arquivo .env.example**

    ```
    Deixa apenas .env (não versione em git)
    ```

3. **Habilitar HTTPS**

    ```
    Use Let's Encrypt (grátis via cPanel)
    ```

4. **Backup Regular**

    ```
    Banco de dados: Faça backups mensais via phpMyAdmin
    Arquivos: Use a função de backup do cPanel
    ```

5. **Monitoramento**
    ```
    Configure alertas de erros PHP
    Monitore uso de banda e CPU
    ```

---

## 🐛 Troubleshooting

### Erro: "Arquivo .env não encontrado"

**Solução:**

```bash
# Copie o arquivo de exemplo
cp public_html/.env.example public_html/.env

# Edite o .env com suas credenciais
```

### Erro: "Conexão recusada ao banco"

**Verifique:**

1. MySQL está rodando?
2. Credenciais estão corretas?
3. Banco `cell_pdv` foi criado?
4. Usuário tem permissões?

### Erro 500 Internal Server Error

**Verifique:**

1. Permissões das pastas (755)
2. Permissões dos arquivos (644)
3. Arquivo `.env` existe?
4. PHP está habilitado?

### Scanner não funciona

**Solução:**

1. Verifique se o scanner está habilitado no navegador (HTTPS requerido em alguns casos)
2. Teste digitando manualmente o código
3. Verifique o console do navegador (F12) para erros

---

## 📞 Suporte e Manutenção

### Criando Novo Usuário

1. Acesse **Usuários** (apenas admin)
2. Clique em **Novo Usuário**
3. Preencha os dados
4. Defina a role (Admin/Normal)
5. Clique em **Cadastrar**

### Atualizando Produtos

1. Acesse **Estoque**
2. Procure pelo produto
3. Clique em **Editar** (ícone de lápis)
4. Atualize os dados
5. Clique em **Atualizar**

### Gerando Relatórios

1. Acesse **Relatórios**
2. Selecione o tipo (Vendas, Serviços, Estoque, Despesas)
3. Defina a data
4. Clique em **Filtrar**
5. Clique em **Imprimir** para exportar/imprimir

---

## 📊 Estrutura do Banco de Dados

```
Tabelas Criadas:
├── users (Usuários do sistema)
├── clientes (Cadastro de clientes)
├── estoque (Produtos)
├── receitas (Vendas)
├── servicos (Ordens de Serviço)
└── despesas (Despesas)
```

Todos com:

- Índices de performance
- Chaves estrangeiras
- Tipos de dados otimizados
- Timestamps (created_at, updated_at)

---

## ✨ Dicas de Uso

1. **Scanner de Código de Barras:** Use scanners USB padrão que simulam digitação
2. **Relatórios:** Exporte como PDF usando a opção de impressão do navegador
3. **Backup:** Faça backup do banco de dados mensalmente
4. **Usuários:** Crie usuários por operador para melhor rastreamento
5. **Estoque:** Atualize regularmente quantidades e preços

---

## 📝 Versão

**Cell PDV v1.0**

- Data: 22 de Janeiro de 2026
- Desenvolvido com PHP, MySQL e Tailwind CSS

---

## 📜 Licença

Propriedade da empresa/cliente que contratou o desenvolvimento.

---

**Desenvolvido com ❤️ para Cell PDV**
