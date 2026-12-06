@extends('layouts.app')

@section('title', 'Продуктова и рекламна фотография Варна | Take Two Studio')
@section('meta_description', 'Продуктова фотография за онлайн магазини, рекламни видеа, дрон и корпоративно съдържание във Варна. Ясен процес, срокове и фактура за бизнеса.')
@section('meta_keywords', 'продуктова фотография варна, рекламно видео, заснемане на хотел, бизнес портрети, корпоративно събитие, дрон услуги, снимки за онлайн магазин, Take Two Studio')
@section('og_title', 'Продуктова и рекламна фотография Варна | Take Two Studio 1603')
@section('og_description', 'Качественото визуално съдържание продава. Доверете се на нас за вашата рекламна визия, продуктови кадри и видео презентации.')
@section('og_image', asset('css/img/реклама.jpg'))

@push('styles')
    <link rel="stylesheet" href="{{ \App\Support\Assets::versioned('vendor/glightbox/glightbox.min.css') }}" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="{{ \App\Support\Assets::versioned('vendor/glightbox/glightbox.min.css') }}"></noscript>
    <link rel="stylesheet" href="{{ \App\Support\Assets::versioned('css/commercial.css') }}">
@endpush

@php
    $heroUrl = !empty($service->hero_image) ? \App\Support\Images::url($service->hero_image) : null;
    $heroWebp = \App\Support\Images::webpUrl($heroUrl);
@endphp
@section('preload')
    @if($heroUrl)
        <link rel="preload" href="{{ $heroWebp ?? $heroUrl }}" as="image" fetchpriority="high">
    @else
        {{-- Fallback hero from commercial.css .commercial-hero (image-set picks the WebP): same URL, so it downloads once --}}
        <link rel="preload" href="/css/img/ads/moonlight.webp" as="image" type="image/webp" fetchpriority="high">
    @endif
@endsection

