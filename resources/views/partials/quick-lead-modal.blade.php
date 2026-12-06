<div class="modal fade" id="quickLeadModal" tabindex="-1" aria-labelledby="quickLeadModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="background: #1e1e1e; color: #ffffff; border-radius: 16px;">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold text-warning" id="quickLeadModalLabel">Бърза Оферта за 30 секунди</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Затвори"></button>
            </div>
            <div class="modal-body p-4">
                <p class="small mb-4" style="color: #e0e0e0 !important; font-size: 0.9rem;">Оставете вашите данни и ние ще се свържем с вас с персонална оферта и свободна дата.</p>
                
                <form action="{{ url('/submit-contact') }}" method="post">
                    @csrf
                    <div class="mb-3">
                        <label for="quick_service" class="form-label small fw-bold" style="color: #ffffff !important;">Вид Услуга</label>
                        <select class="form-select bg-dark text-white border-secondary" id="quick_service" name="orderType" required style="color: #ffffff !important; background-color: #2b2b2b !important;">
                            <option value="">Изберете услуга</option>
                            <option @selected(request()->is('weddings', 'svatbi/*')) value="Сватбено заснемане" data-estimate="{{ url('/weddings#calculator') }}" style="color: #fff; background: #222;">Сватбена фотография / видео</option>
                            <option @selected(request()->is('proms', 'abiturientski-bal-varna')) value="Абитуриентски бал" data-estimate="{{ url('/proms#calculator') }}" style="color: #fff; background: #222;">Абитуриентски бал</option>
                            <option value="Свето Кръщение" style="color: #fff; background: #222;">Свето Кръщение</option>
                            <option value="Портретна фотосесия" style="color: #fff; background: #222;">Портретна фотосесия</option>
                            <option value="Друго събитие" style="color: #fff; background: #222;">Друго събитие</option>
                        </select>
                        <a id="quickEstimate" class="text-warning" hidden>Разгледайте пакетите и изчислете цената</a>
                    </div>
                    <div class="mb-3">
                        <label for="quick_name" class="form-label small fw-bold" style="color: #ffffff !important;">Вашето Име *</label>
                        <input type="text" class="form-control bg-dark text-white border-secondary" id="quick_name" name="name" placeholder="напр. Иван Иванов" required>
                    </div>
                    <div class="mb-3">
                        <label for="quick_phone" class="form-label small fw-bold" style="color: #ffffff !important;">Телефон за връзка *</label>
                        <input type="tel" class="form-control bg-dark text-white border-secondary" id="quick_phone" name="phone" placeholder="напр. 0888 123 456" required>
                    </div>
                    <div class="form-check mb-4">
                        <input class="form-check-input" type="checkbox" name="gdpr_consent" id="quick_gdpr" value="1" required>
                        <label class="form-check-label small" for="quick_gdpr" style="color: #e0e0e0 !important;">
                            Съгласен съм с <a href="{{ route('legal.privacy') }}" class="text-warning text-decoration-none" target="_blank">Политиката за поверителност</a>
                        </label>
                    </div>
                    <button type="submit" class="btn w-100 py-3 fw-bold text-dark" style="background: linear-gradient(135deg, #d4af37 0%, #aa820a 100%); border-radius: 30px;">
                        Вземи Оферта Сега
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

@push('scripts')
    <script>
        const quickService = document.getElementById('quick_service');
        const quickEstimate = document.getElementById('quickEstimate');
        function showQuickEstimate() {
            const url = quickService.selectedOptions[0]?.dataset.estimate;
            quickEstimate.hidden = !url;
            if (url) quickEstimate.href = url;
            else quickEstimate.removeAttribute('href');
        }
        quickService.addEventListener('change', showQuickEstimate);
        quickEstimate.addEventListener('click', () => {
            window.bootstrap?.Modal.getInstance(document.getElementById('quickLeadModal'))?.hide();
        });
        showQuickEstimate();
    </script>
@endpush
