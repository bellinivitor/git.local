import assert from 'node:assert/strict';
import test from 'node:test';
import {
    catalog,
    customTokenLink,
    templates,
    tokenLink,
} from '../../resources/js/lib/tokenTemplates.ts';

const expected = {
    read: { contents: 'read' },
    push: { contents: 'write' },
    review: { contents: 'read', pull_requests: 'write' },
    develop: { contents: 'write', pull_requests: 'write' },
    issues: { issues: 'write' },
    actions: { actions: 'read' },
};

for (const [key, template] of Object.entries(templates)) {
    void test(key + ' requests only the intended permissions', () => {
        const url = new URL(tokenLink(key, 'example-org', 30, '   '));
        assert.equal(
            url.origin + url.pathname,
            'https://github.com/settings/personal-access-tokens/new',
        );
        assert.ok(url.searchParams.get('name').length <= 40);
        assert.deepEqual(Object.fromEntries(url.searchParams), {
            name: 'git.local - ' + template.title,
            description: template.description,
            target_name: 'example-org',
            expires_in: '30',
            ...expected[key],
        });
    });
}

void test('a token name cannot add permissions to the URL', () => {
    const name = 'Deploy &administration=write # Serviço';
    const url = new URL(tokenLink('read', 'example', 7, name));
    assert.equal(url.searchParams.get('name'), name);
    assert.equal(url.searchParams.get('expires_in'), '7');
    assert.equal(url.searchParams.has('administration'), false);
    assert.equal(url.hash, '');
});

void test('all documented permissions support their declared levels and owner types', () => {
    assert.equal(new Set(catalog.map((p) => p.key)).size, 77);
    for (const p of catalog) {
        for (const level of p.levels) {
            for (const owner of ['me', 'my-org']) {
                const url = new URL(
                    customTokenLink(owner, 'me', 366, '', '', {
                        [p.key]: level,
                    }),
                );
                const applicable =
                    p.scope === 'repository' ||
                    p.scope === (owner === 'me' ? 'account' : 'organization');
                assert.equal(
                    url.searchParams.get(p.key),
                    applicable && p.key !== 'metadata' ? level : null,
                    p.key,
                );
            }
        }
    }
});

void test('custom links omit unsupported levels and protect form parameters', () => {
    const description = 'Leitura &contents=write';
    const url = new URL(
        customTokenLink('team', 'me', 'none', 'Example', description, {
            name: 'write',
            target_name: 'read',
            contents: 'admin',
            workflows: 'read',
            members: 'read',
            organization_projects: 'admin',
            emails: 'write',
            organization_plan: 'write',
        }),
    );
    assert.deepEqual(Object.fromEntries(url.searchParams), {
        name: 'Example',
        target_name: 'team',
        expires_in: 'none',
        description,
        members: 'read',
        organization_projects: 'admin',
    });
});

void test('custom expiry accepts only whole days from 1 through 366 or none', () => {
    for (const days of [0, 367, -1, 1.5, '', NaN])
        assert.equal(customTokenLink('me', 'me', days, '', '', {}), '');
    for (const days of [1, 366, 'none']) {
        const url = new URL(customTokenLink('me', 'me', days, '', '', {}));
        assert.equal(url.searchParams.get('expires_in'), String(days));
    }
});