@section('content')

    @php
        $pageContent = \App\Models\PageContent::where('page_slug', 'commercial')->get();
        $heroTitle = $pageContent->where('section_slug', 'hero')->where('field_key', 'title')->first()?->content_bg ?? 'Рекламна, продуктова и бизнес фотография във Варна';
        $heroSubtitle = $pageContent->where('section_slug', 'hero')->where('field_key', 'subtitle')->first()?->content_bg ?? 'Визуална идентичност, която продава';
    @endphp

    <!-- Header / Hero -->
    <section class="commercial-hero" @if($heroUrl)
        style="background-image: url('{{ $heroUrl }}');{{ $heroWebp ? " background-image: image-set(url('{$heroWebp}') type('image/webp'), url('{$heroUrl}') type('image/jpeg'));" : '' }}"
    @endif>
        <div class="hero-overlay"></div>
        <div class="hero-title">
            <h1>{{ $heroTitle }}</h1>
            <p>{{ $heroSubtitle }}</p>
            @include('partials.video-hero-button')
        </div>
    </section>
    @include('partials.breadcrumbs')

    <!-- INTRO / answer capsule -->
    <section class="pt-4 pb-5 container">
        <div class="row justify-content-center">
            <div class="col-lg-9">
                @php $commercialText = \App\Support\PageText::for('commercial'); @endphp
                <h2 class="h3 mb-3 text-center">
                    {{ $commercialText->get('intro', 'title', 'Рекламна, продуктова и бизнес фотография и видео във Варна') }}
                </h2>
                <div class="section-divider"></div>
                <p class="lead answer-capsule text-center">
                    {{ $commercialText->get('intro', 'capsule', 'Take Two Studio 1603 прави рекламна, продуктова и бизнес фотография и видео във Варна: продуктови снимки за онлайн магазини, интериор и хотели, автомобили, фирмени събития и кратки рекламни видеа за социалните мрежи, с дрон и 4K. Работим по бриф с ясни срокове и фактура, а за по-големи проекти изготвяме индивидуална оферта.') }}
                </p>
                <ul class="audience-list">
                    <li><a href="{{ url('/commercial#services') }}">Онлайн магазини и брандове</a></li>
                    <li><a href="{{ url('/architectural') }}">Хотели, ресторанти и имоти</a></li>
                    <li><a href="{{ url('/automotive') }}">Автокъщи и автомобили</a></li>
                    <li><a href="{{ url('/events') }}">Фирмени събития и конференции</a></li>
                    <li><a href="{{ url('/ceni#biznes') }}">Цени за бизнес клиенти</a></li>
                </ul>
            </div>
        </div>
    </section>

    @include('partials.partner-brands', ['portfolioUrl' => '#portfolio'])

    <!-- Services Grid -->
    <section id="services" class="py-5 bg-gray-light">
        <div class="container">
            <h2 class="text-center mb-5">Корпоративни Услуги</h2>

            <div class="row g-4">
                <div class="col-md-6 col-lg-4" data-aos="fade-up">
                    <div class="service-card"><i class="fas fa-video service-icon"></i>
                        <h3>Рекламни Клипове</h3>
                        <p>Динамични видеа за социалните мрежи.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="100">
                    <div class="service-card"><i class="fas fa-box-open service-icon"></i>
                        <h3>Продуктова Фотография</h3>
                        <p>Качествени кадри за вашия каталог.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="200">
                    <div class="service-card"><i class="fas fa-briefcase service-icon"></i>
                        <h3>Корпоративни Събития</h3>
                        <p>Репортажно заснемане на събития.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4" data-aos="fade-up">
                    <div class="service-card"><i class="fas fa-helicopter service-icon"></i>
                        <h3>Дрон Заснемане</h3>
                        <p>Впечатляващи въздушни кадри.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="100">
                    <div class="service-card"><i class="fas fa-id-card service-icon"></i>
                        <h3>Видео Визитки</h3>
                        <p>Кратко представяне на вашия бизнес.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="200">
                    <div class="service-card"><i class="fas fa-camera-retro service-icon"></i>
                        <h3>Имиджови Сесии</h3>
                        <p>Бизнес портрети и интериор.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Filterable Portfolio Gallery -->
    @include('partials.video-showcase-section')

    <section class="py-5 px-1 bg-white" id="portfolio">
        <div class="container">
            <h2 class="text-center mb-4">Нашият почерк</h2>
            <div class="section-divider"></div>

            <div class="portfolio-filters" data-aos="fade-up">
                <button class="filter-btn active" data-filter="all">Всички</button>
                <button class="filter-btn" data-filter="ads">Реклама</button>
                <button class="filter-btn" data-filter="product">Продуктова</button>
                <button class="filter-btn" data-filter="imoti">Имоти</button>
                <button class="filter-btn" data-filter="events">Събития</button>
                <button class="filter-btn" data-filter="drone">Дрон</button>
            </div>

            <div class="masonry" data-aos="fade-up">
                @foreach($commercialPhotos as $item)
                    @php
                        $categoryMap = [
                            'ads' => 'Рекламна Фотография',
                            'product' => 'Продуктова Фотография',
                            'imoti' => 'Интериорна фотография',
                            'events' => 'Събития',
                            'drone' => 'Въздушни Кадри',
                        ];
                        $displayCategory = $categoryMap[$item->sub_category] ?? $item->sub_category;
                    @endphp
                    <div class="masonry-item {{ $item->sub_category }}">
                        <div class="portfolio-item" onclick="openLightbox(this)">
                            <x-picture :src="\App\Support\Images::url($item->image_path)" class="portfolio-img"
                                alt="{{ $item->alt_text ?? $displayCategory }}" />
                            <div class="portfolio-overlay">
                                <div class="portfolio-info">
                                    @if($item->alt_text)
                                        <h3 class="portfolio-title">{{ $item->alt_text }}</h3>
                                    @endif
                                    <span class="portfolio-subtitle">{{ $displayCategory }}</span>
                                    @if($item->description)
                                        <div class="portfolio-desc-wrapper">
                                            <p class="portfolio-desc">{{ $item->description }}</p>
                                        </div>
                                    @endif
                                </div>
                            </div>
                            <a href="{{ \App\Support\Images::url($item->image_path) }}"
                                class="glightbox d-none" data-title="{{ $item->alt_text ?? $displayCategory }}"
                                data-description="{{ $item->description ?? '' }}"></a>
                        </div>
                    </div>
                @endforeach

                @if($commercialPhotos->isEmpty())
                    <div class="col-12 text-center text-muted">
                        <p>Очаквайте скоро нашите нови кадри!</p>
                    </div>
                @endif
            </div>
        </div>
    </section>

    @include('partials.faq-section')

    <!-- Inquiry Form -->
    <section class="py-5 px-1 bg-light" id="contact">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="contact-box">
                        @if($service && $service->activePromotion)
                            <div class="alert alert-warning border-0 rounded-0 text-center mb-4 badge-gold">
                                <i class="fas fa-percentage me-2 animate-pulse"></i>
                                <strong>ПРОМОЦИЯ:</strong> Спестете {{ $service->activePromotion->discount_percent }}% от всички
                                стандартни цени за всички запитвания до
                                {{ $service->activePromotion->expires_at->format('d.m.Y') }}!
                            </div>
                        @endif
                        <h2 class="text-center mb-4">Поискайте Оферта</h2>
                        <p class="text-center text-muted mb-5">
                            Всеки бизнес проект е уникален. Опишете ни вашите нужди, а ние ще изготвим индивидуално
                            предложение за вас.
                        </p>

                        @if(session('success'))
                            <div class="alert alert-success mb-4 text-center">
                                {{ session('success') }}
                            </div>
                        @endif
                        @if($errors->commercialInquiry->any())
                            <div role="alert" class="alert alert-danger">
                                @foreach($errors->commercialInquiry->all() as $error)
                                    <p class="mb-0">{{ $error }}</p>
                                @endforeach
                            </div>
                        @endif
                        <form action="{{ url('/submit-contact') }}" method="post">
                            @csrf
                            <input type="hidden" name="orderType" value="Реклама и Бизнес">
                            <input type="hidden" name="form" value="commercial-inquiry">

                            @include('partials.promo-code-input')
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="commercial-name" class="form-label fw-bold">Име / Фирма</label>
                                    <input type="text" class="form-control rounded-0 p-3 bg-light border-0" id="commercial-name" name="name" value="{{ old('name') }}"
                                        required placeholder="Вашето име">
                                </div>
                                <div class="col-md-6">
                                    <label for="commercial-phone" class="form-label fw-bold">Телефон</label>
                                    <input type="tel" class="form-control rounded-0 p-3 bg-light border-0" id="commercial-phone" name="phone" value="{{ old('phone') }}"
                                        required placeholder="Телефон за връзка">
                                </div>
                                <div class="col-12">
                                    <label for="commercial-email" class="form-label fw-bold">Имейл</label>
                                    <input type="email" class="form-control rounded-0 p-3 bg-light border-0" id="commercial-email" name="email" value="{{ old('email') }}"
                                        required placeholder="Email адрес">
                                </div>
                                <div class="col-12">
                                    <label for="commercial-message" class="form-label fw-bold">Описание на проекта</label>
                                    <textarea class="form-control rounded-0 p-3 bg-light border-0" rows="5" id="commercial-message" name="message"
                                        placeholder="Какъв тип заснемане ви трябва? Дата, локация, специфични изисквания...">{{ old('message') }}</textarea>
                                </div>
                                <div class="col-12">
                                    @include('partials.gdpr-consent', ['consentId' => 'commercial', 'consentErrorBag' => 'commercialInquiry'])
                                </div>
                                <div class="col-12 text-center mt-4">
                                    <button type="submit" class="btn btn-submit px-5 py-3 fs-5">Изпрати
                                        Запитване</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection


@push('scripts')
    <script src="{{ \App\Support\Assets::versioned('vendor/glightbox/glightbox.min.js') }}"></script>
    <script src="{{ \App\Support\Assets::versioned('js/commercial.js') }}"></script>
    <script>
        const lightbox = GLightbox({
            selector: '.glightbox'
        });
    </script>
@endpush