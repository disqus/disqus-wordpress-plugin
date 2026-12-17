import * as React from 'react';
import { AdminProduct, getBoardsAdminUrl, getForumAdminUrl } from '../utils';
import { boardsLearnMore, pricingPolls, pollsBlogPost } from '../constants/links';

export interface IWelcomePanelProps {
    shortname: string;
    activeProduct?: AdminProduct;
    boardsShortname?: string;
    boardsConfigured?: boolean;
}

const getColumnClassName = (product: AdminProduct, activeProduct?: AdminProduct) => (
    `welcome-panel-column${activeProduct === product ? ' is-active' : ''}`
);

const getBoardsMenuLink = (
    label: string,
    iconClass: string,
    href: string,
    configured: boolean,
    external: boolean,
) => {
    if (!configured && external) {
        return (
            <li>
                <a
                    className={`welcome-icon ${iconClass}`}
                    href='#boards'
                    title={__('Configure Boards first to unlock this link')}
                    style={{ opacity: 0.5 }}
                >
                    {label}
                </a>
            </li>
        );
    }

    return (
        <li>
            <a
                className={`welcome-icon ${iconClass}`}
                href={href}
                target={external ? '_blank' : undefined}
            >
                {label}
            </a>
        </li>
    );
};

const WelcomePanel = (props: IWelcomePanelProps) => (
    <div className='welcome-panel'>
        <div className='welcome-panel-content'>
            <p className='about-description'>
                {__('Manage Your Community')}
            </p>
            <div className='welcome-panel-column-container'>
                <div className={`${getColumnClassName('comments', props.activeProduct)} welcome-panel-column--comments`}>
                    <div className='welcome-panel-column-groups'>
                        <div className='welcome-panel-column-group'>
                            <h3>
                                <a href='#siteConfiguration'>
                                    {__('Comments')}
                                </a>
                            </h3>
                            <ul>
                                <li>
                                    <a
                                        className='welcome-icon dashicons-admin-generic'
                                        href='#siteConfiguration'
                                    >
                                        {__('Configure')}
                                    </a>
                                </li>
                                <li>
                                    <a className='welcome-icon dashicons-admin-comments' href={getForumAdminUrl(props.shortname, 'moderate')}
                                    >
                                        {__('Moderate')}
                                    </a>
                                </li>
                                <li>
                                    <a className='welcome-icon dashicons-warning' href={getForumAdminUrl(props.shortname, 'access/banned')} target='_blank'>
                                        {__('Banned Users')}
                                    </a>
                                </li>
                                <li>
                                    <a className='welcome-icon dashicons-filter' href={getForumAdminUrl(props.shortname, 'settings/access')} target='_blank'>
                                        {__('Restricted Words')}
                                    </a>
                                </li>
                                <li>
                                    <a className='welcome-icon dashicons-admin-users' href={getForumAdminUrl(props.shortname, 'settings/moderators')} target='_blank'>
                                        {__('Site Moderators')}
                                    </a>
                                </li>
                            </ul>
                        </div>
                        <div className='welcome-panel-column-group'>
                            <h4 className='welcome-panel-subgroup'>
                                {__('Analytics')}
                            </h4>
                            <ul>
                                <li>
                                    <a
                                        className='welcome-icon dashicons-megaphone'
                                        href={getForumAdminUrl(props.shortname, 'analytics/comments')}
                                        target='_blank'
                                    >
                                        {__('Engagement')}
                                    </a>
                                </li>
                                <li>
                                    <a
                                        className='welcome-icon dashicons-chart-line'
                                        href={getForumAdminUrl(props.shortname, 'analytics/revenue')}
                                        target='_blank'
                                    >
                                        {__('Revenue')}
                                    </a>
                                </li>
                                <li>
                                    <a
                                        className='welcome-icon dashicons-heart'
                                        href={getForumAdminUrl(props.shortname, 'analytics/content')}
                                        target='_blank'
                                    >
                                        {__('Popular Content')}
                                    </a>
                                </li>
                            </ul>
                        </div>
                        <div className='welcome-panel-column-group'>
                            <h4 className='welcome-panel-subgroup'>
                                {__('Settings')}
                            </h4>
                            <ul>
                                <li>
                                    <a
                                        className='welcome-icon dashicons-admin-appearance'
                                        href={getForumAdminUrl(props.shortname, 'settings/general')}
                                        target='_blank'
                                    >
                                        {__('Identity')}
                                    </a>
                                </li>
                                <li>
                                    <a
                                        className='welcome-icon dashicons-format-chat'
                                        href={getForumAdminUrl(props.shortname, 'settings/community')}
                                        target='_blank'
                                    >
                                        {__('Community Rules')}
                                    </a>
                                </li>
                                <li>
                                    <a
                                        className='welcome-icon dashicons-admin-settings'
                                        href={getForumAdminUrl(props.shortname, 'settings/advanced')}
                                        target='_blank'
                                    >
                                        {__('Advanced')}
                                    </a>
                                </li>
                                <li>
                                    <a
                                        className='welcome-icon dashicons-align-left'
                                        href={getForumAdminUrl(props.shortname, 'settings/ads')}
                                        target='_blank'
                                    >
                                        {__('Remove Ads')}
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
                <div className={getColumnClassName('boards', props.activeProduct)}>
                    <h3>
                        <a href='#boards'>
                            {__('Boards')}
                        </a>
                    </h3>
                    <ul>
                        <li>
                            <a
                                className='welcome-icon dashicons-welcome-write-blog'
                                href={boardsLearnMore}
                                target='_blank'
                            >
                                {__('Learn More')}
                            </a>
                        </li>
                        <li>
                            <a
                                className='welcome-icon dashicons-admin-generic'
                                href='#boards'
                            >
                                {__('Configure')}
                            </a>
                        </li>
                        {getBoardsMenuLink(
                            __('Settings'),
                            'dashicons-admin-settings',
                            getBoardsAdminUrl(props.boardsShortname || ''),
                            Boolean(props.boardsConfigured),
                            true,
                        )}
                        {getBoardsMenuLink(
                            __('Content'),
                            'dashicons-media-text',
                            getBoardsAdminUrl(props.boardsShortname || '', 'content'),
                            Boolean(props.boardsConfigured),
                            true,
                        )}
                        {getBoardsMenuLink(
                            __('Moderate Discussions'),
                            'dashicons-admin-comments',
                            getBoardsAdminUrl(props.boardsShortname || '', 'moderation'),
                            Boolean(props.boardsConfigured),
                            true,
                        )}
                    </ul>
                </div>
                <div className='welcome-panel-column'>
                    <h3>
                        {__('Polls')}
                    </h3>
                    <ul>
                        <li>
                            <a
                                className='welcome-icon dashicons-welcome-write-blog'
                                href={pollsBlogPost}
                                target='_blank'
                            >
                                {__('Learn More')}
                            </a>
                        </li>
                        <li>
                            <a
                                className='welcome-icon dashicons-welcome-widgets-menus'
                                href={pricingPolls}
                                target='_blank'
                            >
                                {__('Get Started')}
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
);

export default WelcomePanel;
