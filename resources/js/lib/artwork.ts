const scenes = ['art-skyline', 'art-orbit', 'art-studio', 'art-cat'] as const;
type Scene = (typeof scenes)[number];

export const sectionArt: Record<string, Scene> = {
    repos: 'art-skyline',
    prs: 'art-studio',
    issues: 'art-cat',
    runs: 'art-orbit',
    packages: 'art-studio',
    orgs: 'art-skyline',
    favorites: 'art-cat',
};

// The same GitHub ID keeps its cover across renames, filters and sorting.
export function repositoryArt(id: string): Scene {
    let hash = 0;
    for (const char of id) {
        hash = (Math.imul(hash, 31) + char.charCodeAt(0)) >>> 0;
    }
    return scenes[hash % scenes.length];
}
