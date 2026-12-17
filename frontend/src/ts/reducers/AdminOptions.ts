import { Record } from 'immutable';

export interface IAdminOptions {
    disqus_forum_url?: string;
    disqus_public_key?: string;
    disqus_secret_key?: string;
    disqus_admin_access_token?: string;
    disqus_installed?: boolean;
    disqus_sso_button?: string;
    disqus_sso_enabled?: boolean;
    disqus_sync_token?: string;
    disqus_render_js?: boolean;
    disqus_boards_shortname?: string;
    disqus_boards_url?: string;
    disqus_boards_page_id?: string;
    disqus_boards_page_url?: string;
    disqus_boards_enabled?: boolean | string;
}

export default class AdminOptions extends Record({
    disqus_admin_access_token: null,
    disqus_boards_enabled: null,
    disqus_boards_page_id: null,
    disqus_boards_page_url: null,
    disqus_boards_shortname: null,
    disqus_boards_url: null,
    disqus_forum_url: null,
    disqus_installed: null,
    disqus_public_key: null,
    disqus_render_js: null,
    disqus_secret_key: null,
    disqus_sso_button: null,
    disqus_sso_enabled: null,
    disqus_sync_token: null,
}) implements IAdminOptions {
    /* tslint:disable:variable-name */
    public disqus_forum_url?: string;
    public disqus_public_key?: string;
    public disqus_secret_key?: string;
    public disqus_admin_access_token?: string;
    public disqus_installed?: boolean;
    public disqus_render_js?: boolean;
    public disqus_sso_button?: string;
    public disqus_sso_enabled?: boolean;
    public disqus_sync_token?: string;
    public disqus_boards_shortname?: string;
    public disqus_boards_url?: string;
    public disqus_boards_page_id?: string;
    public disqus_boards_page_url?: string;
    public disqus_boards_enabled?: boolean | string;
    /* tslint:enable:variable-name */

    public constructor(options?: IAdminOptions) {
        super(options);
    }

    public set(key: string, value: any): AdminOptions {
        return super.set(key, value) as this;
    }

    public with(values: IAdminOptions): AdminOptions {
        // Ignore unknown keys so older admin bundles / partial API payloads
        // cannot throw Immutable Record "Cannot set unknown key" errors.
        const filtered: { [key: string]: any } = {};
        Object.keys(values || {}).forEach((key: string) => {
            if ((this as any).has(key)) {
                filtered[key] = (values as any)[key];
            }
        });
        return this.merge(filtered) as this;
    }
}
