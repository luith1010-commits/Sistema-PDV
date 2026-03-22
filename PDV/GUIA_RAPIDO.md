# 📖 Cell PDV - Guia Rápido de Uso

## 🎯 Começando

### 1. Login Inicial

1. Abra seu navegador e acesse:

    ```
    http://localhost/Cell%20pdv/public_html/
    ```

2. Você será redirecionado para login

3. Use as credenciais padrão:

    ```
    Email: admin@cellpdv.com
    Senha: Admin@123
    ```

4. Clique em **Entrar**

---

## 🏠 Dashboard Principal

Após login, você verá:

### 📊 Cards de Informações

- **Total de Vendas** - Vendas do mês atual
- **Total de Serviços** - Serviços realizados
- **Total de Despesas** - Despesas operacionais
- **Balanço Geral** - Resultado financeiro
- **Status da Empresa** - Positiva ou Negativa
- **Ranking de Despesas** - Top 5 maiores gastos

### 📈 Gráfico

Mostra evolução de vendas vs despesas dos últimos 12 meses

---

## 📦 Módulo Estoque

### Adicionar Produto

1. Clique em **Estoque** no menu lateral
2. Clique em **Novo Produto**
3. Preencha os dados:
    - Código de barras (opcional)
    - QRCode (opcional)
    - **Nome do produto** (obrigatório)
    - Modelo
    - **Quantidade** (obrigatório)
    - **Valor fornecedor** (obrigatório)
    - **Lucro em %** (o valor final é calculado automaticamente)
4. Clique em **CADASTRAR**

### Editar/Deletar Produto

1. Na lista de produtos, clique no ícone:
    - 📝 (Editar) - para modificar
    - 🗑️ (Deletar) - para remover

### Buscar Produto

1. Use a barra de busca no topo
2. Busque por nome, código de barras ou QRCode
3. Pressione **Buscar**

---

## 🛒 Módulo Vendas (COM SCANNER)

### Registrar Venda

1. Clique em **Vendas** no menu lateral
2. Clique em **Nova Venda**

### Passo a Passo:

1. **Selecione o Cliente**
    - Clique no dropdown "Cliente"
    - Escolha na lista

2. **Escaneie o Código (Mais Rápido)**
    - Campo "Código de Barras / QRCode" fica com foco automático
    - Coloque seu scanner USB apontado para a tela
    - Escaneie o código do produto
    - **Sistema preencherá automaticamente:**
        - Nome do produto
        - Valor do produto

3. **Ou Digite Manualmente**
    - Preencha o nome do produto
    - Digite o valor unitário

4. **Preencha Quantidade**
    - Defina quantos itens está vendendo
    - Total é calculado automaticamente

5. **Finalize**
    - Clique em **VENDER**
    - Venda será registrada

### Histórico de Vendas

1. Clique em **Vendas** → **Vendas** (lista)
2. Veja todas as vendas registradas
3. Pode cancelar vendas clicando no ícone 🗑️

---

## 🔧 Módulo Serviços (O.S.)

### Emitir Ordem de Serviço

1. Clique em **Serviços** no menu lateral
2. Clique em **Nova O.S.**
3. Preencha os dados:

    **Obrigatórios:**
    - Número O.S. (número único da ordem)
    - Cliente
    - Aparelho (qual equipamento)

    **Complementares:**
    - Endereço
    - Contatos
    - Modelo do aparelho
    - Defeito descrito
    - Valor mão de obra
    - Valor peças
    - Data entrega (quando entregará)

4. Clique em **EMITIR O.S.**

### Dica Automática

- Ao selecionar um cliente, seus dados (endereço, contatos) são preenchidos automaticamente!

### Editar/Cancelar O.S.

1. Na lista, clique:
    - 📝 Editar
    - 🗑️ Cancelar

---

## 👥 Módulo Clientes

### Cadastrar Cliente

1. Clique em **Clientes** no menu lateral
2. Clique em **Novo Cliente**
3. Preencha:
    - **Nome** (obrigatório)
    - **Documento** - CPF ou CNPJ (obrigatório)
    - Endereço
    - Contato 1
    - Contato 2
    - WhatsApp (para enviar mensagens diretas)
    - Email

4. Clique em **CADASTRAR**

### Usar WhatsApp

- Clique no ícone 📱 **WhatsApp** na lista
- Você será redirecionado para iniciar uma conversa

### Buscar Cliente

- Use a barra de busca por nome ou documento

---

## 💰 Módulo Despesas

### Registrar Despesa

1. Clique em **Despesas** no menu lateral
2. Clique em **Nova Despesa**
3. Preencha:
    - **Nome** - Ex: "Aluguel loja" (obrigatório)
    - **Descrição** - Detalhes da despesa
    - **Valor** - Quanto foi gasto (obrigatório)

4. Clique em **CADASTRAR**

### Ver Despesas

- Na lista você vê:
    - ✅ **Pagas** - Despesas já quitadas
    - ⏳ **Pendentes** - Aguardando pagamento

---

## 📊 Relatórios

### Gerar Relatório

1. Clique em **Relatórios** no menu lateral

2. **Selecione o tipo:**
    - Vendas
    - Serviços
    - Estoque
    - Despesas

3. **Defina o período:**
    - Data início
    - Data fim

