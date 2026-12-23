@if(request()->is('weddings','proms','baptism','graduation','commercial','events','architectural','portrait'))
@php
    $commercial = request()->is('commercial');
    $calendarUrl = url('/booking') . '?service=' . request()->path();
    $studioPhone = \App\Support\Settings::phoneHref(\App\Support\Settings::phone());
@endphp
<style>
    #portfolio { scroll-margin-top: 85px }
    #mobileStickyBar { padding-bottom:calc(10px + env(safe-area-inset-bottom)) }
    #mobileStickyBar .mobile-sticky-btn-calc {
        padding:10px 3px; min-height:42px; display:flex; align-items:center;
        justify-content:center; font-size:clamp(11px,3.35vw,14px);
    }
    #mobileStickyBar .mobile-sticky-btn-call {flex:none}
    #bookingSheet {
        margin:auto auto 0; padding:0; width:min(100%,520px); max-width:100%;
        height:90vh; height:90dvh; max-height:100%; border:0; border-radius:18px 18px 0 0;
        background:white; overflow:hidden;
    }
    #bookingSheet[open] { display:flex; flex-direction:column }
    #bookingSheet::backdrop { background:#0009 }
    #bookingSheet header { display:flex; align-items:center; justify-content:space-between;
        background:#121212;color:#d4af37;padding:6px 6px 6px 18px;font-weight:700 }
    #bookingSheet button {color:white;background:none;border:0;width:44px;height:44px;font-size:26px}
    #bookingSheet iframe {width:100%;flex:1;min-height:0;border:0;margin-bottom:env(safe-area-inset-bottom)}
    @media(prefers-reduced-motion:no-preference) {
        #bookingSheet[open] { animation:bookingSlide .22s ease-out }
        @keyframes bookingSlide { from { transform:translateY(100%) } }
    }
    html:has(#bookingSheet[open]),body:has(#bookingSheet[open]) {overflow:hidden}
    @media(max-width:767px) {body:has(#mobileStickyBar.visible) footer {padding-bottom:90px}}
</style>
<div class="mobile-sticky-bar" id="mobileStickyBar">
    <a class="mobile-sticky-btn-calc" href="{{ $commercial ? '#contact' : '#calculator' }}">{{ $commercial ? 'Поискай оферта' : 'Изчисли цена' }}</a>
    <a class="mobile-sticky-btn-calc" id="openBooking" href="{{ $calendarUrl }}">Запази час</a>
    <a href="tel:{{ $studioPhone }}" class="mobile-sticky-btn-call" aria-label="Обади се"><i class="fas fa-phone-alt"></i></a>
</div>
<dialog id="bookingSheet" aria-labelledby="bookingTitle">
    <header><span id="bookingTitle">Запази час</span><button type="button" aria-label="Затвори">×</button></header>
    <iframe title="Календар за резервация"></iframe>
</dialog>
<script>
(() => {
    const bar = document.getElementById('mobileStickyBar');
    const sheet = document.getElementById('bookingSheet');
    const link = document.getElementById('openBooking');
    const frame = sheet.querySelector('iframe');
    const destination = document.querySelector(bar.firstElementChild.hash);
    const update = () => {
        const rect = destination?.getBoundingClientRect();
        const inForm = rect && rect.top < innerHeight*.8 && rect.bottom > innerHeight*.2;
        bar.classList.toggle('visible', innerWidth < 768 && scrollY >= 250 && !inForm);
    };
    addEventListener('scroll',update,{passive:true});
    addEventListener('resize',update);
    addEventListener('pageshow',update);
    update();
    link.addEventListener('click', event => {
        if (!sheet.showModal) return;
        event.preventDefault();
        sheet.showModal();
        if (!frame.hasAttribute('src')) frame.src = link.href + '&sheet=1';
    });
    sheet.querySelector('button').onclick = () => sheet.close();
    sheet.onclick = e => { if(e.target === sheet && e.clientY < sheet.getBoundingClientRect().top) sheet.close() };
    sheet.onclose = () => link.focus({preventScroll:true});
})();
</script>
@else
<div class="mobile-sticky-bar" id="mobileStickyBar">
    <a href="#calculator" onclick="if(document.getElementById('calculator')){ document.getElementById('calculator').scrollIntoView({behavior: 'smooth'}); return false; }" class="mobile-sticky-btn-calc">
        Изчисли Цена & Запази Час
    </a>
    @php
        $phoneE164 = \App\Support\Settings::phone();
        $phone = \App\Support\Settings::phoneDisplay($phoneE164);
        $cleanPhone = \App\Support\Settings::phoneHref($phoneE164);
    @endphp
    <a href="tel:{{ $cleanPhone }}" class="mobile-sticky-btn-call" title="Обадете се ({{ $phone }})">
        <i class="fas fa-phone-alt"></i>
    </a>
</div>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const stickyBar = document.getElementById('mobileStickyBar');
    const calcSection = document.getElementById('calculator');

    // Only enable if page has a calculator section and screen is mobile
    if (!stickyBar || !calcSection) return;

    function checkVisibility() {
        if (window.innerWidth >= 768) {
            stickyBar.classList.remove('visible');
            return;
        }

        const scrollY = window.scrollY || window.pageYOffset;
        const rect = calcSection.getBoundingClientRect();
        const windowHeight = window.innerHeight || document.documentElement.clientHeight;

        // Hide when in Hero section (top 250px)
        if (scrollY < 250) {
            stickyBar.classList.remove('visible');
            return;
        }

        // Hide when calculator is currently visible on screen
        const isCalcInView = (rect.top <= windowHeight * 0.8) && (rect.bottom >= windowHeight * 0.2);
        if (isCalcInView) {
            stickyBar.classList.remove('visible');
            return;
        }

        // Otherwise show sticky bar
        stickyBar.classList.add('visible');
    }

    window.addEventListener('scroll', checkVisibility, { passive: true });
    window.addEventListener('resize', checkVisibility, { passive: true });
    checkVisibility();
});
</script>

@endif
