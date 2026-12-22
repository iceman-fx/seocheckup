/* SEO-CheckUp 1.8 - Übersichtsliste mit Warteschlange ("Alle prüfen"): immer nur ein Abruf nach dem anderen. */
(function (w, d) {
    'use strict';
    var SeoCU = w.SeoCU;

    function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
    function q(el, sel) { return el.querySelector(sel); }

    SeoCU.initList = function (cfg) {
        var root = d.getElementById('sc-list');
        if (!root) { return; }
        var rowsEl = q(root, '.sc-rows'), pagesEl = q(root, '.sc-pages'), info = q(root, '.sc-info'), loader = q(root, '.sc-loading');
        var state = { page: 0, search: '', order: 'asc', sort: 'name', only: '' }, rows = {}, queue = null, dupMap = {}, dupGroups = [];

        function params(extra) {
            var p = { type: cfg.type, list_clang: cfg.clang || 0, profile: cfg.profile || 0, search: state.search, order: state.order, sort: state.sort, page_nr: state.page };
            if (state.only) { p.only = onlyIds(state.only); }
            for (var k in extra) { p[k] = extra[k]; }
            return p;
        }
        function key(r) { return r.type + '-' + r.id + '-' + r.clang; }
        var FN = { title: 'Titel', desc: 'Beschr.', h1: 'H1' };
        /* ids of the entries affected by duplicates (field: 'any' or title|desc|h1); '0' = none, so the server shows an empty list */
        function onlyIds(field) {
            var ids = {};
            Object.keys(dupMap).forEach(function (k) { if (field === 'any' || dupMap[k][field]) { ids[k.split('-')[1]] = 1; } });
            return Object.keys(ids).join(',') || '0';
        }
        /* the duplicate groups of one entry, without the entry itself (for the detail view) */
        function dupsOf(r) {
            var out = [];
            dupGroups.forEach(function (g) {
                var others = g.items.filter(function (i) { return !(i.id === r.id && i.clang === r.clang); });
                if (others.length < g.items.length) { out.push({ field: g.field, text: g.text, items: others }); }
            });
            return out;
        }
        function dupMark(r) {
            var f = dupMap[key(r)];
            return f ? '<div class="sc-dupmark">doppelt: ' + Object.keys(f).map(function (x) { return FN[x]; }).join(', ') + '</div>' : '';
        }

        /* ---- eine Zeile ---- */
        function cell(cls, html, label) { return '<td class="sc-c-' + cls + '" data-title="' + esc(label) + '">' + html + '</td>'; }
        function list(a) { return a && a.length ? a.map(esc).join('<br><br>') : '<span class="sc-warnc">fehlt</span>'; }
        function rowHtml(r) {
            var L = cfg.labels, c = '';
            var edit = r.type === 'article' ? 'index.php?page=content/edit&article_id=' + parseInt(r.id, 10) + '&language=' + parseInt(r.clang, 10) + '&mode=edit' : '';
            var name = edit ? '<a href="' + edit + '" target="_blank"' + (r.online ? '' : ' class="rex-offline"') + '>' + esc(r.name) + '</a>' : esc(r.name);
            var html = '<td class="sc-c-id">' + esc(r.id) + '</td><td class="sc-c-name" data-title="' + esc(L.name) + '">' + name + '<br><span class="sc-url">' + esc(r.url) + '</span>' + dupMark(r) + '</td>';
            var has = r.checked && !(r.state && (r.state.error || r.state.notfound || r.state.redirect || r.state.empty));
            var dash = '<span class="sc-small">-</span>';
            cfg.columns.forEach(function (col) {
                if (col === 'title') { html += cell('title', has ? (r.title ? esc(r.title) : '<span class="sc-warnc">fehlt</span>') : dash, L.title); }
                else if (col === 'desc') { html += cell('desc', has ? (r.desc ? esc(r.desc) : '<span class="sc-warnc">fehlt</span>') : dash, L.desc); }
                else if (col === 'h1') { html += cell('h1', has ? list(r.h1) : dash, L.h1); }
                else if (col === 'h2') { html += cell('h2', has && r.h2 && r.h2.length ? r.h2.map(esc).join('<br><br>') : dash, L.h2); }
                else if (col === 'links') { html += cell('links', has && r.links ? esc(r.links.int) + '/' + esc(r.links.ext) : dash, L.links); }
                else if (col === 'words') { html += cell('words', has && r.words != null ? esc(r.words) : dash, L.words); }
                else if (col === 'wdf') { html += cell('wdf', has && r.wdf && r.wdf.length ? r.wdf.map(function (x) { return esc(x.word) + ' (' + esc(x.count) + ')'; }).join('<br>') : dash, L.wdf); }
            });
            var res;
            if (!r.checked) { res = '<span class="sc-small">Noch nicht geprüft.</span>'; }
            else if (!has) { res = '<span class="sc-warnc">' + esc(stateLine(r.state)) + '</span>'; }
            else {
                var cn = r.counts || {};
                res = '<div class="sc-resrow">' + SeoCU.ring(r.score) + '<div><b>' + r.score + '/100</b>' + (r.stale ? '<div class="sc-stale">veraltet</div>' : '') +
                    '<div class="sc-small">' + esc(cn.error || 0) + ' Fehler · ' + esc(cn.warn || 0) + ' Hinweise</div>' +
                    (cfg.flesch && r.flesch != null ? '<div class="sc-small">Lesbarkeit: ' + esc(r.flesch) + '</div>' : '') + '</div></div>' +
                    '<a href="#" class="sc-open">Details …</a> <span class="sc-small">' + SeoCU.ago(r.ts) + '</span>';
            }
            html += '<td class="sc-c-res" data-title="' + esc(L.result) + '">' + res + '</td>';
            html += '<td class="sc-c-kw" data-title="' + esc(L.keyword) + '"><div class="sc-kw-row"><input class="rex-input sc-kw" type="text" maxlength="255" value="' + esc(r.keyword) + '" placeholder="' + esc(L.keyword) + '">' +
                '<a class="rex-button sc-go" title="' + esc(L.refresh) + '"><i class="rex-icon fa-refresh"></i></a></div></td>';

            return html;
        }
        function stateLine(s) {
            var M = SeoCU.messages().state;
            return s.error ? M.error.replace('{message}', s.error) : s.notfound ? M.notfound : s.redirect ? M.redirect : s.empty ? M.empty : '';
        }

        function fromReport(old, rep, keyword) {
            var m = rep.meta || {}, r = {};
            for (var k in old) { r[k] = old[k]; }
            r.keyword = keyword; r.checked = true; r.ts = rep.ts; r.score = rep.score; r.counts = rep.counts; r.state = rep.state || {}; r.stale = false;
            r.title = m.title ? m.title.text : ''; r.desc = m.desc ? m.desc.text : '';
            r.h1 = (m.headings && m.headings.h1) || []; r.h2 = (m.headings && m.headings.h2) || [];
            r.links = m.links || null; r.words = m.words != null ? m.words : null; r.flesch = m.flesch ? m.flesch.score : null; r.wdf = (rep.wdf || []).slice(0, 5);
            return r;
        }

        var dupTimer;
        function loadDupsLater() { clearTimeout(dupTimer); dupTimer = setTimeout(function () { if (typeof loadDups === 'function') { loadDups(); } }, 1500); }
        function redraw(r) {
            var tr = rowsEl.querySelector('tr[data-key="' + key(r) + '"]');
            rows[key(r)] = r;
            if (tr) { tr.innerHTML = rowHtml(r); tr.classList.remove('sc-busy'); }
            if (typeof loadDupsLater === 'function') { loadDupsLater(); }
        }

        /* ---- laden ---- */
        function load() {
            loader.style.display = '';
            SeoCU.api(cfg.api, Object.assign({ mode: 'list' }, params({}))).then(function (a) {
                loader.style.display = 'none';
                rows = {};
                if (!a.rows.length) { rowsEl.innerHTML = '<tr><td colspan="20" class="sc-center"> - ' + esc(cfg.labels.notfound) + ' - </td></tr>'; pagesEl.innerHTML = ''; info.textContent = ''; return; }
                rowsEl.innerHTML = a.rows.map(function (r) { rows[key(r)] = r; return '<tr data-key="' + key(r) + '">' + rowHtml(r) + '</tr>'; }).join('');
                var n = Math.ceil(a.total / a.limit), html = '';
                if (n > 1) { for (var i = 0; i < n; i++) { html += '<span class="sc-nav' + (i === state.page ? ' sc-on' : '') + '" data-page="' + i + '">' + (i + 1) + '</span>'; } }
                pagesEl.innerHTML = html;
                info.textContent = a.total + ' Einträge';
            }).catch(function () { loader.style.display = 'none'; rowsEl.innerHTML = '<tr><td colspan="20" class="sc-warnc text-center">Die Liste konnte nicht geladen werden.</td></tr>'; });
        }

        /* ---- einzelne Prüfung ---- */
        function checkOne(tr, force) {
            var r = rows[tr.getAttribute('data-key')];
            tr.classList.add('sc-busy');
            var kw = q(tr, '.sc-kw').value;
            return SeoCU.api(cfg.api, { mode: 'check', type: r.type, id: r.id, clang: r.clang, keyword: kw, force: force ? 1 : 0 }).then(function (a) {
                if (a.report && !a.state) { var x = fromReport(r, a.report, kw); x.report = a.report; redraw(x); } else { tr.classList.remove('sc-busy'); }
                return a;
            }).catch(function () { tr.classList.remove('sc-busy'); return { ok: false }; });
        }

        rowsEl.addEventListener('click', function (e) {
            var tr = e.target.closest('tr[data-key]');
            if (!tr) { return; }
            if (e.target.closest('.sc-go')) { checkOne(tr, true); }
            if (e.target.closest('.sc-open')) {
                e.preventDefault();
                var r = rows[tr.getAttribute('data-key')];
                SeoCU.api(cfg.api, { mode: 'get', type: r.type, id: r.id, clang: r.clang }).then(function (a) {
                    if (a.report) { tr.setAttribute('data-name', r.name); tr.setAttribute('data-id', r.id); SeoCU.openModal({ root: tr, report: a.report, id: r.id, type: cfg.type, dups: dupsOf(r) }); }
                });
            }
        });
        rowsEl.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' && e.target.classList.contains('sc-kw')) { e.preventDefault(); checkOne(e.target.closest('tr'), true); }
        });
        pagesEl.addEventListener('click', function (e) { var n = e.target.getAttribute('data-page'); if (n !== null) { state.page = parseInt(n, 10); load(); w.scrollTo({ top: 0, behavior: 'smooth' }); } });

        /* ---- Suche, Sortierung ---- */
        var timer;
        q(root, '.sc-search').addEventListener('input', function () { clearTimeout(timer); var v = this.value; timer = setTimeout(function () { state.search = v; state.page = 0; load(); }, 300); });
        q(root, '.sc-reset').addEventListener('click', function () { q(root, '.sc-search').value = ''; state.search = ''; state.page = 0; load(); });
        Array.prototype.forEach.call(root.querySelectorAll('.sc-sort'), function (a) {
            a.addEventListener('click', function (e) {
                e.preventDefault();
                var s = a.getAttribute('data-sort');
                state.order = state.sort === s && state.order === 'asc' ? 'desc' : 'asc';
                state.sort = s; state.page = 0; load();
            });
        });

        /* ---- Warteschlange ---- */
        var bar = q(root, '.sc-queue'), btn = q(root, '.sc-all'), stop = q(root, '.sc-stop'), prog = q(root, '.sc-qprog'), qtext = q(root, '.sc-qtext');
        btn.addEventListener('click', function () {
            if (queue) { return; }
            SeoCU.api(cfg.api, Object.assign({ mode: 'ids' }, params({}))).then(function (a) {
                var onlyOpen = q(root, '.sc-onlyopen').checked, now = Date.now() / 1000;
                var todo = a.rows.filter(function (r) { return !onlyOpen || !r.checked || r.stale || now - r.checked > 7 * 86400; });
                if (!todo.length) { qtext.textContent = 'Es gibt nichts zu prüfen: alle Ergebnisse sind aktuell.'; bar.style.display = ''; return; }
                run(todo);
            });
        });
        stop.addEventListener('click', function () { if (queue) { queue.stopped = true; } });

        function run(todo) {
            queue = { stopped: false, i: 0, errors: 0, start: Date.now() };
            bar.style.display = ''; btn.disabled = true; stop.style.display = '';
            (function next() {
                var done = queue.i, total = todo.length;
                prog.style.width = Math.round(100 * done / total) + '%';
                if (queue.stopped || done >= total) { return finish(done, total, queue.stopped ? 'angehalten' : 'fertig'); }
                var left = done ? Math.round((Date.now() - queue.start) / done * (total - done) / 1000) : null;
                qtext.textContent = done + ' von ' + total + (left !== null ? ' · noch etwa ' + (left > 90 ? Math.round(left / 60) + ' Min.' : left + ' s') : '');
                var item = todo[done], tr = rowsEl.querySelector('tr[data-key="' + cfg.type + '-' + item.id + '-' + item.clang + '"]');
                var rn = tr && rows[tr.getAttribute('data-key')]; if (rn && rn.name) { qtext.textContent += ' · prüfe: ' + rn.name; }
                if (tr) { tr.classList.add('sc-busy'); }
                SeoCU.api(cfg.api, { mode: 'check', type: cfg.type, id: item.id, clang: item.clang, force: 1 }).then(function (a) {
                    if (tr) { tr.classList.remove('sc-busy'); tr.classList.add('sc-flash'); setTimeout(function () { tr.classList.remove('sc-flash'); }, 1500); }
                    var bad = !a.ok || a.state === 'backoff' || a.state === 'busy' || (a.report && a.report.state && a.report.state.error);
                    if (bad) { queue.errors++; } else { queue.errors = 0; if (tr && a.report) { var r = rows[tr.getAttribute('data-key')]; redraw(fromReport(r, a.report, r.keyword)); } }
                    if (queue.errors >= 3 || a.state === 'backoff') { return finish(done + 1, total, 'angehalten: der Server antwortet nicht zuverlässig'); }
                    queue.i++;
                    /* pause only after a real fetch and only if more entries follow; cached answers cost the server nothing */
                    var wait = (a.cached || queue.i >= total) ? 0 : cfg.delay;
                    if (wait) { qtext.textContent = queue.i + ' von ' + total + ' geprüft · Pause ' + Math.round(wait / 1000) + ' s zur Schonung des Servers'; }
                    setTimeout(next, wait);
                }).catch(function () { finish(done, total, 'angehalten: Verbindungsfehler'); });
            }());
        }
        function finish(done, total, why) {
            qtext.textContent = done + ' von ' + total + ' geprüft - ' + why;
            btn.disabled = false; stop.style.display = 'none'; queue = null;
        }

        /* ---- Doppelte Inhalte ---- */
        var dupBtn = q(root, '.sc-dups'), dupBox = q(root, '.sc-dupbox'), onlyBox = q(root, '.sc-onlydups'), onlyWrap = q(root, '.sc-onlydups-wrap');
        var dupShown = 10;

        /* the same set of entries can collide in several fields: one card per set instead of one per text */
        function clusters() {
            var map = {};
            dupGroups.forEach(function (g) {
                var ks = g.items.map(function (i) { return cfg.type + '-' + i.id + '-' + i.clang; }).sort().join('|');
                var c = map[ks] || (map[ks] = { items: g.items, fields: {} });
                c.fields[g.field] = g.text;
            });
            return Object.keys(map).map(function (k) { return map[k]; }).sort(function (a, b) { return b.items.length - a.items.length || Object.keys(b.fields).length - Object.keys(a.fields).length; });
        }
        function itemLink(i) {
            var label = esc(i.name) + ' <span class="sc-small">#' + i.id + '</span>';
            return cfg.type === 'article' ? '<a class="sc-dupitem" href="index.php?page=content/edit&amp;article_id=' + i.id + '&amp;language=' + i.clang + '&amp;mode=edit" target="_blank">' + label + '</a>' : '<span class="sc-dupitem">' + label + '</span>';
        }
        function renderDups() {
            var cnt = { title: 0, desc: 0, h1: 0 };
            dupGroups.forEach(function (g) { cnt[g.field]++; });
            var entries = Object.keys(dupMap).length;
            dupBtn.textContent = 'Doppelte Inhalte' + (entries ? ' (' + entries + ')' : '');
            onlyWrap.style.display = entries ? '' : 'none';
            if (!entries && onlyBox.checked) { onlyBox.checked = false; state.only = ''; load(); }
            if (dupBox.style.display === 'none') { return; }
            var cl = clusters();
            var chips = ['title', 'desc', 'h1'].map(function (f) {
                return cnt[f] ? '<a href="#" class="sc-dupchip sc-dup-' + f + '" data-field="' + f + '" title="Liste auf diese Einträge filtern">' + cnt[f] + 'x ' + FN[f] + '</a>' : '';
            }).join(' ');
            var head = '<div class="sc-duphead"><b>Doppelte Inhalte</b><span class="sc-small">' + entries + ' Einträge betroffen</span>' + chips + '<a href="#" class="sc-dupclose">schließen</a></div>';
            var body = cl.length ? cl.slice(0, dupShown).map(function (c) {
                var names = c.items.slice(0, 3).map(function (i) { return esc(i.name); }).join(', ') + (c.items.length > 3 ? ' +' + (c.items.length - 3) : '');
                var marks = Object.keys(c.fields).map(function (f) { return '<span class="sc-dupchip sc-dup-' + f + '">' + FN[f] + '</span>'; }).join(' ');
                var texts = Object.keys(c.fields).map(function (f) { return '<div class="sc-dupt"><span class="sc-dupchip sc-dup-' + f + '">' + FN[f] + '</span> ' + esc(c.fields[f]) + '</div>'; }).join('');
                return '<details class="sc-dupg"><summary><span class="sc-dupnames">' + names + '</span> ' + marks + '</summary>' + texts + '<div class="sc-dupi">' + c.items.map(itemLink).join('') + '</div></details>';
            }).join('') + (cl.length > dupShown ? '<div class="sc-dupmore"><a href="#" class="sc-dupmorebtn">weitere ' + (cl.length - dupShown) + ' anzeigen</a></div>' : '') : '<p class="sc-dupnone">Keine doppelten Titel, Beschreibungen oder H1 gefunden.</p>';
            dupBox.innerHTML = head + body;
        }
        function markRows() {
            Array.prototype.forEach.call(rowsEl.querySelectorAll('tr[data-key]'), function (tr) {
                var r = rows[tr.getAttribute('data-key')], cellEl = r && tr.querySelector('.sc-c-name');
                if (!cellEl) { return; }
                var old = cellEl.querySelector('.sc-dupmark'); if (old) { old.remove(); }
                cellEl.insertAdjacentHTML('beforeend', dupMark(r));
            });
        }
        function loadDups() {
            return SeoCU.api(cfg.api, { mode: 'dups', type: cfg.type }).then(function (a) {
                dupGroups = a.groups || []; dupMap = {};
                dupGroups.forEach(function (g) { g.items.forEach(function (i) { var k = cfg.type + '-' + i.id + '-' + i.clang; (dupMap[k] = dupMap[k] || {})[g.field] = 1; }); });
                markRows(); renderDups();
            });
        }
        function filterBy(field) {
            state.only = field; state.page = 0; onlyBox.checked = true; load();
            root.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
        dupBtn.addEventListener('click', function () {
            if (dupBox.style.display !== 'none') { dupBox.style.display = 'none'; return; }
            dupBox.style.display = ''; dupShown = 10; dupBox.innerHTML = '<p class="sc-small sc-dupnone">Wird ausgewertet ...</p>';
            loadDups();
        });
        dupBox.addEventListener('click', function (e) {
            var chip = e.target.closest('a.sc-dupchip'), more = e.target.closest('.sc-dupmorebtn');
            if (e.target.closest('.sc-dupclose')) { e.preventDefault(); dupBox.style.display = 'none'; }
            if (chip) { e.preventDefault(); filterBy(chip.getAttribute('data-field')); }
            if (more) { e.preventDefault(); dupShown += 20; renderDups(); }
        });
        onlyBox.addEventListener('change', function () { state.only = onlyBox.checked ? 'any' : ''; state.page = 0; load(); });

        load();
        loadDups();   /* from the stored results only (no fetch): gives the count, the marks and the filter */
    };
    // Start auf der Übersichtsseite: die Einstellungen stehen im Attribut data-config
    function start() {
        var root = d.getElementById('sc-list');
        if (!root || root.__scList || !root.getAttribute('data-config')) { return; }
        root.__scList = true;
        try { SeoCU.initList(JSON.parse(root.getAttribute('data-config'))); } catch (e) { root.insertAdjacentHTML('afterbegin', '<p>Die Liste konnte nicht gestartet werden.</p>'); }
    }
    if (d.readyState === 'loading') { d.addEventListener('DOMContentLoaded', start); } else { start(); }
}(window, document));