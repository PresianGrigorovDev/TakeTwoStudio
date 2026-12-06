document.addEventListener('DOMContentLoaded', function () {
    const panel = document.getElementById('shareEstimate');
    const form = panel.closest('form');
    const options = Array.from(form.querySelectorAll('input.package-option, input.extra-option'));
    if (!form.querySelector('input.package-option:checked')) return;

    const feedback = panel.querySelector('[role="status"]');
    const fallback = panel.querySelector('input');
    const requested = new URLSearchParams(location.search).get('offer');
    if (requested) {
        const ids = new Set(requested.split(','));
        const selected = options.filter(option => ids.has(option.id));
        const team = selected.filter(option => option.dataset.category === 'team');
        const validPackage = form.id === 'promCalcForm'
            ? selected.filter(option => option.name === 'prom_package').length === 1
            : team.length === 2 && team[0].name !== team[1].name && team.some(option => Number(option.value) > 0);
        if (selected.length === ids.size && validPackage) {
            options.forEach(option => { option.checked = ids.has(option.id); });
            if (form.id === 'promCalcForm') calculatePromTotal();
            else calculateWeddingTotal();
            feedback.textContent = 'Заредихме споделения избор с актуалните цени. Можете да промените пакета и добавките.';
        } else {
            feedback.textContent = 'Споделеният избор вече не е наличен. Изберете от текущите пакети.';
        }
    }

    panel.hidden = false;
    panel.querySelector('button').addEventListener('click', async function () {
        const link = new URL(location.pathname, location.origin);
        link.searchParams.set('offer', options.filter(option => option.checked && !option.disabled).map(option => option.id).join(','));
        link.searchParams.set('utm_source', 'client_share');
        link.searchParams.set('utm_medium', 'referral');
        link.hash = 'calculator';
        fallback.hidden = true;
        try {
            await navigator.clipboard.writeText(link.href);
            feedback.textContent = 'Линкът към избраните услуги е копиран. Получателят ще види текущите цени преди личен промокод.';
        } catch {
            feedback.textContent = 'Копирайте линка към избраните услуги. Личният промокод остава извън него.';
            fallback.value = link.href;
            fallback.hidden = false;
            fallback.select();
        }
    });
    form.addEventListener('change', function () {
        feedback.textContent = '';
        fallback.hidden = true;
    });
});
