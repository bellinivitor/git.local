export const permissions = {
    contents: 'Código (Contents)',
    pull_requests: 'Pull requests',
    issues: 'Issues',
    actions: 'Actions',
};

type Access = Partial<Record<keyof typeof permissions, 'read' | 'write'>>;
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
