import { installAuth } from './auth.js';
import { drawChart } from './charts.js';

import { installWikiPickers } from './wiki.js';
import { installSearch } from './search.js';
import { installPosterSharing } from './poster-share.js';

const evidenceFields = document.querySelector('[data-evidence-sections]');
if (evidenceFields) {
    const section = evidenceFields.form.elements.section;
    const eligible = JSON.parse(evidenceFields.dataset.evidenceSections);
    const updateEvidence = () => {
        evidenceFields.hidden = evidenceFields.disabled = !eligible.includes(section.value);
    };
    section.addEventListener('change', updateEvidence);
    updateEvidence();
}

installAuth();
installSearch();
installWikiPickers();
installPosterSharing();
drawChart(document);
const theme = document.querySelector('#theme');
const sidebar = document.querySelector('#sidebar');
const menu = document.querySelector('#menu');
let detailLoad;
try { document.body.classList.toggle('light', localStorage.getItem('glo-theme') === 'light'); } catch {}
theme.addEventListener('click', () => {
    const light = document.body.classList.toggle('light');
    try { localStorage.setItem('glo-theme', light ? 'light' : 'dark'); } catch {}
});
menu.addEventListener('click', () => menu.setAttribute('aria-expanded', sidebar.classList.toggle('open')));
document.addEventListener('keydown', e => {
    if (e.key === 'Escape' && sidebar.classList.contains('open')) {
        sidebar.classList.remove('open');
        menu.setAttribute('aria-expanded','false');
        menu.focus();
    }
});
document.addEventListener('click', async event => {
    const button = event.target.closest('button,a');
    if (!button) return;
    if (button.hasAttribute('data-dismiss')) button.closest('dialog').close();
    if (button.hasAttribute('data-password')) {
        const field = button.closest('form').elements.password;
        field.type = field.type === 'password' ? 'text' : 'password';
        button.textContent = field.type === 'password' ? 'Show password' : 'Hide password';
    }
    const detail = document.querySelector('#detail');
    if (!button.hasAttribute('data-detail') || !detail.showModal || event.metaKey || event.ctrlKey || event.shiftKey) return;
    event.preventDefault();
    const content = document.querySelector('#detailContent');
    detailLoad?.abort();
    detailLoad = new AbortController();
    const signal = detailLoad.signal;
    content.textContent = 'Loading…';
    detail.showModal();
    try {
        const response = await fetch(button.href, {headers:{'X-Oracle-Dialog':'detail'},signal});
        if (!response.ok) throw new Error();
        if (!detail.open) return;
        // Same-origin Blade fragment. User-authored values are escaped on the server.
        const doc = new DOMParser().parseFromString(await response.text(),'text/html');
        content.replaceChildren(...doc.body.childNodes);
        drawChart(content);
    } catch {
        if (!signal.aborted && detail.open) location.assign(button.href);
    }
});
document.addEventListener('input', event => {
    const form = event.target.closest('[data-estimate]');
    if (!form) return;
    const stake = Number(form.elements.amount.value);
    const pool = Number(form.dataset.pool);
    const selected = form.querySelector('[name="choice"]:checked, select[name="choice"] option:checked');
    const side = Number(selected?.dataset.stake);
    form.querySelector('output').textContent = stake > 0 && Number.isFinite(side) ? 'Estimated total payout if correct: ' + Math.floor(stake * (pool + stake) / (side + stake)) + ' berries' : '';
});
