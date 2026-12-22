# git.local

**Um painel local, em português, para acompanhar seu trabalho no GitHub.**

Quais pull requests esperam sua revisão? Algum teste falhou? Quais issues estão com você? O git.local reúne essas respostas em uma tela, mesmo quando o trabalho está espalhado por várias organizações. Você usa a conta ativa do GitHub CLI (`gh`) e pode abrir um projeto, revisar mudanças e responder à equipe sem clonar o repositório.

![Visão geral do git.local com calendário de contribuições, repositórios recentes, revisões pendentes e issues](docs/visao-geral.png)

_Exemplo com dados fictícios. A conta tem seis repositórios e três pull requests abertos na fila pessoal. Dois deles aguardam revisão._

## Como o painel exibe os dados

Ao abrir a página, o servidor local consulta a credencial ativa do `gh` para `github.com`. Ele usa a API GraphQL do GitHub para buscar em paralelo o perfil e a fila de pendências. A interface organiza os resultados no navegador. Ao abrir um repositório, um PR ou uma issue, o servidor busca os detalhes pela API REST.

| Seção             | O que aparece                                                                                                                                                                                                                  |
| ----------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| **Contribuições** | Cada quadrado representa um dia do calendário do GitHub. O total soma os últimos 365 dias disponíveis. Quanto mais forte o laranja, mais contribuições. Passe o cursor para ver o número ou clique para abrir o dia no GitHub. |
| **Repositórios**  | Projetos pessoais, de organizações e de outras contas em que você colabora, ordenados pelo último push. Você pode filtrar por linguagem, visibilidade, favoritos ou arquivados e ordenar por nome.                             |
| **Pull requests** | PRs abertos que pedem sua revisão ou que você criou. A aba **Para revisar** abre primeiro na visão geral. O ícone ao lado de cada PR indica o resultado agregado das verificações do último commit, quando disponível.         |
| **Issues**        | Issues abertas atribuídas a você ou criadas por você, em ordem de atualização.                                                                                                                                                 |
| **Actions**       | Escolha um repositório para ver as execuções dos workflows. Os logs abrem no GitHub.                                                                                                                                           |
| **Sino**          | Revisões solicitadas, issues atribuídas e PRs com verificações em falha. Marcar como lidas afeta apenas o painel local.                                                                                                        |

### Como ler os contadores

Na imagem, **Para mim** tem duas issues e **Criadas por mim** também tem duas. O total é **três** porque a issue `mapa-aberto #15` pertence aos dois grupos. O painel identifica cada item pelo repositório e pelo número e o conta uma vez no total.

- A visão geral mostra até **cinco linhas por lista**. O contador do cartão considera todos os itens carregados para o proprietário selecionado, inclusive os de outras abas.
- A fila pessoal busca até **50 itens abertos por filtro**, começando pelos atualizados mais recentemente. Para consultar outros itens, abra o repositório e navegue pelas páginas de PRs ou issues, inclusive os fechados.
- **Todas as contas** reúne os proprietários dos projetos acessíveis pelo login atual. Selecionar uma organização filtra as listas e oculta o calendário pessoal. O login continua o mesmo.
- A busca rápida (`⌘ K` ou `Ctrl K`) percorre os dados já carregados e os comandos do painel. Pressione `?` para ver os outros atalhos.

### Atualização e armazenamento

Use **Atualizar GitHub** para buscar mudanças feitas fora do painel. Após uma ação confirmada pelo GitHub, o git.local atualiza a visão geral e a fila. A verificação a cada 20 segundos com a aba visível, ou ao voltar a ela, confere apenas se a sessão do `gh` continua ativa.

O PostgreSQL guarda os favoritos, a preferência de exibição do calendário e o horário da última leitura dos alertas por ID de usuário do GitHub. Favoritar um projeto aqui não adiciona uma estrela no GitHub. O painel consulta arquivos, PRs e comentários sob demanda, sem replicá-los no banco. A prévia de arquivos aceita texto UTF-8 com menos de 500 KB.

## Como rodar

Você precisa de PHP 8.4.1 ou superior com `pdo_pgsql`, Composer, Node.js 22 (a partir de 22.18) ou 24 (a partir de 24.11) com npm, PostgreSQL e GitHub CLI. Execute o PHP e o `gh` com o mesmo usuário do sistema.

### 1. Prepare o projeto e a conta

```sh
git clone https://github.com/bellinivitor/git.local.git
cd git.local
cp .env.example .env
gh auth status --hostname github.com --active
```

Se ainda não estiver conectado, execute `gh auth login --hostname github.com`. Para acessar projetos privados, confira as permissões da conta e o SSO da organização.

### 2. Configure o PostgreSQL

```sh
createdb -h 127.0.0.1 -U postgres git_local
```

Ajuste `DB_USERNAME` e `DB_PASSWORD` no `.env` conforme sua instalação. Se usar outro nome de banco, ajuste também `DB_DATABASE`.

### 3. Instale as dependências e inicie o servidor

```sh
composer install
php artisan key:generate
php artisan migrate
npm ci
npm run build
php artisan serve --host=127.0.0.1 --port=8000
```

Abra [http://localhost:8000](http://localhost:8000). O endereço no navegador deve coincidir com `APP_URL`, incluindo protocolo, domínio e porta. Se preferir o Laravel Herd, configure `APP_URL` com a URL local fornecida pelo Herd e dispense o comando `php artisan serve`.

## Conta e permissões

> **Use o git.local somente na sua máquina.** O painel não tem login próprio. Quem tiver acesso à sessão local poderá agir com as permissões do seu GitHub CLI. Mantenha `APP_ENV=local` e `APP_DEBUG=false` e evite expor o servidor na rede ou por túneis.

- **Credenciais.** O token fica na memória do servidor durante a requisição. O navegador recebe um identificador de sessão. Não coloque tokens no `.env`. Se o PHP não encontrar o `gh`, configure `GIT_LOCAL_GH_BINARY` e, se necessário, `GIT_LOCAL_GH_CONFIG_DIR`.
- **Troca de conta.** Execute `gh auth switch -h github.com` e recarregue a página. Ao detectar a troca, o painel descarta os dados e as confirmações da sessão anterior.
- **Ações no GitHub.** Confira a conta e o destino antes de confirmar. Criar repositórios, PRs e issues, comentar, aprovar, fazer merge, fechar, reabrir ou reexecutar workflows altera o GitHub. Aprovação e merge dependem do commit revisado. Se o PR mudar, revise a nova versão. O merge usa um commit de merge e respeita as regras do repositório.

## Desenvolvimento

O projeto usa Laravel 13, Inertia, Vue 3 e TypeScript. Para editar a interface, rode `npm run dev` em outro terminal. Execute `composer ci:check` para verificar formatação, tipos, análise estática e testes. A suíte usa SQLite em memória (`pdo_sqlite`), um cliente `gh` de teste e respostas simuladas da API.

As [consultas do painel](app/GitHub/Dashboard.php), a [montagem da fila](resources/js/branch.ts) e os [componentes da interface](resources/js/components) mostram como os dados chegam à tela.
