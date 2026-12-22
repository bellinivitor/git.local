# git.local

**Um painel local, em português, para acompanhar seu trabalho no GitHub.**

Quais pull requests esperam sua revisão? Algum teste falhou? Quais issues estão com você? O git.local reúne essas respostas em uma tela, mesmo quando o trabalho está espalhado por várias organizações. Você usa a conta ativa do GitHub CLI (`gh`) e pode abrir um projeto, revisar mudanças e responder à equipe sem clonar o repositório.

![Visão geral do git.local com calendário de contribuições, repositórios recentes, revisões pendentes e issues](docs/visao-geral.png)

_Exemplo com dados fictícios. A conta tem seis repositórios e três pull requests abertos na fila pessoal. Dois deles aguardam revisão._

## Como o painel exibe os dados

Ao abrir a página, o servidor local consulta a credencial ativa do `gh` para `github.com`. Ele verifica o cache local e, quando necessário, consulta o perfil e a fila de pendências em paralelo pela API GraphQL do GitHub. O menu e os filtros aparecem desde o início. Enquanto chegam as respostas, só as áreas que aguardam dados exibem espaços reservados (skeletons). A interface organiza os resultados no navegador. Ao abrir um repositório, um PR ou uma issue, o servidor busca os detalhes pela API REST.

| Seção             | O que aparece                                                                                                                                                                                                                                                                                                               |
| ----------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Contribuições** | Cada quadrado representa um dia do calendário do GitHub. O total soma o período selecionado, de 30 dias, 90 dias ou um ano. As setas percorrem períodos anteriores dentro dos 365 dias disponíveis. Quanto mais forte o violeta, mais contribuições. Passe o cursor para ver o número ou clique para abrir o dia no GitHub. |
| **Repositórios**  | Projetos pessoais, de organizações e de outras contas em que você colabora, ordenados pelo último push. Você pode filtrar por linguagem, visibilidade, favoritos ou arquivados e ordenar por nome.                                                                                                                          |
| **Pull requests** | PRs abertos que pedem sua revisão ou que você criou. A aba **Para revisar** abre primeiro na visão geral. O ícone ao lado de cada PR indica o resultado agregado das verificações do último commit, quando disponível.                                                                                                      |
| **Issues**        | Issues abertas atribuídas a você ou criadas por você, em ordem de atualização.                                                                                                                                                                                                                                              |
| **Actions**       | Escolha um repositório para ver as execuções dos workflows. Os logs abrem no GitHub.                                                                                                                                                                                                                                        |
| **Packages**      | Selecione uma organização e um registro. Cada pacote mostra a visibilidade, a última atualização e o repositório associado, quando disponível. Clique no nome para abrir o pacote no GitHub.                                                                                                                                |
| **Sino**          | Revisões solicitadas, issues atribuídas e PRs com verificações em falha. Marcar como lidas afeta apenas o painel local.                                                                                                                                                                                                     |

Na visão geral, o botão **+** abre o menu de criação. As etiquetas **privados** e **públicos** filtram os repositórios. Use as setas de **Recentes** para alternar entre projetos e clique no nome para abrir um deles. Cada projeto recebe uma das quatro ilustrações com base no ID do repositório no GitHub. A capa se repete no cabeçalho do projeto e permanece a mesma se você mudar o nome dele. A seta para baixo sobre a ilustração leva às listas.

### Como ler os contadores

Na imagem, **Para mim** tem duas issues e **Criadas por mim** também tem duas. O total é **três** porque a issue `mapa-aberto #15` pertence aos dois grupos. O painel identifica cada item pelo repositório e pelo número e o conta uma vez no total.

