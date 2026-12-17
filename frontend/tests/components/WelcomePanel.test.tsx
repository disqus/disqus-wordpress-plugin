import * as React from 'react';
import * as TestRenderer from 'react-test-renderer';
import WelcomePanel from '../../src/ts/components/WelcomePanel';

test('WelcomePanel renders basic layout', () => {
    const component = TestRenderer.create(<WelcomePanel shortname='foo' />);

    expect(component).toMatchSnapshot();
});

test('WelcomePanel marks the active product column', () => {
    const component = TestRenderer.create(
        <WelcomePanel shortname='foo' activeProduct='boards' boardsShortname='foo-boards' />,
    );
    const tree = component.toJSON() as TestRenderer.ReactTestRendererJSON;
    const html = JSON.stringify(tree);

    expect(html).toContain('welcome-panel-column is-active');
    expect(html).toContain('#boards');
    expect(html).toContain('#siteConfiguration');
});

test('WelcomePanel soft-gates Boards admin links until configured', () => {
    const component = TestRenderer.create(
        <WelcomePanel shortname='foo' boardsShortname='foo-boards' boardsConfigured={false} />,
    );
    const tree = component.toJSON() as TestRenderer.ReactTestRendererJSON;
    const html = JSON.stringify(tree);

    expect(html).toContain('Boards');
    expect(html).toContain('#boards');
    expect(html).toContain('https://about.disqus.com/disqus-boards');
    expect(html).toContain('Configure Boards first to unlock this link');
    expect(html).not.toContain('https://boards-admin.services.disqus.com');
});

test('WelcomePanel unlocks Boards admin links when configured', () => {
    const component = TestRenderer.create(
        <WelcomePanel shortname='foo' boardsShortname='foo-boards' boardsConfigured={true} />,
    );
    const tree = component.toJSON() as TestRenderer.ReactTestRendererJSON;
    const html = JSON.stringify(tree);

    expect(html).toContain('https://boards-admin.services.disqus.com/foo-boards/');
    expect(html).toContain('foo-boards/content');
    expect(html).toContain('foo-boards/moderation');
});
