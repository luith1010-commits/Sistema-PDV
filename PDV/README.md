# 📱 Cell PDV - Sistema de Ponto de Venda

Um sistema completo de **Ponto de Venda (PDV)** moderno, profissional e fácil de usar, desenvolvido especialmente para lojas de celulares e acessórios eletrônicos.

---

## ✨ Características Principais

### 🔐 Autenticação Segura

- Login com sessão PHP
- Senhas com hash bcrypt
- Controle de acesso por role (Admin/Normal)
- Proteção contra XSS e SQL Injection

### 📊 Dashboard Completo

- Métricas em tempo real (Vendas, Serviços, Despesas)
- Gráficos interativos em JavaScript puro
- Indicadores de saúde financeira
- Ranking de categorias

### 📱 Módulo de Vendas com Scanner

- **Integração com scanner de código de barras/QRCode**
- Preenchimento automático de produtos
- Cálculo automático de totais
- Histórico de vendas

### 🔧 Módulo de Serviços

- Cadastro de Ordem de Serviço (O.S.)
- Controle de mão de obra e peças
- Data entrada e entrega
- Status de andamento

### 📦 Módulo de Estoque

- Cadastro completo de produtos
- Código de barras e QRCode
- Cálculo automático de lucro
- Busca e filtro avançado

### 👥 Módulo de Clientes

- Cadastro com múltiplos campos
- Integração com WhatsApp
- Histórico de compras
- Busca rápida

### 💰 Módulo de Despesas

- Registro de despesas operacionais
- Descrição e status (Pago/Pendente)
- Relatórios de despesas

### 📑 Relatórios Profissionais

- Demonstrativos de Vendas
- Demonstrativos de Serviços
- Relatório de Estoque
- Relatório de Despesas
- Filtros por data
- Opção de impressão

### 🎨 Interface Moderna

- Design responsivo (Mobile-First)
- Tema claro/escuro automático
- Tailwind CSS
- Micro-animações suaves
- Ícones Font Awesome

---

## 🚀 Iniciando Rápido

### Pré-requisitos

- PHP 7.4+
- MySQL 5.7+
- Apache (recomendado)
- XAMPP (para desenvolvimento local)

### Instalação Rápida (Localhost)

1. **Clone ou extraia os arquivos** em:

    ```
    c:\xampp\htdocs\Cell pdv\public_html
    ```

2. **Crie o banco de dados** chamado `cell_pdv` no phpMyAdmin

3. **Importe o SQL**:
    - Abra `phpMyAdmin` → Selecione `cell_pdv`
    - Vá para aba **SQL**
    - Cole o conteúdo de `db/schema.sql`
    - Clique em **Executar**

4. **Configure o .env**:

    ```php
    DB_HOST=localhost
    DB_USER=root
    DB_PASSWORD=  # deixe vazio ou adicione sua senha
    DB_NAME=cell_pdv
    ```

5. **Acesse**:
    ```
    http://localhost/Cell%20pdv/public_html/
    ```

### Credenciais Padrão

- **Email:** `admin@cellpdv.com`
- **Senha:** `Admin@123`

> ⚠️ Altere a senha assim que acessar!

---

## 📖 Documentação Completa

Para instruções detalhadas de instalação e deploy:

👉 **[Ver INSTALACAO.md](INSTALACAO.md)**

---

## 🛠️ Stack Tecnológico

```
Backend:
├── PHP 7.4+
├── MySQL 5.7+
└── Sessions PHP

Frontend:
├── HTML5
├── Tailwind CSS
├── JavaScript Puro
└── Font Awesome Icons

APIs:
├── RESTful endpoints
├── JSON responses
└── AJAX requests
```

---

## 📁 Estrutura de Pastas

```
public_html/
├── config/              # Configurações (database, constants)
├── auth/                # Autenticação (login, logout, middleware)
├── assets/              # CSS, JS, imagens
├── modules/             # Páginas da aplicação
│   ├── dashboard.php
│   ├── vendas.php
│   ├── servicos.php
│   ├── estoque.php
│   ├── clientes.php
│   ├── despesas.php
│   ├── relatorios.php
│   └── usuarios.php
├── api/                 # Endpoints da API
│   ├── dashboard_api.php
│   └── search_produto.php
├── includes/            # Componentes reutilizáveis
│   ├── header.php
│   ├── sidebar.php
│   └── footer.php
├── db/                  # Scripts SQL
│   └── schema.sql
├── index.php            # Página inicial
├── .env                 # Configurações sensíveis
└── INSTALACAO.md        # Instruções de setup
```

