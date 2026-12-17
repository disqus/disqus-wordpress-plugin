import { IDisqusWordpressWindow } from './reducers/AdminState';
import { WordPressRestApi } from './WordPressRestApi';

export type AdminProduct = 'comments' | 'boards';

/**
 * Maps the current hash/tab id to a top-level product mode.
 * Product-specific tabs use prefixes (e.g. boards/...) so we can add products later.
 */
export function getAdminProduct(activeTab?: string | null): AdminProduct {
    const tab = (activeTab || '').toLowerCase();
    if (tab === 'boards' || tab.indexOf('boards/') === 0) {
        return 'boards';
    }
    return 'comments';
}

export function getWordpressAdminUrl(name: string): string {
    return (window as IDisqusWordpressWindow).DISQUS_WP.adminUrls[name];
}

export function getForumAdminUrl(shortname: string, path: string): string {
    return `https://${shortname}.disqus.com/admin/${path}/`;
}

export function getBoardsAdminUrl(shortname: string, path: string = ''): string {
    const base = `https://boards-admin.services.disqus.com/${shortname}`;
    if (!path) {
        return `${base}/`;
    }
    return `${base}/${path.replace(/^\//, '')}`;
}

export interface IBoardsProbeResult {
    accessible: boolean;
    jsChecked: boolean;
    corsAllowed: boolean;
    corsChecked: boolean;
    origin: string;
}

/**
 * Probes Boards readiness for a shortname (boards.js payload + CORS allowlist).
 * Uses the plugin REST endpoint so checks run server-side.
 * Always settles (including XHR error/abort) so callers can clear loading state.
 */
export function probeBoardsStatus(shortname: string): Promise<IBoardsProbeResult> {
    const clean = (shortname || '').trim().toLowerCase();
    const emptyResult: IBoardsProbeResult = {
        accessible: false,
        jsChecked: false,
        corsAllowed: false,
        corsChecked: false,
        origin: '',
    };
    if (!clean) {
        return Promise.resolve(emptyResult);
    }

    return new Promise((resolve) => {
        let settled = false;
        const finish = (result: IBoardsProbeResult) => {
            if (settled) {
                return;
            }
            settled = true;
            resolve(result);
        };

        const xhr = WordPressRestApi.instance.pluginRestGet(
            `boards/probe?shortname=${encodeURIComponent(clean)}`,
            (response: {
                code?: string;
                data?: {
                    accessible?: boolean;
                    jsChecked?: boolean;
                    corsAllowed?: boolean;
                    corsChecked?: boolean;
                    origin?: string;
                };
            }) => {
                if (!response || response.code !== 'OK' || !response.data) {
                    finish(emptyResult);
                    return;
                }
                finish({
                    accessible: Boolean(response.data.accessible),
                    jsChecked: Boolean(response.data.jsChecked),
                    corsAllowed: Boolean(response.data.corsAllowed),
                    corsChecked: Boolean(response.data.corsChecked),
                    origin: response.data.origin || '',
                });
            },
        );

        xhr.addEventListener('error', () => finish(emptyResult));
        xhr.addEventListener('abort', () => finish(emptyResult));
    });
}

export function createRandomToken(length: number = 32): string {
    let token = '';
    const possibleChars = 'abcdefghijklmnopqrstuvwxyz0123456789';

    for (let i = 0; i < length; i++)
      token += possibleChars.charAt(Math.floor(Math.random() * possibleChars.length));

    return token;
}
