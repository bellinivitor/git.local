type Access = Partial<
    Record<
        'contents' | 'pull_requests' | 'issues' | 'actions',
        'read' | 'write'
    >
>;
type Template = {
    title: string;
    description: string;
    note: string;
    access: Access;
};

export const templates = {
    read: {
        title: 'Só leitura',
        description: 'Clonar, baixar e ler o código e o histórico de commits.',
        note: 'Você pode baixar o código, sem enviar alterações ou aprovar PRs.',
        access: { contents: 'read' },
    },
    push: {
        title: 'Editar código',
        description:
            'Criar branches, alterar arquivos e enviar commits com push.',
        note: 'A escrita em Contents também permite merge se as regras do repositório autorizarem.',
        access: { contents: 'write' },
    },
    review: {
        title: 'Criar e revisar PRs',
        description:
            'Abrir PRs entre branches existentes, comentar, aprovar e pedir mudanças.',
        note: 'A escrita vale para os PRs. Para enviar commits ou fazer merge, escolha “Do push ao merge”.',
        access: { contents: 'read', pull_requests: 'write' },
    },
    develop: {
        title: 'Do push ao merge',
        description:
            'Enviar commits, abrir e revisar PRs e fazer merge quando permitido.',
        note: 'As proteções de branch continuam valendo. Este modelo não permite editar arquivos de workflow.',
        access: { contents: 'write', pull_requests: 'write' },
    },
    issues: {
        title: 'Gerenciar issues',
        description: 'Criar, comentar, editar, fechar e reabrir issues.',
        note: 'O token pode alterar issues sem receber acesso ao código privado.',
        access: { issues: 'write' },
    },
    actions: {
        title: 'Consultar Actions',
        description:
            'Ver execuções de workflows e baixar os logs, sem reexecutar tarefas.',
        note: 'Os logs podem conter informações do projeto. Este modelo não permite disparar workflows.',
        access: { actions: 'read' },
    },
} as const satisfies Record<string, Template>;

export type Preset = keyof typeof templates;
export const lifetimes = [7, 30, 60, 90] as const;
export const tokenSettings =
    'https://github.com/settings/personal-access-tokens';

export function tokenLink(
    preset: Preset,
    owner: string,
    days: (typeof lifetimes)[number],
    name: string,
) {
    const template = templates[preset];
    const url = new URL(tokenSettings + '/new');
    url.search = new URLSearchParams({
        name: name.trim() || 'git.local - ' + template.title,
        description: template.description,
        target_name: owner,
        expires_in: String(days),
        ...template.access,
    }).toString();
    return url.href;
}

// https://docs.github.com/en/authentication/keeping-your-account-and-data-secure/managing-your-personal-access-tokens#permissions
export type Scope = 'account' | 'organization' | 'repository';
export type Level = 'read' | 'write' | 'admin';
export type Selection = Partial<Record<string, Level>>;
export type Permission = {
    key: string;
    scope: Scope;
    label: string;
    github: string;
    levels: readonly Level[];
};
const readWrite = ['read', 'write'] as const;
const allLevels = [...readWrite, 'admin'] as const;

