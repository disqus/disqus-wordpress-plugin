import * as React from 'react';
import { IFormProps } from './FormProps';

const getSubmitButton = (props: IFormProps): React.ReactNode => {
    return props.data.isBoardsFormLocked ? (
        <button
            className='button button-link'
            type='button'
            onClick={props.onToggleState.bind(null, 'isBoardsFormLocked')}
        >
            <span className='dashicons dashicons-lock' />{' '}{__('Click to make changes')}
        </button>
    ) : (
        <input
            type='submit'
            name='submit-boards-form'
            className='button button-primary'
            value={__('Save')}
            disabled={Boolean(props.data.isBoardsProbeRunning)}
        />
    );
};

const BoardsConfigForm = (props: IFormProps) => {
    const localOptions = props.data.localAdminOptions;
    const adminOptions = props.data.adminOptions;
    const commentsShortname = adminOptions.disqus_forum_url || '';
    const pageId = adminOptions.disqus_boards_page_id;
    const siteUrl = (props.data.config.site.siteUrl || '').replace(/\/$/, '');
    // Prefer server-built permalink (plain → ?page_id=, pretty → /path/); never invent /{slug}/.
    const pageUrl = adminOptions.disqus_boards_page_url
        || (pageId && siteUrl ? `${siteUrl}/?page_id=${pageId}` : '');
    const isLocked = Boolean(props.data.isBoardsFormLocked);
    const isPlainPermalinks = props.data.config.site.prettyPermalinks === false;
    const boardsPathDisplay = (localOptions.get('disqus_boards_url') || 'boards').replace(/^\/+|\/+$/g, '');
    const boardsPrettyPathExample = `/${boardsPathDisplay}/`;
    const enabledRaw = localOptions.get('disqus_boards_enabled');
    // Default to enabled when the option has never been set (Disable checkbox off).
    const isEnabled = (null === enabledRaw || undefined === enabledRaw) ? true : Boolean(enabledRaw);
    const isDisabled = !isEnabled;
    const isBound = Boolean(
        adminOptions.disqus_boards_shortname &&
        adminOptions.disqus_boards_url &&
        adminOptions.disqus_boards_page_id,
    );
    // null = unchecked (transport/API failure); only an explicit false blocks re-enable.
    const jsBlocksReenable = props.data.boardsJsAccessible === false;
    const corsBlocksReenable = props.data.boardsCorsAllowed === false;
    const probesOk = !jsBlocksReenable && !corsBlocksReenable;
    const hasValidConfig = isBound && probesOk;
    // Always allow turning Boards off once bound; require healthy probes to turn it back on.
    const canToggleDisable = isDisabled ? hasValidConfig : isBound;

    return (
        <form name='boards' action='' method='POST' onSubmit={props.onSubmitBoardsForm} autoComplete='off'>
            <table className='form-table'>
                <tbody>
                    <tr>
                        <th scope='row'>
                            <label htmlFor='disqus_boards_shortname'>
                                {__('Boards Shortname')}
                                <span style={{color: 'red'}}>{' *'}</span>
                            </label>
                        </th>
                        <td>
                            <div style={{display: 'flex', alignItems: 'center', gap: '8px', flexWrap: 'wrap'}}>
                                <input
                                    type='text'
                                    id='disqus_boards_shortname'
                                    name='disqus_boards_shortname'
                                    className='regular-text'
                                    value={localOptions.get('disqus_boards_shortname') || ''}
                                    onChange={props.onInputChange.bind(null, 'disqus_boards_shortname')}
                                    readOnly={isLocked}
                                    disabled={isLocked}
                                />
                                {!isLocked && commentsShortname ? (
                                    <button
                                        type='button'
                                        className='button button-secondary'
                                        onClick={props.onUseCommentsShortnameForBoards.bind(null, commentsShortname)}
                                    >
                                        {__('Use Comments shortname')} ({commentsShortname})
                                    </button>
                                ) : null}
                            </div>
                            {props.data.boardsJsAccessible === false ? (
                                <p className='description' style={{color: '#d63638'}}>
                                    {__('Boards is not reachable for this shortname. Please contact your Disqus account manager to provision access to Boards for %s.')
                                        .replace('%s', localOptions.get('disqus_boards_shortname') || adminOptions.disqus_boards_shortname || '')}
                                </p>
                            ) : null}
                        </td>
                    </tr>
                    <tr>
                        <th scope='row'>
                            <label htmlFor='disqus_boards_url'>
                                {__('Boards Page Path')}
                                <span style={{color: 'red'}}>{' *'}</span>
                            </label>
                        </th>
                        <td>
                            <input
                                type='text'
                                id='disqus_boards_url'
                                name='disqus_boards_url'
                                className='regular-text'
                                placeholder='boards'
                                value={localOptions.get('disqus_boards_url') || ''}
                                onChange={props.onInputChange.bind(null, 'disqus_boards_url')}
                                readOnly={isLocked}
                                disabled={isLocked}
                            />
                            {props.data.boardsCorsAllowed === false ? (
                                <p className='description' style={{color: '#d63638'}}>
                                    {__('This site\'s origin (%s) is not in the Boards CORS allowlist. Please contact your Disqus account manager to add it so Boards can load on your site.')
                                        .replace('%s', props.data.boardsSiteOrigin || '')}
                                </p>
                            ) : null}
                            <p className='description'>
                                {__('Page path where Boards will live on your site. Supports nested paths.')}
                            </p>
                            <p className='description' style={{marginBottom: '0.25em'}}>
                                {__('Examples:')}
                            </p>
                            <ul className='description' style={{marginTop: 0, listStyle: 'disc', paddingLeft: '1.5em'}}>
                                <li>
                                    {__('boards → %s/boards/')
                                        .replace('%s', siteUrl || '{siteUrl}')}
                                </li>
                                <li>
                                    {__('community/boards → %s/community/boards/')
                                        .replace('%s', siteUrl || '{siteUrl}')}
                                </li>
                            </ul>
                            {pageId ? (
                                <div className='notice notice-info inline' style={{marginTop: '1em'}}>
                                    <p>
                                        {__('Boards page:')}
                                        {' '}
                                        <a
                                            href={`post.php?post=${pageId}&action=edit`}
                                            target='_blank'
                                        >
                                            {__('Edit')}
                                        </a>
                                        {pageUrl ? (
                                            <span>
                                                {' · '}
                                                <a href={pageUrl} target='_blank'>
                                                    {__('View')}
                                                </a>
                                                {' '}
                                                <code style={{fontSize: '12px'}}>{pageUrl}</code>
                                            </span>
                                        ) : null}
                                    </p>
                                </div>
                            ) : null}
                            {isPlainPermalinks ? (
                                <div className='notice notice-warning inline' style={{marginTop: '1em'}}>
                                    <p>
                                        <strong>
                                            {__('Why am I seeing ?page_id= URLs instead of %s?')
                                                .replace('%s', boardsPrettyPathExample)}
                                        </strong>
                                    </p>
                                    <p>
                                        {__('This site is using plain permalinks, so Boards installs in Hash Mode and the Boards page is served at a ?page_id= URL. Paths like %s will 404 until pretty permalinks are enabled.')
                                            .replace('%s', boardsPrettyPathExample)}
                                    </p>
                                    <p>
                                        {__('To use History Mode (cleaner discussion URLs), enable pretty permalinks in')}
                                        {' '}
                                        <a href={props.data.config.adminUrls.permalinks || 'options-permalink.php'}>
                                            {__('Permalink Settings')}
                                        </a>
                                        {'. '}
                                        {__('Important: changing from plain to pretty permalinks changes URLs across your entire site, not just Boards. Existing links, bookmarks, and SEO indexing may break unless you plan redirects. Only make this change if you understand the impact on your site.')}
                                    </p>
                                </div>
                            ) : null}
                        </td>
                    </tr>
                    <tr>
                        <th scope='row'>
                            <label htmlFor='disqus_boards_enabled'>
                                {__('Disable Boards')}
                            </label>
                        </th>
                        <td>
                            <input
                                type='checkbox'
                                id='disqus_boards_enabled'
                                name='disqus_boards_enabled'
                                checked={isDisabled}
                                onChange={(event: React.SyntheticEvent<HTMLInputElement>) => {
                                    // Checkbox represents "disabled"; store the inverse as enabled.
                                    const invertedEvent = {
                                        currentTarget: {
                                            type: 'checkbox',
                                            checked: !event.currentTarget.checked,
                                        },
                                    } as React.SyntheticEvent<HTMLInputElement>;
                                    props.onInputChange('disqus_boards_enabled', invertedEvent);
                                }}
                                disabled={isLocked || !canToggleDisable}
                            />
                            <p className='description'>
                                {!isBound
                                    ? __('Disable Boards becomes available after you save a Boards configuration.')
                                    : (isDisabled && !hasValidConfig)
                                        ? (jsBlocksReenable
                                            ? __('Re-enable Boards after Boards is reachable for this shortname.')
                                            : __('Re-enable Boards after this site\'s origin is added to the Boards CORS allowlist.'))
                                        : __('Disabling Boards leaves the above configuration saved while preventing Boards from appearing on your site.')}
                            </p>
                        </td>
                    </tr>
                </tbody>
            </table>
            <p className='submit'>
                {getSubmitButton(props)}
                {props.data.isBoardsProbeRunning ? (
                    <span className='spinner is-active' style={{float: 'none', margin: '0 0 0 8px'}} />
                ) : null}
            </p>
        </form>
    );
};

export default BoardsConfigForm;
