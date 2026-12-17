# Branch

Painel local para trabalhar no GitHub com a conta ativa do GitHub CLI. Laravel 13, Vue 3, Inertia e PostgreSQL. Interface em português.

## Instalação

Use PHP 8.4 ou superior com pdo_pgsql, Composer, Node.js 22.13+ e npm, PostgreSQL e GitHub CLI. Instale o gh para o mesmo usuário que executa o PHP. No macOS, o Herd pode servir a aplicação com HTTPS.

1. Faça login no GitHub CLI e confira a conta.

    ```sh
    gh auth login --hostname github.com
    gh auth status --hostname github.com --active
    ```

2. Crie um banco PostgreSQL vazio e copie a configuração.

    ```sh
    createdb -h 127.0.0.1 -U postgres branch
    cp .env.example .env
    ```

3. Ajuste DB_USERNAME, DB_PASSWORD e APP_URL no arquivo .env. O endereço deve coincidir exatamente com o usado pelo navegador, incluindo esquema e porta. Mantenha APP_ENV=local e APP_DEBUG=false.

4. Instale e compile.

    ```sh
    composer install
    php artisan key:generate
    php artisan migrate
    npm ci
    npm run build
    ```

5. Com Herd, rode `herd link branch --secure --update-env` e abra [branch.test](https://branch.test). Sem Herd, mantenha APP_URL=http://localhost:8000, rode `php artisan serve --host=127.0.0.1` e abra [localhost](http://localhost:8000). Para editar o frontend, rode `npm run dev`.

## Conta e segurança

Cada pessoa executa sua própria cópia local. Não exponha o processo na rede, em túneis ou como um serviço multiusuário. Qualquer pessoa com acesso à sessão local pode usar as permissões da conta do gh. Não há login ou cadastro Laravel. O middleware exige loopback e o endereço configurado. A aplicação suporta github.com.

O PHP consulta a credencial selecionada pelo gh, sem usar variáveis de token de CI, ler o e-mail do Git ou trocar de conta. A credencial fica na memória da requisição. O navegador recebe um identificador opaco da sessão. Não salve tokens no .env. Se necessário, ajuste BRANCH_GH_BINARY e BRANCH_GH_CONFIG_DIR para o executável e o diretório de configuração locais.

Para mudar de conta, execute `gh auth switch -h github.com` e atualize a página. A aplicação verifica a identidade ao voltar à aba, periodicamente e nas requisições. Uma troca invalida a aba anterior, inclusive as confirmações em andamento. O Branch verifica o autor antes de escrever e usa a mesma credencial durante cada operação. A aprovação e o merge são vinculados ao SHA revisado.

Favoritos, visibilidade do mapa e última leitura ficam no Postgres por ID do GitHub. O Branch não replica arquivos, PRs, comentários nem credenciais no banco. A lista de repositórios inclui projetos pessoais, organizações e colaborações que o GitHub disponibiliza para a conta. Para repositórios privados, verifique as permissões e o SSO da organização.

## Uso

- Use ⌘K ou Ctrl K para abrir a busca. A tecla ? mostra os atalhos.
- A fila inicial reúne até 50 itens por filtro de autoria, atribuição ou revisão. Cada repositório tem listas próprias com paginação. A API de conteúdo limita a visualização de diretórios e o Branch exibe prévias de texto UTF-8 abaixo de 500 KB.
- Criar, comentar, aprovar, fazer merge, fechar, reabrir e reexecutar um workflow são ações reais após a confirmação. Verifique a conta e o destino. A estratégia de merge cria um commit e depende das regras do repositório.
- O sino agrega pendências locais calculadas na fila. A marcação como lida é exclusiva do Branch. Os logs de execução abrem no GitHub.

## Testes

Rode `composer ci:check` com as dependências instaladas. A suíte usa SQLite em memória, um cliente gh de teste e respostas HTTP simuladas. Requisições externas inesperadas falham.