4. Clique em **FILTRAR**

### Imprimir/Exportar

1. Clique em **IMPRIMIR**
2. Escolha:
    - **Imprimir** - Para impressora física
    - **Salvar como PDF** - Para guardar em arquivo

O relatório inclui:

- Cabeçalho profissional
- Dados completos
- Totalizações
- Data de emissão

---

## 👤 Gestão de Usuários (ADMIN ONLY)

### Criar Novo Usuário

1. Clique em **Usuários** (só aparece se você for admin)
2. Clique em **Novo Usuário**
3. Preencha:
    - **Nome**
    - **Email**
    - **Senha** (mínimo 6 caracteres)
    - **Role** (Permissão)
        - Normal - Acesso limitado
        - Admin - Acesso total

4. Clique em **CADASTRAR**

---

## 🎨 Tema Claro/Escuro

### Trocar Tema

1. No canto superior direito, clique no ícone:
    - 🌙 (Lua) - Para ativar modo escuro
    - ☀️ (Sol) - Para ativar modo claro

A escolha é salva automaticamente!

---

## 🔑 Trocar Senha

1. Clique no seu **nome de usuário** (canto superior direito)
2. Selecione seu perfil (se houver opção)
3. Procure por "Alterar Senha"

> ⚠️ **Importante:** Altere a senha padrão assim que acessar o sistema!

---

## 🔍 Scanner - Como Funciona

### Código de Barras / QRCode

O sistema reconhece automaticamente:

1. **Código de Barras** - Números até 20 caracteres
2. **QRCode** - Texto maior (acima de 20 caracteres)

### Usar Scanner

1. Scanner USB plugado no computador
2. Abra o campo de código (ele fica com foco automático)
3. Aponte o scanner para a tela
4. Escaneie o código
5. **Pronto!** Dados preenchidos automaticamente

### Se Não Tiver Scanner

- Digite o código manualmente no campo
- Pressione Enter
- Sistema busca o produto normalmente

---

## 💡 Dicas Importantes

### Dica 1: Manter Estoque Atualizado

- Atualize quantidade quando novos itens chegam
- Remova itens descontinuados
- Mantenha valores atualizados

### Dica 2: Usar Código de Barras

- Reduz erros na venda
- Torna o processo mais rápido
- Facilita o scanner

### Dica 3: Backups

- Faça backup do banco de dados mensalmente
- Via phpMyAdmin é rápido

### Dica 4: Relatórios Regulares

- Gere relatórios mensais
- Acompanhe a saúde financeira
- Use para decisões estratégicas

### Dica 5: Clientes e Contatos

- Mantenha informações atualizadas
- Use WhatsApp para comunicação rápida
- Documente preferências de clientes

---

## ❓ Troubleshooting Rápido

### "Produto não encontrado no scanner"

✅ **Solução:** Verifique se código está cadastrado no estoque

### "Erro de conexão ao banco"

✅ **Solução:** Verifique MySQL está rodando e .env está correto

### "Não consigo logar"

✅ **Solução:** Verifique email/senha ou chame admin para resetar

### "Dados não estão salvando"

✅ **Solução:** Verifique se há erro na validação (mensagem aparece no topo)

### "Relatório muito lento"

✅ **Solução:** Use período menor de datas

---

## 📞 Suporte

Para dúvidas mais complexas:

1. Consulte [INSTALACAO.md](INSTALACAO.md)
2. Verifique [README.md](README.md)
3. Confira [CHECKLIST.md](CHECKLIST.md)

---

## ⌨️ Atalhos Úteis

| Atalho             | Ação                       |
| ------------------ | -------------------------- |
| `Enter` no scanner | Buscar produto             |
| `Tab` entre campos | Navegar no formulário      |
| `Ctrl + P`         | Imprimir (qualquer página) |
| `F12`              | Abrir console (para debug) |

---

## 📱 Uso em Mobile/Tablet

✅ Sistema é 100% responsivo!

- Use em tablets para vendas presenciais
- Mobile para consultar dados rápidos
- Tela toca-friendly com botões grandes

---

## 🎯 Fluxo Típico de Operação

### Venda Normal

```
1. Cliente chega na loja
   ↓
2. Pesquisa no Estoque (se necessário)
   ↓
3. Vai para Vendas
   ↓
4. Seleciona cliente
   ↓
5. Escaneie/digite código do produto
   ↓
6. Define quantidade
   ↓
7. Clica VENDER
   ↓
8. Venda registrada ✅
```

### Serviço/Manutenção

```
1. Cliente deixa aparelho
   ↓
2. Cria nova O.S.
   ↓
3. Descreve o defeito
   ↓
4. Define valores
   ↓
5. Emite a O.S.
   ↓
6. Quando pronto, edita data entrega
   ↓
7. Marca como finalizada ✅
```

---

## 🚀 Próximos Passos

1. **Experimente tudo** - Crie dados de teste
2. **Faça um backup** - Antes de usar em produção
3. **Customize** - Altere logo/cores conforme necessário
4. **Integre** - Com sua contabilidade/NF
5. **Escale** - Adicione usuários conforme cresce

---

**Aproveite seu Cell PDV! 🎉**

Para mais informações, consulte a documentação completa em [INSTALACAO.md](INSTALACAO.md)
