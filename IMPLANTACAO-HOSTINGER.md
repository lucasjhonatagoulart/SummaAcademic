# Implantação na Hostinger — summaedu.com.br

Guia para colocar o Summa 1.18.1 (com Patrimônio, Setor de TI e Compras) na hospedagem compartilhada da Hostinger (hPanel) e trazer os dados que estão hoje no InfinityFree.

> **Senhas:** você só digita as senhas no hPanel, no FileZilla, no instalador e nos `config.php` do servidor. Não mande senhas por e-mail, chat ou mensagem.

## Visão geral

| Onde | Antes (InfinityFree) | Depois (Hostinger) |
|---|---|---|
| Pasta do site | `/htdocs` | `public_html` |
| Servidor do banco | `sqlXXX.infinityfree.com` | `localhost` |
| Bancos | 3, em contas diferentes | 3, na mesma conta: `u…_summa`, `u…_patrimonio`, `u…_ti` |
| E-mail | SMTP externo (Gmail/Brevo) | caixa do domínio, `smtp.hostinger.com` |
| Endereço | subdomínio gratuito do InfinityFree | `https://summaedu.com.br` |

Pacotes (gerados com `python3 tools/pacote.py`, na pasta `dist/`):

- **`Summa-1.18.1-completo.zip`**: instalação nova ou migração. Extraia **direto dentro de `public_html`**.
- **`Summa-1.18.1-atualizacao.zip`**: para as próximas atualizações. Não tem `install/`, nem `config.php`, nem segredos, nem `uploads`; pode extrair por cima sem medo.

---

## 1. Preparar a hospedagem (hPanel)

1. **Domínio:** em *Sites*, confirme que `summaedu.com.br` é o site principal do plano. Se o domínio foi registrado fora da Hostinger, aponte os servidores DNS para `ns1.dns-parking.com` e `ns2.dns-parking.com` e aguarde a propagação (até 24 h).
2. **PHP:** *Avançado › Configuração do PHP* → versão **8.3** (ou 8.2). Em *Extensões do PHP*, confirme marcadas: `pdo_mysql`, `mbstring`, `zip`, `gd`, `fileinfo`. O instalador confere tudo isso e avisa o que faltar.
3. **SSL:** *Segurança › SSL* → instale o SSL grátis para `summaedu.com.br` e ligue **Forçar HTTPS**. O `.htaccess` do Summa também redireciona para `https://` e tira o `www`.
4. **Bancos de dados:** *Bancos de dados › Gerenciamento* → crie três bancos, cada um com seu usuário e senha forte (guarde no seu gerenciador de senhas):

   | Para | Nome sugerido (a Hostinger põe o prefixo `u123456789_`) |
   |---|---|
   | Summa | `summa` |
   | Patrimônio | `patrimonio` |
   | Setor de TI | `ti` |

   Não use o mesmo banco para mais de um sistema: as tabelas de Patrimônio e TI têm nomes que colidiriam com as do Summa.
5. **Limpar a pasta:** no *Gerenciador de arquivos*, apague o `default.php` (ou `index.html`) de boas-vindas da Hostinger dentro de `public_html`.

## 2. Caminho A — migrar do InfinityFree (mantém todos os dados)

### 2.1 Fazer a cópia no InfinityFree
1. **Congele o uso:** avise a equipe e escolha um horário sem movimento. O que for lançado no sistema antigo depois da cópia não vem junto.
2. **Bancos:** em cada conta, *MySQL Databases › phpMyAdmin* → selecione o banco → **Exportar** → *Rápido*, formato *SQL* → Executar. São três arquivos:
   - Summa: o banco `if0_…` usado no `htdocs/config.php`;
   - Patrimônio: o banco do `patrimonio/config.php` (pode estar em outra conta);
   - Setor de TI: o banco do `ti/config.php`.
3. **Arquivos (FileZilla, servidor antigo):** baixe para uma pasta do seu computador:
   - `htdocs/uploads/` (fotos, logos e imagens enviadas) — a pasta inteira;
   - `htdocs/app/patrimonio.secret.php`;
   - `htdocs/patrimonio/app/summa.secret.php`;
   - `htdocs/ti/summa.secret.php`;
   - os três `config.php`: `htdocs/config.php`, `htdocs/patrimonio/config.php` e `htdocs/ti/config.php` (os dados do banco vão mudar, mas eles guardam o segredo do Patrimônio quando ele não está num `.secret.php`);
   - `htdocs/patrimonio/entradas-compras/*.json`, se houver (entradas de Compras ainda não importadas pelo Patrimônio).

   Os `.secret.php` mantêm o login único entre Summa, Patrimônio e TI. Se o `htdocs/config.php` antigo tiver a linha `'patrimonio_sso_secret' => '…'`, o segredo do Patrimônio está ali: veja o passo 2.4. O segredo do TI, se faltar, o Summa gera de novo (passo 2.6).

