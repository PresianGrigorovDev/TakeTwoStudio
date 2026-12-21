<x-filament-panels::page>
    <x-filament::section>
        <div wire:ignore data-seo-center class="space-y-4">
            <p>Проверка на публичните страници на <strong>{{ request()->getHost() }}</strong>. Резултатите се сравняват с последната проверка в този браузър.</p>
            <x-filament::button type="button" data-run>Провери сайта</x-filament::button>
            <p role="status" aria-live="polite"></p>
            <div class="overflow-x-auto">
                <table class="w-full text-sm" style="text-align:left">
                    <thead><tr><th>Адрес</th><th>HTTP</th><th>Резултат</th><th>Промяна</th></tr></thead>
                    <tbody></tbody>
                </table>
            </div>
            <p class="text-sm">Проверката на robots.txt обхваща забрани за целия сайт. Наличието на llms.txt не доказва, че AI системите цитират сайта. Не се изпращат заявки към платени API.</p>
        </div>
    </x-filament::section>
    @script
    <script>
    {
        const panel = $wire.$el.querySelector('[data-seo-center]');
        const button = panel.querySelector('[data-run]');
        const status = panel.querySelector('[role=status]');
        const body = panel.querySelector('tbody');
        const key = 'seo-center-v1';
        const paths = ['/', '/za-nas', '/kontakti', '/blog', '/robots.txt', '/sitemap.xml', '/llms.txt', '/llms-full.txt'];
        const staging = location.hostname === 'lara.taketwostudio1603.com';

        function check(path, response, source) {
            if (!response.ok) return ['Провери HTTP отговора'];
            if (!source.trim()) return ['Празен отговор'];
            const issues = [];
            if (path === '/robots.txt') {
                if (!/^user-agent:/im.test(source)) return ['Невалиден robots.txt'];
                const groups = source.replace(/#.*$/gm, '').split(/\n\s*\n/);
                for (const bot of ['Googlebot', 'OAI-SearchBot']) {
                    const matches = name => groups.filter(group => group.split('\n').some(line =>
                        line.trim().toLowerCase().replace(/\s/g, '') === 'user-agent:' + name.toLowerCase()));
                    const specific = matches(bot);
                    if ((specific.length ? specific : matches('*')).some(group => /^disallow:\s*\/\s*$/im.test(group))) {
                        issues.push(bot + ' има забрана за /');
                    }
                }
            } else if (path === '/sitemap.xml') {
                const xml = new DOMParser().parseFromString(source, 'application/xml');
                if (!['sitemapindex','urlset'].includes(xml.documentElement.localName) || !xml.querySelector('loc')) issues.push('Невалиден или празен sitemap');
            } else if (path.endsWith('.txt')) {
                if (!response.headers.get('content-type')?.includes('text/plain') || /^\s*</.test(source)) issues.push('Очаква се текстов файл');
            } else {
                const doc = document.implementation.createHTMLDocument('');
                const template = doc.createElement('template');
                template.innerHTML = source;
                const page = template.content;
                const meta = name => page.querySelector('meta[name="'+name+'"]')?.content || '';
                if (!page.querySelector('title')?.textContent.trim()) issues.push('Липсва заглавие');
                if (!meta('description').trim()) issues.push('Липсва описание');
                if (page.querySelectorAll('h1').length !== 1) issues.push('H1: ' + page.querySelectorAll('h1').length);
                if (page.querySelector('link[rel=canonical]')?.getAttribute('href') !== location.origin + path) issues.push('Провери canonical');
                const robots = meta('robots') + ' ' + (response.headers.get('x-robots-tag') || '');
                const blocked = /\b(noindex|none)\b/i.test(robots);
                if (staging && !blocked) issues.push('Тестова страница без noindex');
                if (!staging && blocked) issues.push('Забранено индексиране');
                const missing = page.querySelectorAll('img:not([alt])').length;
                if (missing) issues.push('Без alt: ' + missing);
                const schema = page.querySelectorAll('script[type="application/ld+json"]');
                if (!schema.length) issues.push('Липсва JSON-LD');
                for (const item of schema) {
                    try { JSON.parse(item.textContent); } catch { issues.push('Невалиден JSON-LD'); break; }
                }
            }
            return issues;
        }

        button.onclick = async () => {
            if (button.disabled) return;
            button.disabled = true;
            body.replaceChildren();
            const results = {};
            let previous = {};
            try { previous = JSON.parse(localStorage.getItem(key)) || {}; } catch {}
            let warnings = 0;
            try {
                for (const path of paths) {
                    status.textContent = 'Проверявам ' + path;
                    let code = '—', issues = [];
                    try {
                        const res = await fetch(path, {credentials:'omit', cache:'no-store', redirect:'manual', signal:AbortSignal.timeout(10000)});
                        code = res.status || '3xx';
                        issues = res.type === 'opaqueredirect' ? ['Пренасочване'] : check(path, res, await res.text());
                    } catch { issues = ['Неуспешна проверка']; }
                    if (issues.length) warnings++;
                    const summary = issues.join(' · ') || 'OK';
                    results[path] = code + ' ' + summary;
                    const change = !previous[path] ? 'Първа проверка' : previous[path] === results[path] ? 'Без промяна' : 'Преди: ' + previous[path];
                    const row = body.insertRow();
                    for (const value of [path, code, summary, change]) {
                        const cell = row.insertCell();
                        cell.style.padding = '12px 12px 12px 0';
                        cell.textContent = value;
                    }
                }
                status.textContent = new Date().toLocaleString('bg-BG') + ' · Проверени: ' + paths.length + ' · За преглед: ' + warnings;
                try { localStorage.setItem(key, JSON.stringify(results)); } catch { status.textContent += ' · Без запазена история'; }
            } finally { button.disabled = false; }
        };
        button.click();
    }
    </script>
    @endscript
</x-filament-panels::page>
