import type { Decor } from '../../../ext/seasons/src/decor';
import type { Look } from '../../../ext/seasons/src/look';

interface Live {
    coming: { from: number; to: number; look: Look }[];
    /** What the person chose in the account, or null. */
    off: boolean | null;
    /** Where the choice of somebody signed in is kept. */
    keep: string | null;
    token: string;
}

const KEPT = 'bxseasons.off';
let live: Live | null = null, decor: Decor | null = null, timer = 0, asked = 0;
const off = () => {
    try {
        return live?.off ?? localStorage.getItem(KEPT) === '1';
    } catch {
        return live?.off ?? false;
    }
};
const now = () => live?.coming.find((one) => one.from <= Date.now() / 1000 && Date.now() / 1000 < one.to)?.look ?? null;
const evening = (hour: number) => hour >= 18 || hour < 6;
const stop = () => {
    decor?.end();
    decor = null;
};

/** All of it or nothing: whatever goes wrong while drawing, the shop stays as it is without us. */
function show() {
    clearTimeout(timer);
    const look = now(), turn = ++asked;
    document.documentElement.toggleAttribute('data-season-off', off());
    if (!look || off()) stop();
    else
        void import('../../../ext/seasons/src/decor').then(({ decorate }) => {
            if (turn !== asked) return;
            try {
                decor ??= decorate();
                decor.dress(look, !look.evening || evening(new Date().getHours()));
            } catch {
                stop();
            }
        }, () => undefined);
    if (!live) return;
    // A page that stays open changes by itself: at the next beginning or end, and on the hour for the evening.
    const second = Date.now() / 1000, next = Math.min(...live.coming.flatMap((one) => [one.from, one.to]).filter((one) => one > second), second + 3600 - (second % 3600));
    timer = window.setTimeout(show, Math.max(1000, (next - second) * 1000 + 200));
}
function begin() {
    // Going on to another page brings a new body, and what was drawn is gone with the old one.
    stop();
    const given = document.getElementById('bxseasons');
    live = given && window.top === window ? (JSON.parse(given.textContent || 'null') as Live | null) : null;
    show();
}
document.addEventListener('livewire:navigating', stop);
document.addEventListener('livewire:navigated', begin);
begin();

document.addEventListener('click', ({ target }) => {
    if (!live || !(target as Element).closest?.('[data-season-switch]')) return;
    const next = !off();
    live.off = live.off === null && !live.keep ? null : next;
    try {
        localStorage[next ? 'setItem' : 'removeItem'](KEPT, '1');
    } catch {
        live.off = next;
    }
    show();
    if (live.keep) void fetch(live.keep, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': live.token }, body: JSON.stringify({ off: next }) });
});

/** <bx-season data-look="{...}">: a small shop in the admin area, dressed by the same code. */
class Season extends HTMLElement {
    static observedAttributes = ['data-look'];
    private decor: Decor | null = null;

    connectedCallback() {
        void import('../../../ext/seasons/src/decor').then(({ decorate }) => {
            const box = this.querySelector<HTMLElement>('.seasn-stage');
            if (!box || !this.isConnected) return;
            this.decor ??= decorate(box);
            this.dress();
        });
    }
    attributeChangedCallback() {
        this.dress();
    }
    disconnectedCallback() {
        this.decor?.end();
        this.decor = null;
    }
    private dress() {
        try {
            this.decor?.dress({ ...(JSON.parse(this.dataset.look ?? '{}') as Look), evening: false });
        } catch {
            // The form is between two values.
        }
    }
}
customElements.define('bx-season', Season);