### 2.2 Importar os bancos na Hostinger
Em *Bancos de dados › phpMyAdmin*, entre em cada banco novo → **Importar** → escolha o `.sql` correspondente → Importar.

- Se aparecer **`Unknown collation: 'utf8mb4_0900_ai_ci'`**, abra o `.sql` num editor de texto, substitua `utf8mb4_0900_ai_ci` por `utf8mb4_unicode_ci` em todo o arquivo e importe de novo.
- Se o arquivo passar do limite de envio do phpMyAdmin, compacte em `.zip` antes (o phpMyAdmin aceita) ou use *Bancos de dados › Importar banco*.

### 2.3 Enviar o sistema
1. *Gerenciador de arquivos* → `public_html` → **Enviar** `Summa-1.18.1-completo.zip` → clique com o botão direito → **Extrair** para `public_html` (a própria pasta, não uma subpasta).
2. Confira que ficou `public_html/index.php` (e não `public_html/Summa…/index.php`). Apague o `.zip` depois.
3. Envie a pasta `uploads/` baixada do InfinityFree para dentro de `public_html/uploads/` (por FileZilla ou zip + Extrair). Mantenha o `uploads/.htaccess` do pacote.
4. Envie os três `.secret.php` para os mesmos lugares de antes: `public_html/app/`, `public_html/patrimonio/app/` e `public_html/ti/`.
5. Se havia `.json` em `entradas-compras`, coloque-os em `public_html/patrimonio/entradas-compras/`.

### 2.4 Ligar o Summa ao banco importado
Abra `https://summaedu.com.br/install/`. Preencha:
- Servidor: `localhost`; Nome do banco e Usuário: os do banco **Summa** (`u…_summa`); Senha: a que você criou.
- Os campos de instituição e administrador podem ficar como estão: o instalador percebe que o banco já tem usuários, **não cria nem apaga nada** e só grava o `config.php`.

A mensagem esperada é **“Banco existente conectado”**. Em seguida, **apague a pasta `public_html/install/`**.

O `config.php` novo só tem os dados do banco. Se o segredo do Patrimônio estava no `config.php` antigo (e não em `app/patrimonio.secret.php`), crie no Gerenciador de arquivos o arquivo `public_html/app/patrimonio.secret.php` com:

```php
<?php
return ['patrimonio_sso_secret' => 'O_MESMO_SEGREDO_DO_CONFIG_ANTIGO', 'patrimonio_url' => 'patrimonio/'];
```

### 2.5 Configurar Patrimônio e Setor de TI
No *Gerenciador de arquivos*:
1. Em `public_html/patrimonio/`, copie `config.example.php` para `config.php` (ou use o `config.php` antigo) e ajuste: `db_host` = `localhost`, `db_name`/`db_user` = os do banco `u…_patrimonio`, `db_pass` = a senha. Se o config antigo tinha o bloco `summa`, mantenha-o igual.
2. Em `public_html/ti/`, faça o mesmo com o banco `u…_ti`.

### 2.6 Ajustes no Summa (entre como administrador)
1. *Painel de controle › Instituição e e-mail › E-mail*:
   - **Endereço do sistema:** `https://summaedu.com.br` (o sistema avisa em amarelo se ainda estiver o endereço antigo).
   - **SMTP:** crie antes, em hPanel › *E-mails*, uma caixa como `nao-responda@summaedu.com.br`. Depois: servidor `smtp.hostinger.com`, porta `465`, segurança `SSL`, usuário = o endereço completo, senha = a da caixa, remetente = o mesmo endereço.
   - Clique em **Enviar e-mail de teste para mim**.
2. *Painel de controle › Módulos*: confira que o Setor de TI aparece como incluído. Se faltar o `ti/summa.secret.php`, use **Ler manifesto e incluir** com a pasta `ti` e o Summa gera um segredo novo. O Patrimônio não passa por essa tela: ele usa o segredo do passo 2.4 (detalhes em `LEIA-ME-INTEGRACAO.md`).

