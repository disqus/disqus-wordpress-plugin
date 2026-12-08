import { createRandomToken, getAdminProduct, getBoardsAdminUrl, getForumAdminUrl } from '../src/ts/utils';

test('getForumAdminUrl returns fully qualified URL', () => {
    expect(getForumAdminUrl('foo', 'settings')).toBe('https://foo.disqus.com/admin/settings/');
});

test('getAdminProduct maps tabs to product modes', () => {
    expect(getAdminProduct(null)).toBe('comments');
    expect(getAdminProduct('')).toBe('comments');
    expect(getAdminProduct('siteConfiguration')).toBe('comments');
    expect(getAdminProduct('syncing')).toBe('comments');
    expect(getAdminProduct('boards')).toBe('boards');
    expect(getAdminProduct('boards/configure')).toBe('boards');
});

test('getBoardsAdminUrl returns boards admin URLs', () => {
    expect(getBoardsAdminUrl('boards-foo')).toBe('https://boards-admin.services.disqus.com/boards-foo/');
    expect(getBoardsAdminUrl('boards-foo', 'content')).toBe(
        'https://boards-admin.services.disqus.com/boards-foo/content',
    );
    expect(getBoardsAdminUrl('boards-foo', 'moderation')).toBe(
        'https://boards-admin.services.disqus.com/boards-foo/moderation',
    );
});

test('createRandomToken returns a token containing specified number of characters', () => {
    const token = createRandomToken(32);

    expect(token.length).toBe(32);
    expect(token.match(/[a-z0-9]/));
});
