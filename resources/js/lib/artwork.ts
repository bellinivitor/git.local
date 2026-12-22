const scenes = ['art-azure', 'art-lilac', 'art-rose', 'art-peach'] as const;
type Scene = (typeof scenes)[number];

export const sectionArt: Record<string, Scene> = {
    repos: 'art-azure',
    prs: 'art-rose',
    issues: 'art-peach',
    runs: 'art-lilac',
    packages: 'art-rose',
    tokens: 'art-lilac',
    orgs: 'art-azure',
    favorites: 'art-peach',
};

// The same GitHub ID keeps its cover across renames, filters and sorting.
export function repositoryArt(id: string): Scene {
    let hash = 0;
    for (const char of id) {
        hash = (Math.imul(hash, 31) + char.charCodeAt(0)) >>> 0;
    }
    return scenes[hash % scenes.length];
}