function group(
    scope: Scope,
    rows: [string, string, string, (readonly Level[])?][],
): Permission[] {
    return rows.map(([key, label, github, levels = readWrite]) => ({
        key,
        label,
        github,
        levels,
        scope,
    }));
}
export const catalog = [
    ...group('repository', [
        ['contents', 'Código (Contents)', 'Contents'],
        ['pull_requests', 'Pull requests', 'Pull requests'],
        ['issues', 'Issues', 'Issues'],
        ['actions', 'Actions', 'Actions'],
        ['workflows', 'Arquivos de workflow', 'Workflows', ['write']],
        ['administration', 'Administração do repositório', 'Administration'],
        ['artifact_metadata', 'Metadados dos artefatos', 'Artifact metadata'],
        ['attestations', 'Atestados de procedência', 'Attestations'],
        ['code_quality', 'Qualidade do código', 'Code quality'],
        [
            'security_events',
            'Alertas da análise de código',
            'Code scanning alerts',
        ],
        ['codespaces', 'Codespaces', 'Codespaces'],
        [
            'codespaces_lifecycle_admin',
            'Ciclo de vida dos Codespaces',
            'Codespaces lifecycle admin',
        ],
        [
            'codespaces_metadata',
            'Metadados dos Codespaces',
            'Codespaces metadata',
            ['read'],
        ],
        [
            'codespaces_secrets',
            'Segredos dos Codespaces',
            'Codespaces secrets',
            ['write'],
        ],
        ['statuses', 'Status de commits', 'Commit statuses'],
        [
            'repository_custom_properties',
            'Propriedades do repositório',
            'Custom properties',
        ],
        ['vulnerability_alerts', 'Alertas do Dependabot', 'Dependabot alerts'],
        ['dependabot_secrets', 'Segredos do Dependabot', 'Dependabot secrets'],
        ['deployments', 'Implantações', 'Deployments'],
        ['discussions', 'Discussões', 'Discussions'],
        ['environments', 'Ambientes', 'Environments'],
        ['merge_queues', 'Filas de merge', 'Merge queues'],
        ['metadata', 'Dados básicos (Metadata)', 'Metadata', ['read']],
        ['pages', 'GitHub Pages', 'Pages'],
        [
            'repository_advisories',
            'Avisos de segurança',
            'Repository security advisories',
        ],
        [
            'secret_scanning_alerts',
            'Alertas de segredos expostos',
            'Secret scanning alerts',
        ],
        ['secrets', 'Segredos do repositório', 'Secrets'],
        ['actions_variables', 'Variáveis do Actions', 'Variables'],
        ['repository_hooks', 'Webhooks', 'Webhooks'],
    ]),
    ...group('account', [
        ['blocking', 'Bloqueio de usuários', 'Block another user'],
        [
            'codespaces_user_secrets',
            'Segredos pessoais dos Codespaces',
            'Codespaces user secrets',
        ],
        ['copilot_messages', 'Chat do Copilot', 'Copilot Chat', ['read']],
        [
            'copilot_editor_context',
            'Contexto do editor no Copilot',
            'Copilot Editor Context',
            ['read'],
        ],
        [
            'copilot_requests',
            'Solicitações ao Copilot',
            'Copilot requests',
            ['write'],
        ],
        ['emails', 'Endereços de e-mail', 'Email addresses'],
        ['user_events', 'Eventos pessoais', 'Events', ['read']],
        ['followers', 'Seguidores', 'Followers'],
        ['gpg_keys', 'Chaves GPG', 'GPG keys'],
        ['gists', 'Gists', 'Gists', ['write']],
        ['keys', 'Chaves SSH do Git', 'Git SSH keys'],
        ['interaction_limits', 'Limites de interação', 'Interaction limits'],
        ['knowledge_bases', 'Bases de conhecimento', 'Knowledge bases'],
        ['user_models', 'GitHub Models', 'Models', ['read']],
        ['plan', 'Plano da conta', 'Plan', ['read']],
        [
            'private_repository_invitations',
            'Convites para repositórios privados',
            'Private repository invitations',
            ['read'],
        ],
        ['profile', 'Perfil', 'Profile', ['write']],
        [
            'git_signing_ssh_public_keys',
            'Chaves SSH de assinatura',
            'SSH signing keys',
        ],
        ['starring', 'Favoritos (estrelas)', 'Starring'],
        ['watching', 'Repositórios acompanhados', 'Watching'],
    ]),
    ...group('organization', [
        [
            'organization_api_insights',
            'Estatísticas da API',
            'API Insights',
            ['read'],
        ],
        [
            'organization_administration',
            'Administração da organização',
            'Administration',
        ],
        [
            'organization_user_blocking',
            'Bloqueio de usuários',
            'Blocking users',
        ],
        ['organization_campaigns', 'Campanhas', 'Campaigns'],
        [
            'organization_custom_org_roles',
            'Funções da organização',
            'Custom organization roles',
        ],
        [
            'organization_custom_properties',
            'Propriedades dos repositórios',
            'Custom repository properties',
            allLevels,
        ],
        [
            'organization_custom_roles',
            'Funções de repositório',
            'Custom repository roles',
        ],
        ['organization_events', 'Eventos da organização', 'Events', ['read']],
        [
            'organization_copilot_seat_management',
            'Licenças do Copilot Business',
            'GitHub Copilot Business',
        ],
        ['issue_types', 'Tipos de issue', 'Issue Types'],
        [
            'organization_knowledge_bases',
            'Bases de conhecimento',
            'Knowledge bases',
        ],
        ['members', 'Membros', 'Members'],
        ['organization_models', 'GitHub Models', 'Models', ['read']],
        [
            'organization_network_configurations',
            'Configurações de rede',
            'Network configurations',
        ],
        [
            'organization_announcement_banners',
            'Avisos da organização',
            'Organization announcement banners',
        ],
        [
            'organization_codespaces',
            'Codespaces da organização',
            'Organization Codespaces',
        ],
        [
            'organization_codespaces_secrets',
            'Segredos dos Codespaces',
            'Organization Codespaces secrets',
        ],
        [
            'organization_codespaces_settings',
            'Configurações dos Codespaces',
            'Organization Codespaces settings',
        ],
        [
            'organization_dependabot_secrets',
            'Segredos do Dependabot',
            'Organization Dependabot secrets',
        ],
        [
            'organization_code_scanning_dismissal_requests',
            'Pedidos de dispensa de alertas de código',
            'Organization dismissal requests for code scanning',
        ],
        [
            'organization_private_registries',
            'Registros privados',
            'Organization private registries',
        ],
        ['organization_plan', 'Plano da organização', 'Plan', ['read']],
        ['organization_projects', 'Projetos', 'Projects', allLevels],
        ['organization_secrets', 'Segredos da organização', 'Secrets'],
        [
            'organization_self_hosted_runners',
            'Runners próprios',
            'Self-hosted runners',
        ],
        ['team_discussions', 'Discussões das equipes', 'Team discussions'],
        ['organization_actions_variables', 'Variáveis do Actions', 'Variables'],
        ['organization_hooks', 'Webhooks da organização', 'Webhooks'],
    ]),
];

export function selectedPermissions(selection: Selection, personal: boolean) {
    const scope = personal ? 'account' : 'organization';
    return catalog.flatMap((permission) => {
        const level = selection[permission.key];
        if (
            permission.key === 'metadata' ||
            !level ||
            !permission.levels.includes(level) ||
            (permission.scope !== 'repository' && permission.scope !== scope)
        )
            return [];
        return [{ ...permission, level }];
    });
}

export function customTokenLink(
    owner: string,
    login: string,
    days: number | 'none',
    name: string,
    description: string,
    selection: Selection,
) {
    if (days !== 'none' && (!Number.isInteger(days) || days < 1 || days > 366))
        return '';
    const url = new URL(tokenSettings + '/new');
    const params = new URLSearchParams({
        name: name.trim() || 'git.local - Personalizado',
        target_name: owner,
        expires_in: String(days),
    });
    if (description.trim()) params.set('description', description.trim());
    for (const { key, level } of selectedPermissions(
        selection,
        owner === login,
    )) {
        params.set(key, level);
    }
    url.search = params.toString();
    return url.href;
}