### 2.7 Desligar o antigo
Depois de conferir tudo (seção 4), deixe o site do InfinityFree fora do ar ou com um aviso apontando para `summaedu.com.br`, para ninguém continuar lançando dados lá. Guarde os três `.sql` exportados como cópia de segurança.

## 3. Caminho B — instalação nova (sem dados antigos)

1. Faça a seção 1.
2. Extraia `Summa-1.18.1-completo.zip` em `public_html` (como em 2.3, itens 1–2).
3. Abra `https://summaedu.com.br/install/`, preencha o banco `u…_summa`, a instituição e o administrador. “Carregar dados de exemplo” vem **desmarcado**; marque só se quiser um ambiente de demonstração. Clique em **Instalar** e apague `install/` em seguida.
4. **Setor de TI:** no phpMyAdmin, importe `install/ti-schema.sql` (baixe-o antes de apagar `install/`) no banco `u…_ti` e preencha `ti/config.php`. **Patrimônio:** preencha `patrimonio/config.php` e abra `https://summaedu.com.br/patrimonio/install.php`.
5. Integração: para o **TI**, em *Painel de controle › Módulos*, inclua a pasta `ti`. Para o **Patrimônio**, crie o segredo compartilhado conforme `LEIA-ME-INTEGRACAO.md` (seção “Crie o segredo compartilhado”).
6. Faça o passo 2.6 (e-mail e endereço).

## 4. Conferência final

- [ ] `http://summaedu.com.br` e `https://www.summaedu.com.br` vão para `https://summaedu.com.br` com cadeado.
- [ ] Entrar com um usuário de cada perfil (secretaria, diretoria, financeiro, professor, aluno).
- [ ] Fotos de alunos e a logo da instituição aparecem (pasta `uploads` copiada).
- [ ] Workspace mostra os cards; **Abrir módulo** em Patrimônio e Setor de TI entra sem pedir senha.
- [ ] Uma solicitação de Compras recebida chega ao Patrimônio.
- [ ] E-mail de teste chega (veja também a caixa de spam).
- [ ] `https://summaedu.com.br/install/` dá erro 404 (pasta apagada).
- [ ] `https://summaedu.com.br/config.php` e `https://summaedu.com.br/app/` dão 403 (bloqueados).
- [ ] Planilha .xlsx do Financeiro baixa normalmente.

## 5. Próximas atualizações

1. Faça uma cópia antes: hPanel › *Arquivos › Backups* (ou exporte o banco pelo phpMyAdmin).
2. Envie `Summa-<versão>-atualizacao.zip` para `public_html` e **Extrair** por cima, aceitando substituir.
3. Abra o sistema uma vez como administrador: o banco se atualiza sozinho no primeiro acesso.

O pacote de atualização nunca traz `config.php`, `.secret.php`, `uploads` nem `install/`, então não apaga configurações nem dados.

## 6. Problemas comuns

| Sintoma | O que fazer |
|---|---|
| Página “Falta ajustar a hospedagem” no instalador | Ajuste a versão do PHP e as extensões indicadas (seção 1, passo 2). |
| “Não foi possível instalar: Access denied” | Usuário ou senha do banco errados, ou o usuário não está ligado ao banco. Confira em *Bancos de dados › Gerenciamento*. |
| Instalador mostra o conteúdo do `config.php` em vez de gravar | Crie `public_html/config.php` no Gerenciador de arquivos e cole o conteúdo mostrado. |
| Erro 500 logo depois de extrair | Apague o `.htaccess` antigo da Hostinger se tiver ficado duplicado e confira que o `index.php` está direto em `public_html`. |
| “assinatura inválida” ao abrir Patrimônio ou TI | O segredo não é o mesmo dos dois lados. TI: inclua o módulo de novo em *Painel de controle › Módulos*. Patrimônio: confira `app/patrimonio.secret.php` e o bloco `summa` (ou `patrimonio/app/summa.secret.php`). |
| “O módulo Patrimônio ainda não foi configurado” | Falta `app/patrimonio.secret.php` (passo 2.4). |
| “Banco de dados indisponível” no TI ou Patrimônio | `db_host` ainda está com o endereço do InfinityFree; troque por `localhost`. |
| Links dos e-mails apontam para o site antigo | Corrija o **Endereço do sistema** (passo 2.6). |
| E-mail não chega | Teste a porta `587` com `TLS`. Em hPanel › *E-mails*, confira se os registros SPF/DKIM do domínio estão ativos. |
