import assert from 'node:assert/strict';
import test from 'node:test';
import { templates, tokenLink } from '../../resources/js/lib/tokenTemplates.ts';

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