- A visão geral mostra até **cinco linhas por lista**. O contador do cartão considera todos os itens carregados para o proprietário selecionado, inclusive os de outras abas.
- A fila pessoal busca até **50 itens abertos por filtro**, começando pelos atualizados mais recentemente. Para consultar outros itens, abra o repositório e navegue pelas páginas de PRs ou issues, inclusive os fechados.
- **Todas as contas** reúne os proprietários dos projetos acessíveis pelo login atual. Selecionar uma organização filtra as listas e troca o calendário pessoal pelas linguagens mais usadas nos repositórios dessa organização. O login continua o mesmo.
- A busca rápida (`⌘ K` ou `Ctrl K`) percorre os dados já carregados e os comandos do painel. Pressione `?` para ver os outros atalhos.

### Links personalizados

Na lista de repositórios, clique no ícone de corrente ao lado da estrela. Você também pode abrir o projeto e escolher **Adicionar link**. Dê um nome ao atalho, como **Campanha**, cole a URL completa e clique em **Salvar links**. Na página do projeto, use **Editar links** para alterar a lista ou remover um atalho.

Cada repositório aceita até 12 links HTTP ou HTTPS. O primeiro aparece na lista quando há espaço. Todos ficam disponíveis na página do repositório. O PostgreSQL guarda esses links por ID da conta e do projeto, junto com os favoritos e as preferências locais. Os links permanecem neste computador e não são enviados ao GitHub. Evite URLs que contenham segredos.

### Atualização e armazenamento

O Laravel guarda os resultados criptografados por sessão do GitHub CLI no armazenamento configurado em `CACHE_STORE` (por padrão, o banco local). A próxima abertura pode reutilizar cada resultado durante o intervalo abaixo.

| Dados                                                    | Validade                                  |
| -------------------------------------------------------- | ----------------------------------------- |
| Perfil, organizações, repositórios e calendário          | 5 minutos                                 |
| Fila pessoal de PRs e issues                             | 1 minuto                                  |
| Packages por organização, registro e página              | 5 minutos                                 |
| Arquivos, comentários, checks e detalhes de PRs e issues | Consulta sob demanda, sem cache do painel |

Use **Atualizar GitHub** para ignorar o cache do painel e atualizar a seção aberta. Após uma alteração confirmada no GitHub, o git.local invalida os dados do perfil e da fila. A verificação a cada 20 segundos com a aba visível, ou ao voltar a ela, confere a sessão do `gh`. As preferências e os links são lidos separadamente, mesmo quando o perfil vem do cache.

A prévia de arquivos aceita texto UTF-8 com menos de 500 KB. A exibição do calendário e o horário da última leitura dos alertas são preferências locais. Favoritar um projeto aqui não adiciona uma estrela no GitHub.

## Como rodar

Se já tiver uma instalação, execute `php artisan migrate` para criar a tabela de links e `npm run build` para atualizar a interface.

Você precisa de PHP 8.4.1 ou superior com `pdo_pgsql`, Composer, Node.js 22 (a partir de 22.18) ou 24 (a partir de 24.11) com npm, PostgreSQL e GitHub CLI. Execute o PHP e o `gh` com o mesmo usuário do sistema.

### 1. Prepare o projeto e a conta

```sh
git clone https://github.com/bellinivitor/git.local.git
cd git.local
cp .env.example .env
gh auth status --hostname github.com --active
```

