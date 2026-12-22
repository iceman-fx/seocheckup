/* SEO-CheckUp 1.8 - Sidebar, Detailansicht (Modal), SERP-Vorschau, WDF-Liste.
   Alle Texte kommen als Meldungs-IDs vom Server (window.seocuMessages), das Ergebnis ist reines JSON. */
(function (w, d) {
    'use strict';

    /* die Texte stehen erst nach dem Laden dieses Skripts auf der Seite (Inline-Skript beim Panel): immer beim Aufruf lesen */
    var SeoCU = w.SeoCU = w.SeoCU || {};
    /* Texte und Grenzwerte stehen als JSON-Block (script type="application/json") auf der Seite, damit keine Inline-Skripte nötig sind */
    var DATA = null;
    function data() {
        if (!DATA) { var el = d.getElementById('seocu-data'); try { DATA = el ? JSON.parse(el.textContent) : {}; } catch (e) { DATA = {}; } }
        return DATA;
    }
    function mm() { return data().messages || { f: {}, group: {}, state: {}, flesch: {} }; }
    SeoCU.messages = mm;
    SeoCU.config = function () { return data().config || {}; };

    function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
    function fmt(tpl, p) {
        return String(tpl || '').replace(/\{(\w+)\}/g, function (m, k) {
            var v = p && p[k];
            if (k === 'grade') { return mm().flesch[v] || v; }
            return Array.isArray(v) ? v.join(', ') : (v == null ? '' : v);
        });
    }
    function q(el, sel) { return el.querySelector(sel); }
    function qa(el, sel) { return Array.prototype.slice.call(el.querySelectorAll(sel)); }

    /* ---------- Meldung eines Befunds ---------- */
    function msg(f) {
        var m = mm().f[f.id] || [f.id, ''];
        return { text: fmt(m[0], f.p), tip: f.s === 'ok' || f.s === 'info' ? '' : fmt(m[1], f.p) };
    }
    SeoCU.msg = msg;

    /* ---------- API ---------- */
    SeoCU.api = function (base, params) {
        // "clang" is read by REDAXO itself on every request: 0 or a wrong value stops the backend, so it is only sent when it is a real language
        var url = base + '&' + Object.keys(params).filter(function (k) { return !(k === 'clang' && !parseInt(params[k], 10)); })
            .map(function (k) { return k + '=' + encodeURIComponent(params[k]); }).join('&');
        return fetch(url, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.json(); });
    };

    /* ---------- Gesamtwert ---------- */
    function color(score) { return score >= 80 ? '#2d8a4e' : score >= 60 ? '#e0a100' : '#c0392b'; }
    function label(score) { return score >= 80 ? 'Gut' : score >= 60 ? 'Verbesserungsbedarf' : 'Kritisch'; }
    SeoCU.color = color;

    function ring(score) {
        score = Math.max(0, Math.min(100, parseInt(score, 10) || 0));
        return '<div class="sc-ring" data-sc-style="--v:' + score + ';--c:' + color(score) + '"><span>' + score + '</span></div>';
    }
    SeoCU.ring = ring;

    function stateText(report, answer) {
        var s = (report && report.state) || {}, out = [];
        Object.keys(s).forEach(function (k) {
            if (mm().state[k]) { out.push(fmt(mm().state[k], { message: s[k] === true ? '' : s[k] })); }
        });
        if (answer && answer.state && mm().state[answer.state]) { out.push(fmt(mm().state[answer.state], answer)); }
        return out;
    }

    var ORDER = { error: 0, warn: 1, info: 2, ok: 3 };
    function issues(report) {
        return report.findings.filter(function (f) { return f.s !== 'ok'; })
            .sort(function (a, b) { return (ORDER[a.s] - ORDER[b.s]) || (b.w - a.w); });
    }
    function dot(s) { return '<i class="sc-dot sc-' + s + '"></i>'; }
    function line(f) {
        var m = msg(f);
        return '<div class="sc-issue">' + dot(f.s) + '<span><b>' + esc(m.text) + '</b>' + (m.tip ? '<small>' + esc(m.tip) + '</small>' : '') + '</span></div>';
    }
    SeoCU.line = line;

    function ago(ts) {
        var s = Math.max(0, Math.round(Date.now() / 1000 - ts));
        if (s < 60) { return 'gerade eben'; }
        if (s < 3600) { return 'vor ' + Math.round(s / 60) + ' Min.'; }
        if (s < 86400) { return 'vor ' + Math.round(s / 3600) + ' Std.'; }
        return 'vor ' + Math.round(s / 86400) + ' Tagen';
    }
    SeoCU.ago = ago;

    /* ---------- Sidebar ---------- */
    function Panel(root) {
        this.root = root;
        this.api = root.getAttribute('data-api');
        this.type = root.getAttribute('data-type') || 'article';
        this.id = root.getAttribute('data-id');
        this.clang = root.getAttribute('data-clang');
        this.auto = root.getAttribute('data-auto') === '1';
        this.report = null;
        this.stale = false;
        this.busy = false;
        this.timer = null;
        this.retries = 0;
        this.bind();
        this.load();
    }

    Panel.prototype.params = function (extra) {
        var p = { type: this.type, id: this.id, clang: this.clang };
        for (var k in extra) { p[k] = extra[k]; }
        return p;
    };

    /* ring, rating and change against the last check (sidebar and detail view) */
    function scoreBlock(rep) {
        var open = issues(rep), ok = rep.findings.filter(function (f) { return f.s === 'ok'; }), delta = '';
        if (rep.prev != null && rep.prev !== rep.score) {
            var dlt = rep.score - rep.prev;
            delta = '<div class="sc-delta ' + (dlt > 0 ? 'sc-up' : 'sc-down') + '">' + (dlt > 0 ? '▲ besser' : '▼ schlechter') + ' (' + rep.prev + ' → ' + rep.score + ')</div>';
        }
        return '<div class="sc-score">' + ring(rep.score) + '<div><b>' + label(rep.score) + '</b>' + delta +
            '<div class="sc-small">' + open.filter(function (f) { return f.s !== 'info'; }).length + ' Hinweise · ' + ok.length + ' bestanden</div></div></div>';
    }

    /* note about other entries with the same title, description or H1 */
    var DUPNAME = { title: 'Seitentitel', desc: 'Beschreibung', h1: 'H1' };
    function dupBlock(dups, type) {
        if (!dups || !dups.length) { return ''; }
        var seen = {}, links = [];
        dups.forEach(function (g) { g.items.forEach(function (i) { var k = i.id + '-' + i.clang; if (!seen[k]) { seen[k] = 1; links.push(i); } }); });
        var what = dups.map(function (g) { return DUPNAME[g.field]; }).join(', ');
        var li = links.slice(0, 5).map(function (i) {
            var lab = esc(i.name);
            return type === 'article' ? '<a href="index.php?page=content/edit&amp;article_id=' + i.id + '&amp;language=' + i.clang + '&amp;mode=edit" target="_blank">' + lab + '</a>' : lab;
        }).join(', ') + (links.length > 5 ? ' +' + (links.length - 5) : '');
        return '<div class="sc-dupnote"><b>Doppelter Inhalt</b> (' + esc(what) + ')<div class="sc-small">auch bei: ' + li + '</div></div>';
    }
    SeoCU.dupBlock = dupBlock;

    Panel.prototype.bind = function () {
        var self = this, r = this.root;
        q(r, '.sc-go').addEventListener('click', function () { self.check(true); });
        q(r, '.sc-kw').addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); self.check(true); } });
        var sw = q(r, '.sc-auto');
        sw.checked = this.auto;
        sw.addEventListener('change', function () {
            self.auto = sw.checked;
            SeoCU.api(self.api, { mode: 'auto', value: self.auto ? 1 : 0 });
            if (self.auto && self.needsCheck()) { self.schedule(); }
            self.render();
        });
        q(r, '.sc-details').addEventListener('click', function () { SeoCU.openModal(self); });
    };

    Panel.prototype.needsCheck = function () { return !this.report || this.stale || w.seocuChanged === true; };

    Panel.prototype.load = function () {
        var self = this;
        SeoCU.api(this.api, this.params({ mode: 'get' })).then(function (a) {
            self.take(a);
            if (self.auto && self.needsCheck()) { self.schedule(); }
        }).catch(function () { self.setState('Das gespeicherte Ergebnis konnte nicht geladen werden.'); });
    };

    /* mehrere Auslöser kurz hintereinander werden zu einer Prüfung */
    Panel.prototype.schedule = function () {
        var self = this;
        clearTimeout(this.timer);
        this.setState('Änderung erkannt - Prüfung gleich ...');
        this.timer = setTimeout(function () { self.check(false); }, 1500);
    };

    Panel.prototype.check = function (force) {
        var self = this;
        if (this.busy) { return; }
        this.busy = true;
        this.root.classList.add('sc-busy');
        this.setState('<span class="sc-live"></span>Live-Prüfung läuft ...', true);
        SeoCU.api(this.api, this.params({ mode: 'check', force: (force || w.seocuChanged === true) ? 1 : 0, keyword: q(this.root, '.sc-kw').value })).then(function (a) {
            self.busy = false;
            self.root.classList.remove('sc-busy');
            self.take(a);
            w.seocuChanged = false;
            if (a.state === 'busy' && self.retries++ < 3) { setTimeout(function () { self.check(false); }, 4000); } else { self.retries = 0; }
        }).catch(function () {
            self.busy = false;
            self.root.classList.remove('sc-busy');
            self.setState('Die Prüfung ist fehlgeschlagen.');
        });
    };

    Panel.prototype.take = function (a) {
        this.answer = a;
        if (a.report) { this.report = a.report; }
        this.stale = !!a.stale;
        if (typeof a.keyword === 'string') { q(this.root, '.sc-kw').value = a.keyword; }
        this.render();
    };

    Panel.prototype.setState = function (html, raw) {
        q(this.root, '.sc-state').innerHTML = raw ? html : esc(html);
    };

    Panel.prototype.render = function () {
        var r = this.root, rep = this.report, a = this.answer || {};
        var texts = stateText(rep, a);
        var body = q(r, '.sc-body');
        var stale = (this.stale || w.seocuChanged === true) && !this.auto && !this.busy;
        if (!this.busy) {
            this.setState(stale ? '<span class="sc-stale">Ergebnis veraltet</span> - mit ↻ neu prüfen' : texts.map(esc).join(' '), true);
        }
        if (!rep || (rep.state && (rep.state.error || rep.state.notfound || rep.state.redirect || rep.state.empty))) {
            body.innerHTML = rep ? '' : '<p class="sc-hint">Noch nicht geprüft.</p>';
            q(r, '.sc-foot').textContent = '';
            q(r, '.sc-details').style.display = rep ? 'none' : 'none';
            return;
        }
        var open = issues(rep), ok = rep.findings.filter(function (f) { return f.s === 'ok'; });
        body.innerHTML = scoreBlock(rep) +
            dupBlock(a.dups, this.type) +
            '<div class="sc-issues">' + open.map(line).join('') + '</div>' +
            (ok.length ? '<details class="sc-okbox"><summary>' + ok.length + ' bestandene Prüfungen</summary>' + ok.map(line).join('') + '</details>' : '');
        q(r, '.sc-details').style.display = '';
        var f = rep.meta && rep.meta.fetch;
        q(r, '.sc-foot').innerHTML = '<span>geprüft ' + ago(rep.ts) + '</span>' + (f ? '<span>Abruf ' + (f.ms / 1000).toFixed(1).replace('.', ',') + ' s · ' + Math.round(f.bytes / 1024) + ' KB</span>' : '');
    };

    SeoCU.Panel = Panel;

    /* ---------- SERP-Vorschau mit echter Textbreite ---------- */
    var cv = d.createElement('canvas').getContext('2d');
    function wpx(txt, font) { cv.font = font; return cv.measureText(txt).width; }
    function cutLine(txt, font, max) {
        if (wpx(txt, font) <= max) { return { t: txt, cut: false }; }
        var lo = 0, hi = txt.length;
        while (lo < hi) { var m = (lo + hi + 1) >> 1; if (wpx(txt.slice(0, m).replace(/\s+$/, '') + '…', font) <= max) { lo = m; } else { hi = m - 1; } }
        return { t: txt.slice(0, lo).replace(/\s+$/, '') + '…', cut: true };
    }
    function wrap(txt, font, max, lines) {
        var words = txt.split(/\s+/).filter(Boolean), out = [], cur = '', i;
        for (i = 0; i < words.length; i++) {
            var n = cur ? cur + ' ' + words[i] : words[i];
            if (wpx(n, font) <= max) { cur = n; } else { out.push(cur); cur = words[i]; if (out.length === lines) { break; } }
        }
        var over = out.length >= lines && i < words.length;
        if (out.length < lines && cur) { out.push(cur); }
        out = out.slice(0, lines);
        if (over) { var last = out[lines - 1]; while (wpx(last + '…', font) > max && last.length) { last = last.slice(0, -1).replace(/\s+$/, ''); } out[lines - 1] = last + '…'; }
        return { t: out.join(' '), cut: over };
    }

    function serpHtml(title, desc, kw, host, path, mobile, cfg) {
        var tf = '20px Arial', df = '14px Arial', tmax = cfg.titlePx || 600, dmax = mobile ? 340 : (cfg.descPx || 600), dl = mobile ? 3 : (cfg.descLines || 2);
        var tw = wpx(title, tf), ct = mobile ? wrap(title, tf, 340, 2) : cutLine(title, tf, tmax);
        var dw = wpx(desc, df), cd = wrap(desc, df, dmax, dl), h = esc(cd.t);
        /* one pass for all keywords: a second pass would also match inside the <b> tags of the first */
        var kws = (kw || '').split(/\s+/).filter(Boolean).map(function (k) { return esc(k).replace(/[.*+?^${}()|[\]\\]/g, '\\$&'); });
        if (kws.length) { h = h.replace(new RegExp('(' + kws.join('|') + ')', 'gi'), '<b>$1</b>'); }
        var crumb = esc(host) + (path ? ' › ' + esc(path.split('/').filter(Boolean).join(' › ')) : '');
        return {
            html: '<div class="sc-serp' + (mobile ? ' sc-mobile' : '') + '"><div class="sc-site"><div class="sc-fav">' + esc((host || '?').charAt(0).toUpperCase()) + '</div><div><div>' + esc(host) + '</div><div class="sc-crumb">https://' + crumb + '</div></div></div>' +
                '<div class="sc-t">' + esc(ct.t) + '</div><div class="sc-d">' + h + '</div></div>',
            tpx: '<span class="' + (tw <= tmax || mobile ? 'sc-okc' : 'sc-warnc') + '">Titel: ' + Math.round(tw) + ' px' + (mobile ? '' : ' von ' + tmax + ' px') + (ct.cut ? ' - wird abgeschnitten' : ' - passt') + '</span>',
            dpx: '<span class="' + (cd.cut ? 'sc-warnc' : 'sc-okc') + '">Beschreibung: ' + Math.round(dw) + ' px bei ' + dl + ' Zeilen à ' + dmax + ' px' + (cd.cut ? ' - wird abgeschnitten' : ' - passt') + '</span>'
        };
    }

    /* ---------- Detailansicht ---------- */
    var GROUPS = {
        ov: ['title', 'desc', 'url'], content: ['head', 'content', 'image', 'link', 'read'], tech: ['tech', 'og'], keyword: ['keyword']
    };
    function groupList(rep, groups) {
        var html = '';
        groups.forEach(function (g) {
            var list = rep.findings.filter(function (f) { return f.g === g; });
            if (!list.length) { return; }
            html += '<h4 class="sc-gh">' + esc(mm().group[g] || g) + '</h4>' + list.map(line).join('');
        });
        return html || '<p class="sc-hint">Keine Daten.</p>';
    }

    function wdfView(rep, back) {
        var rows = rep.wdf || [];
        if (!rows.length) { return '<p class="sc-hint">Keine WDF-Analyse vorhanden.</p>'; }
        var max = Math.max.apply(null, rows.map(function (r) { return parseFloat(r.wdf); })) || 1;
        return (back ? '<p><a href="#" class="sc-wdfback">← zurück</a></p>' : '') +
            '<table class="sc-wdf"><thead><tr><th>Keyword</th><th>Anzahl</th><th title="Within-document Frequency">WDF</th><th title="Keyword-Dichte">KD %</th><th></th></tr></thead><tbody>' +
            rows.map(function (r) {
                return '<tr><td>' + esc(r.word) + '</td><td>' + esc(r.count) + '</td><td>' + esc(r.wdf) + '</td><td>' + esc(r.kd) + '</td><td class="sc-bar"><i data-sc-style="width:' + Math.round(100 * parseFloat(r.wdf) / max) + '%"></i></td></tr>';
            }).join('') + '</tbody></table>';
    }

    SeoCU.openModal = function (panel, startTab) {
        var rep = panel.report;
        if (!rep) { return; }
        var m = d.getElementById('seocu-modal');
        if (!m) { return; }
        if (m.parentNode !== d.body) { d.body.appendChild(m); }
        var cfg = SeoCU.config();
        var kw = q(panel.root, '.sc-kw').value;
        var title = (rep.meta.title && rep.meta.title.text) || '', desc = (rep.meta.desc && rep.meta.desc.text) || '';
        var f = rep.meta.fetch || {};
        var host = '', path = '';
        try { var u = new URL(f.url); host = u.host; path = u.pathname; } catch (e) { host = ''; }
        var wdfTop = (rep.wdf || []).slice(0, 5);

        var tabs = [['ov', 'Übersicht'], ['content', 'Inhalt'], ['tech', 'Technik']];
        if (kw) { tabs.push(['keyword', 'Keyword']); }
        tabs.push(['serp', 'SERP-Vorschau']);
        var start = startTab || 'ov';
        var head = '<div class="sc-tabs">' + tabs.map(function (t) { return '<div class="sc-tab' + (t[0] === start ? ' sc-on' : '') + '" data-t="' + t[0] + '">' + t[1] + '</div>'; }).join('') + '</div>';
        var pane = {
            serp: '<div class="sc-seg"><button type="button" class="sc-on" data-dev="d">Desktop</button><button type="button" data-dev="m">Mobil</button></div>' +
                '<label class="sc-small">Seitentitel</label><input class="rex-input sc-ti" value="' + esc(title) + '"><div class="sc-px sc-tpx"></div>' +
                '<label class="sc-small">Seitenbeschreibung</label><textarea class="rex-input sc-de" rows="2">' + esc(desc) + '</textarea><div class="sc-px sc-dpx"></div>' +
                '<div class="sc-serpbox"></div><p class="sc-small">Die Breite wird mit der Google-Schrift (Arial 20 px / 14 px) gemessen. Änderungen hier sind nur zum Ausprobieren und werden nicht gespeichert.</p>',
            ov: scoreBlock(rep) + dupBlock(panel.dups || (panel.answer && panel.answer.dups), panel.type || 'article') + groupList(rep, GROUPS.ov) + (rep.meta.words != null ? '<p class="sc-small">' + esc(rep.meta.words) + ' Wörter im Text</p>' : ''),
            content: groupList(rep, GROUPS.content) + (wdfTop.length ? '<h4 class="sc-gh">WDF Top 5 <a href="#" class="sc-wdflink">WDF-Liste mit Graph …</a></h4>' +
                '<table class="sc-wdf"><tbody>' + wdfTop.map(function (r) { return '<tr><td>' + esc(r.word) + '</td><td>' + esc(r.count) + '×</td><td>WDF ' + esc(r.wdf) + '</td><td>KD ' + esc(r.kd) + ' %</td></tr>'; }).join('') + '</tbody></table>' : ''),
            tech: groupList(rep, GROUPS.tech) + (f.ms != null ? '<h4 class="sc-gh">Abruf</h4><p class="sc-small">' + (f.ms / 1000).toFixed(1).replace('.', ',') + ' s · ' + Math.round(f.bytes / 1024) + ' KB (nur Information, keine Bewertung)</p>' : ''),
            keyword: groupList(rep, GROUPS.keyword)
        };
        var body = head + tabs.map(function (t) { return '<div class="sc-pane' + (t[0] === start ? '' : ' sc-hide') + '" data-p="' + t[0] + '">' + pane[t[0]] + '</div>'; }).join('');
        var name = panel.root.getAttribute('data-name') || '';
        q(m, '.modal-title').innerHTML = '<strong>' + esc(mm().title || 'SEO-CheckUp') + '</strong><br>' + esc(name) + ' [' + esc(panel.id) + ']';
        var mb = q(m, '.modal-body');
        mb.innerHTML = body;

        var mobile = false;
        function serp() {
            var s = serpHtml(q(mb, '.sc-ti').value, q(mb, '.sc-de').value, kw, host, path, mobile, cfg);
            q(mb, '.sc-serpbox').innerHTML = s.html;
            q(mb, '.sc-tpx').innerHTML = s.tpx;
            q(mb, '.sc-dpx').innerHTML = s.dpx;
        }
        serp();
        q(mb, '.sc-ti').addEventListener('input', serp);
        q(mb, '.sc-de').addEventListener('input', serp);
        qa(mb, '.sc-seg button').forEach(function (b) {
            b.addEventListener('click', function () {
                mobile = b.getAttribute('data-dev') === 'm';
                qa(mb, '.sc-seg button').forEach(function (x) { x.classList.toggle('sc-on', x === b); });
                serp();
            });
        });
        qa(mb, '.sc-tab').forEach(function (t) {
            t.addEventListener('click', function () {
                qa(mb, '.sc-tab').forEach(function (x) { x.classList.toggle('sc-on', x === t); });
                qa(mb, '.sc-pane').forEach(function (p) { p.classList.toggle('sc-hide', p.getAttribute('data-p') !== t.getAttribute('data-t')); });
            });
        });
        var link = q(mb, '.sc-wdflink');
        if (link) {
            link.addEventListener('click', function (e) {
                e.preventDefault();
                var content = q(mb, '[data-p="content"]'), saved = content.innerHTML;
                content.innerHTML = wdfView(rep, true);
                q(content, '.sc-wdfback').addEventListener('click', function (ev) { ev.preventDefault(); SeoCU.openModal(panel, 'content'); });
            });
        }
        if (m.showModal && !m.open) { m.showModal(); }
    };

    /* ---------- Start ---------- */
    /* Die Content-Security-Policy von REDAXO 6 verbietet style-Attribute im Markup: sie werden hier per CSSOM gesetzt */
    function applyStyles(root) {
        qa(root, '[data-sc-style]').forEach(function (el) {
            el.getAttribute('data-sc-style').split(';').forEach(function (decl) {
                var i = decl.indexOf(':');
                if (i > 0) { el.style.setProperty(decl.slice(0, i).trim(), decl.slice(i + 1).trim()); }
            });
            el.removeAttribute('data-sc-style');
        });
    }

    function init() {
        // anfangs verborgene Elemente (class sc-h): ab jetzt über style.display steuerbar
        qa(d, '.sc-h').forEach(function (el) { el.style.display = 'none'; el.classList.remove('sc-h'); });
        applyStyles(d.body);
        new MutationObserver(function () { applyStyles(d.body); }).observe(d.body, { childList: true, subtree: true });
        qa(d, '.sc-panel[data-api]').forEach(function (el) { if (!el.__sc) { el.__sc = new Panel(el); } });
        // Fenster der Detailansicht schließen: Knöpfe, Klick auf den Hintergrund (Escape schließt der Browser selbst)
        qa(d, 'dialog.seocu-modal').forEach(function (m) {
            qa(m, '.seocu-x, .seocu-close').forEach(function (b) { b.addEventListener('click', function () { m.close(); }); });
            m.addEventListener('click', function (e) { if (e.target === m) { m.close(); } });
        });
        // Einstellungen: einzelne Prüfungen nur bei "nur ausgewählte Prüfungen" einblenden
        qa(d, 'input[name="be_seo_checks_selection"]').forEach(function (r) {
            r.addEventListener('change', function () {
                var box = d.getElementById('checks_selection'), on = d.querySelector('input[name="be_seo_checks_selection"]:checked');
                if (box && on) { box.hidden = on.value !== 'checked'; }
            });
        });
    }
    if (d.readyState === 'loading') { d.addEventListener('DOMContentLoaded', init); } else { init(); }
}(window, document));
