import { IFormProps } from '../src/ts/components/FormProps';
import AdminState, { IAdminConfigData } from '../src/ts/reducers/AdminState';

export const getDefaultAdminConfig = (): IAdminConfigData => ({
    adminUrls: {
        disqus: 'https://foo.com/wp-admin/admin.php?page=disqus',
        editComments: 'https://foo.com/wp-admin/edit-comments.php',
        permalinks: 'https://foo.com/wp-admin/options-permalink.php',
    },
    permissions: {
        canManageSettings: true,
    },
    rest: {
        base: 'https://foo.com/wp-json/',
        disqusBase: 'disqus/v1/',
        nonce: 'foo',
    },
    site: {
        allPlugins: {},
        boardsRouterMode: 'history',
        name: 'Test',
        phpVersion: '5.4',
        pluginVersion: '0.0.1',
        prettyPermalinks: true,
        siteUrl: 'https://foo.com',
        wordpressVersion: '4.9.4',
    },
});

export const getDefaultFormProps = (): IFormProps => ({
    data: new AdminState(getDefaultAdminConfig()),
    onCopyText: jest.fn(),
    onDateSelectorInputchange: jest.fn(),
    onGenerateRandomSyncToken: jest.fn(),
    onInputChange: jest.fn(),
    onSubmitBoardsForm: jest.fn(),
    onSubmitExportCommentsForm: jest.fn(),
    onSubmitManualSyncForm: jest.fn(),
    onSubmitSiteForm: jest.fn(),
    onSubmitSyncConfigForm: jest.fn(),
    onToggleState: jest.fn(),
    onUpdateInstallationState: jest.fn(),
    onUseCommentsShortnameForBoards: jest.fn(),
});