---

## 🔍 Funcionalidade de Scanner

### Como Funciona

1. **Scanner USB** → Simula digitação rápida
2. **Código lido** → Campo recebe o código automaticamente
3. **JavaScript captura** → Valida e busca o produto
4. **API responde** → Retorna dados do produto
5. **Preenchimento automático** → Nome, valor, quantidade

### Uso

- Abra módulo **Vendas** ou **Estoque**
- Clique no campo "Código de Barras / QRCode"
- Escaneie o código (o sistema preenche automaticamente)
- Pressione **Enter** para confirmar
- Dados do produto são carregados

---

## 📊 Banco de Dados

### Tabelas Principais

| Tabela     | Descrição            |
| ---------- | -------------------- |
| `users`    | Usuários do sistema  |
| `clientes` | Cadastro de clientes |
| `estoque`  | Produtos em estoque  |
| `receitas` | Histórico de vendas  |
| `servicos` | Ordens de serviço    |
| `despesas` | Registro de despesas |

Todas com:

- ✅ Índices otimizados
- ✅ Chaves estrangeiras
- ✅ Timestamps automáticos
- ✅ Validação de dados

---

## 🔐 Segurança

### Implementado

- ✅ **XSS Protection** - Sanitização de inputs
- ✅ **SQL Injection Prevention** - Prepared statements
- ✅ **CSRF Protection** - Session tokens
- ✅ **Password Hashing** - Bcrypt
- ✅ **Access Control** - Role-based permissions
- ✅ **HTTPS Ready** - Suporte completo

---

## 💡 Dicas de Uso

### Vendas

1. Selecione o cliente
2. Escaneie ou digite o código do produto
3. Confirme quantidade
4. Clique em "VENDER"

### O.S. (Serviços)

1. Selecione o cliente
2. Preencha dados do aparelho e defeito
3. Defina valores de mão de obra e peças
4. Clique em "EMITIR O.S."

### Estoque

1. Cadastre produtos com código de barras/QRCode
2. O sistema calcula preço final automaticamente
3. Use em Vendas e Serviços

### Relatórios

1. Selecione tipo (Vendas, Serviços, etc.)
2. Defina período
3. Filtre resultados
4. Imprima ou exporte

---

## 🚀 Deploy em Produção

### No seu servidor (Linux/cPanel):

1. Faça upload dos arquivos via FTP/SFTP
2. Crie banco de dados MySQL
3. Importe schema.sql
4. Configure .env com credenciais do servidor
5. Defina permissões (755 pastas, 644 arquivos)
6. Configure SSL/HTTPS
7. Acesse via seu domínio

**Veja [INSTALACAO.md](INSTALACAO.md) para instruções detalhadas**

---

## 📱 Responsividade

- ✅ Desktop (1920px+)
- ✅ Tablet (768px - 1024px)
- ✅ Mobile (320px - 767px)
- ✅ Tema claro/escuro automático
- ✅ Sidebar colapsável em mobile

---

## 🎯 Roadmap Futuro

Melhorias planejadas:

- [ ] Integração com NFC
- [ ] Nota Fiscal eletrônica (NFe)
- [ ] Integração com Conta Corrente
- [ ] Backup automático
- [ ] Aplicativo mobile
- [ ] API REST pública
- [ ] Sincronização entre sucursais

---

## 🐛 Suporte e Troubleshooting

### Problema: Erro de conexão ao banco

**Solução:** Verifique credenciais em `.env` e se MySQL está rodando

### Problema: 404 Not Found

**Solução:** Certifique-se de que mod_rewrite está ativo no Apache

### Problema: Scanner não funciona

**Solução:** Verifique console do navegador (F12) para erros de API

---

## 📄 Licença

Este projeto é propriedade exclusiva do cliente que contratou seu desenvolvimento.

---

## 👨‍💻 Desenvolvido por

**Desenvolvido com ❤️ usando:**

- PHP
- MySQL
- Tailwind CSS
- JavaScript Puro

---

## 📞 Contato & Suporte

Para dúvidas ou problemas, consulte o arquivo [INSTALACAO.md](INSTALACAO.md) ou entre em contato com o desenvolvedor.

---

**Cell PDV v1.0** | Janeiro de 2026 | Pronto para Produção ✅