Se ainda não estiver conectado, [instale o GitHub CLI](https://cli.github.com/) e execute [`gh auth login -h github.com --web`](https://cli.github.com/manual/gh_auth_login). Conclua a autorização no navegador. Confira o login ativo com `gh auth status -h github.com --active`. O painel usa essa identidade mesmo que outra conta esteja aberta no navegador.

#### Organizações e GitHub Packages

1. No painel, abra **Configurações → Integração com GitHub** para rever as instruções. Se sua organização usa SSO, entre nela pelo navegador e confira se o GitHub CLI está autorizado.
2. Para consultar pacotes, verifique o escopo [`read:packages`](https://docs.github.com/en/rest/packages/packages#list-packages-for-an-organization). Se necessário, [atualize as permissões do CLI](https://cli.github.com/manual/gh_auth_refresh) e autorize o acesso no navegador.

    ```sh
    gh auth refresh -h github.com -s read:org,read:packages
    ```

3. Recarregue a página, abra **Packages** e escolha a organização e o registro (Container, npm, Maven/Gradle, NuGet, RubyGems ou Docker legado). A busca filtra as páginas já carregadas. Uma lista vazia em Container não diz nada sobre os outros registros. O painel consulta apenas pacotes visíveis para a conta.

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

### Criar um token para outra ferramenta

Abra a [página Tokens](docs/tokens.png) no menu lateral ou escolha **+ → Novo token**. O git.local monta um [link para o formulário oficial do GitHub](https://docs.github.com/en/authentication/keeping-your-account-and-data-secure/managing-your-personal-access-tokens#pre-filling-fine-grained-personal-access-token-details-using-url-parameters). O painel continua usando a conta do `gh` e não recebe o token criado.

| Tarefa                                        | Permissões preenchidas                                 |
| --------------------------------------------- | ------------------------------------------------------ |
| Só leitura                                    | Código em leitura                                      |
| Editar código                                 | Código em leitura e escrita                            |
| Criar e revisar PRs entre branches existentes | Código em leitura e pull requests em leitura e escrita |
| Do push ao merge                              | Código e pull requests em leitura e escrita            |
| Gerenciar issues                              | Issues em leitura e escrita                            |
| Consultar Actions                             | Actions em leitura                                     |

1. Escolha a tarefa, a conta ou organização proprietária e a validade. O padrão é **Só leitura** por **30 dias**. Use um nome descritivo, sem segredos, pois ele fará parte do link.
2. Clique em **Continuar no GitHub** e confira a conta aberta no navegador. Em **Repository access**, escolha **Only select repositories** e marque os projetos necessários. O GitHub inclui leitura dos metadados e pode exigir aprovação da organização.
3. Confira as permissões e clique em **Generate token**. Guarde o valor em um gerenciador de segredos. Use **Gerenciar tokens** para revisar ou revogar acessos no GitHub.

A permissão de escrita em `Contents` também pode permitir [merge de um PR](https://docs.github.com/en/rest/pulls/pulls#merge-a-pull-request). As regras do repositório continuam valendo. Os seis modelos prontos não pedem administração nem edição de workflows. Tokens de acesso refinado têm [limitações](https://docs.github.com/en/authentication/keeping-your-account-and-data-secure/managing-your-personal-access-tokens#fine-grained-personal-access-tokens-limitations), inclusive para Packages e colaboradores externos.

#### Permissões personalizadas

Em **Tokens → Personalizado**, comece sem permissões extras ou escolha um dos modelos em **Preencher com**. Selecione a conta ou organização proprietária e procure pelo nome em português ou inglês. O painel lista as [permissões aceitas pelo formulário do GitHub](https://docs.github.com/en/authentication/keeping-your-account-and-data-secure/managing-your-personal-access-tokens#permissions) para o proprietário escolhido. A leitura de metadados é automática.

Use **Ativas** para conferir a seleção e **Sem acesso** para retirar uma permissão. Ao trocar de proprietário, o painel mantém apenas as permissões de repositório. O formulário personalizado permite informar uma descrição e escolher entre 1 e 366 dias ou uma validade sem expiração, sujeita à política da organização. Prefira o menor prazo necessário. O nome e a descrição seguem no link, então evite incluir segredos.

## Desenvolvimento

O projeto usa Laravel 13, Inertia, Vue 3 e TypeScript. Para editar a interface, rode `npm run dev` em outro terminal. Execute `composer ci:check` para verificar formatação, tipos, análise estática e testes. A suíte usa SQLite em memória (`pdo_sqlite`), um cliente `gh` de teste e respostas simuladas da API.

As [consultas do painel](app/GitHub/Dashboard.php), a [montagem da fila](resources/js/branch.ts) e os [componentes da interface](resources/js/components) mostram como os dados chegam à tela.
