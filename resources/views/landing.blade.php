<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $landing['company_name'] }}</title>
    <meta name="description" content="{{ $landing['hero_subtitle'] }}">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --brand-900: #121358;
            --brand-800: #232F72;
            --brand-600: #2F578A;
            --brand-accent: #36ADA3;
            --brand-50: #EEF4FA;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        html, body { overflow-x: hidden; max-width: 100%; }
        body {
            font-family: 'Cairo', sans-serif;
            background: var(--brand-50);
            color: #1e293b;
            line-height: 1.7;
        }
        a { text-decoration: none; color: inherit; }
        .container { max-width: 1120px; margin: 0 auto; padding: 0 1rem; width: 100%; }
        @media (min-width: 640px) { .container { padding: 0 1.25rem; } }
        .nav {
            position: sticky; top: 0; z-index: 50;
            background: rgba(255,255,255,.95);
            backdrop-filter: blur(8px);
            border-bottom: 1px solid #dbeafe;
        }
        .nav-inner {
            display: flex; align-items: center; justify-content: space-between;
            gap: .75rem; padding: .75rem 0; flex-wrap: wrap;
        }
        @media (min-width: 768px) {
            .nav-inner { gap: 1rem; padding: 1rem 0; flex-wrap: nowrap; }
        }
        .brand { display: flex; align-items: center; gap: .75rem; min-width: 0; flex: 1; }
        .brand-icon {
            width: 40px; height: 40px; border-radius: 12px;
            background: linear-gradient(135deg, var(--brand-600), var(--brand-accent));
            color: #fff; display: grid; place-items: center; font-weight: 800; flex-shrink: 0;
        }
        @media (min-width: 640px) { .brand-icon { width: 42px; height: 42px; } }
        .brand-name { font-size: 1rem; font-weight: 800; color: var(--brand-900); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        @media (min-width: 640px) { .brand-name { font-size: 1.1rem; } }
        .nav-toggle {
            display: flex; align-items: center; justify-content: center;
            width: 42px; height: 42px; border-radius: .65rem;
            border: 1px solid #cbd5e1; background: #fff; color: var(--brand-800);
            font-size: 1.25rem; cursor: pointer; flex-shrink: 0;
        }
        @media (min-width: 768px) { .nav-toggle { display: none; } }
        .nav-menu {
            display: none; width: 100%; flex-direction: column; gap: .25rem;
            padding: .5rem 0 .25rem; border-top: 1px solid #e2e8f0; margin-top: .25rem;
        }
        .nav-menu.is-open { display: flex; }
        @media (min-width: 768px) {
            .nav-menu {
                display: flex !important; width: auto; flex-direction: row;
                align-items: center; gap: 1.25rem; padding: 0; border: 0; margin: 0;
            }
        }
        .nav-menu a {
            font-size: .925rem; font-weight: 600; color: var(--brand-800);
            padding: .5rem .25rem;
        }
        @media (min-width: 768px) { .nav-menu a { padding: 0; } }
        .nav-menu a:hover { color: var(--brand-accent); }
        .btn {
            display: inline-flex; align-items: center; justify-content: center;
            padding: .65rem 1.1rem; border-radius: .65rem; font-weight: 700;
            font-size: .9rem; transition: transform .15s, opacity .15s;
            width: 100%;
        }
        @media (min-width: 480px) { .btn { width: auto; } }
        .btn:hover { transform: translateY(-1px); opacity: .95; }
        .btn-primary { background: var(--brand-900); color: #fff; }
        .btn-secondary { background: var(--brand-600); color: #fff; }
        .btn-outline { background: #fff; color: var(--brand-800); border: 1px solid #cbd5e1; }
        .btn-accent { background: var(--brand-accent); color: #fff; }
        .hero {
            padding: 2.5rem 0 2rem;
            background: linear-gradient(160deg, var(--brand-900) 0%, var(--brand-800) 45%, var(--brand-600) 100%);
            color: #fff;
        }
        @media (min-width: 768px) { .hero { padding: 4.5rem 0 3.5rem; } }
        .hero-grid {
            display: grid; gap: 2rem; align-items: center;
        }
        @media (min-width: 900px) {
            .hero-grid { grid-template-columns: 1.2fr .8fr; }
        }
        .hero-badge {
            display: inline-block; background: rgba(255,255,255,.12);
            border: 1px solid rgba(255,255,255,.2);
            padding: .35rem .85rem; border-radius: 999px;
            font-size: .8rem; font-weight: 600; margin-bottom: 1rem;
        }
        .hero h1 {
            font-size: clamp(1.75rem, 4vw, 2.75rem);
            line-height: 1.25; font-weight: 800; margin-bottom: 1rem;
        }
        .hero p { color: rgba(255,255,255,.88); font-size: .95rem; max-width: 38rem; }
        @media (min-width: 640px) { .hero p { font-size: 1.05rem; } }
        .hero-actions { display: flex; flex-direction: column; gap: .75rem; margin-top: 1.5rem; }
        @media (min-width: 480px) { .hero-actions { flex-direction: row; flex-wrap: wrap; } }
        .hero-card {
            background: rgba(255,255,255,.1);
            border: 1px solid rgba(255,255,255,.18);
            border-radius: 1rem; padding: 1.5rem;
        }
        .hero-card h3 { font-size: 1rem; margin-bottom: .75rem; }
        .hero-stat { display: flex; justify-content: space-between; padding: .5rem 0; border-bottom: 1px solid rgba(255,255,255,.12); font-size: .9rem; }
        .hero-stat:last-child { border-bottom: 0; }
        section { padding: 2.5rem 0; }
        @media (min-width: 768px) { section { padding: 4rem 0; } }
        .section-title { text-align: center; margin-bottom: .75rem; font-size: 1.4rem; font-weight: 800; color: var(--brand-900); }
        @media (min-width: 640px) { .section-title { font-size: 1.75rem; } }
        .section-subtitle { text-align: center; color: #64748b; max-width: 640px; margin: 0 auto 1.5rem; padding: 0 .5rem; font-size: .9rem; }
        @media (min-width: 640px) { .section-subtitle { margin-bottom: 2.5rem; font-size: 1rem; } }
        .about-box {
            background: #fff; border-radius: 1rem; padding: 1.25rem;
            box-shadow: 0 10px 30px rgba(18,19,88,.08);
            border: 1px solid #e2e8f0;
        }
        @media (min-width: 640px) { .about-box { padding: 2rem; } }
        .features-grid {
            display: grid; gap: 1rem;
            grid-template-columns: 1fr;
        }
        @media (min-width: 640px) {
            .features-grid { gap: 1.25rem; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); }
        }
        .feature-card {
            background: #fff; border-radius: 1rem; padding: 1.5rem;
            border: 1px solid #e2e8f0; box-shadow: 0 4px 16px rgba(18,19,88,.05);
        }
        .feature-icon {
            width: 44px; height: 44px; border-radius: 12px;
            background: rgba(54,173,163,.15); color: var(--brand-accent);
            display: grid; place-items: center; font-weight: 800; margin-bottom: 1rem;
        }
        .feature-card h3 { font-size: 1.05rem; margin-bottom: .5rem; color: var(--brand-900); }
        .feature-card p { color: #64748b; font-size: .925rem; }
        .plans-grid {
            display: grid; gap: 1rem;
            grid-template-columns: 1fr;
        }
        @media (min-width: 640px) {
            .plans-grid { gap: 1.25rem; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); }
        }
        .plan-card {
            background: #fff; border-radius: 1rem; padding: 1.75rem;
            border: 1px solid #e2e8f0; display: flex; flex-direction: column;
        }
        .plan-card.featured { border-color: var(--brand-accent); box-shadow: 0 12px 32px rgba(54,173,163,.15); }
        .plan-name { font-size: 1.2rem; font-weight: 800; color: var(--brand-900); }
        .plan-price { font-size: 1.5rem; font-weight: 800; color: var(--brand-600); margin: .75rem 0; }
        .plan-price small { font-size: .85rem; font-weight: 600; color: #64748b; }
        .plan-desc { color: #64748b; font-size: .9rem; margin-bottom: 1rem; min-height: 3rem; }
        .plan-features { list-style: none; margin: 0 0 1.25rem; flex: 1; }
        .plan-features li {
            padding: .35rem 0; font-size: .9rem; color: #334155;
            border-bottom: 1px dashed #e2e8f0;
        }
        .plan-features li::before { content: '✓ '; color: var(--brand-accent); font-weight: 700; }
        .contact-section {
            background: linear-gradient(135deg, var(--brand-800), var(--brand-900));
            color: #fff; border-radius: 1rem; padding: 1.5rem 1rem;
            text-align: center;
        }
        @media (min-width: 640px) {
            .contact-section { border-radius: 1.25rem; padding: 2.5rem; }
        }
        .contact-section h2 { font-size: 1.35rem; margin-bottom: .75rem; }
        @media (min-width: 640px) { .contact-section h2 { font-size: 1.75rem; } }
        .contact-section p { color: rgba(255,255,255,.85); max-width: 560px; margin: 0 auto 1.5rem; }
        .contact-box {
            display: inline-flex; flex-direction: column; gap: .35rem;
            background: rgba(255,255,255,.1); border: 1px solid rgba(255,255,255,.15);
            border-radius: 1rem; padding: 1.25rem 2rem; margin-bottom: 1.25rem;
        }
        .contact-phone { font-size: 1.25rem; font-weight: 800; direction: ltr; word-break: break-all; }
        @media (min-width: 640px) { .contact-phone { font-size: 1.5rem; } }
        .login-section { padding: 0 0 2rem; }
        @media (min-width: 768px) { .login-section { padding: 0 0 3rem; } }
        .login-box {
            background: #fff; border-radius: 1rem; padding: 1.25rem;
            border: 1px solid #e2e8f0; box-shadow: 0 8px 24px rgba(18,19,88,.06);
            text-align: center; max-width: 640px; margin: 0 auto;
        }
        @media (min-width: 640px) { .login-box { padding: 2rem; } }
        .login-box h2 { font-size: 1.25rem; font-weight: 800; color: var(--brand-900); margin-bottom: .5rem; }
        .login-box p { color: #64748b; margin-bottom: 1.5rem; font-size: .9rem; }
        .login-actions { display: flex; flex-direction: column; gap: .75rem; align-items: stretch; }
        @media (min-width: 480px) {
            .login-actions { flex-direction: row; justify-content: center; flex-wrap: wrap; align-items: center; }
            .login-actions .btn { width: auto; }
        }
        .footer {
            padding: 2rem 0; text-align: center; color: #64748b; font-size: .875rem;
            border-top: 1px solid #e2e8f0;
        }
    </style>
</head>
<body>
    <header class="nav">
        <div class="container nav-inner">
            <div class="brand">
                <div class="brand-icon">₡</div>
                <div class="brand-name">{{ $landing['company_name'] }}</div>
            </div>
            <button type="button" class="nav-toggle" id="navToggle" aria-label="القائمة">☰</button>
            <nav class="nav-menu" id="navMenu">
                <a href="#about">عن النظام</a>
                <a href="#features">المميزات</a>
                <a href="#plans">الخطط</a>
                <a href="#subscribe">الاشتراك</a>
                <a href="#login">تسجيل الدخول</a>
            </nav>
        </div>
    </header>

    <section class="hero">
        <div class="container hero-grid">
            <div>
                <span class="hero-badge">SaaS — إدارة ديون متعددة الأسواق</span>
                <h1>{{ $landing['hero_title'] }}</h1>
                <p>{{ $landing['hero_subtitle'] }}</p>
                <div class="hero-actions">
                    <a href="#subscribe" class="btn btn-accent">اطلب اشتراكاً الآن</a>
                    <a href="#login" class="btn btn-outline" style="background:rgba(255,255,255,.12);color:#fff;border-color:rgba(255,255,255,.25)">لديك حساب؟ سجّل الدخول</a>
                </div>
            </div>
            <div class="hero-card">
                <h3>ماذا يقدّم النظام؟</h3>
                <div class="hero-stat"><span>إدارة العملاء</span><span>✓</span></div>
                <div class="hero-stat"><span>كشف حساب بالأجل</span><span>✓</span></div>
                <div class="hero-stat"><span>تسجيل المدفوعات</span><span>✓</span></div>
                <div class="hero-stat"><span>بوابة العميل</span><span>✓</span></div>
                <div class="hero-stat"><span>تقارير وطباعة</span><span>✓</span></div>
            </div>
        </div>
    </section>

    <section id="about">
        <div class="container">
            <h2 class="section-title">{{ $landing['about_title'] }}</h2>
            <div class="about-box">
                <p>{{ $landing['about_content'] }}</p>
            </div>
        </div>
    </section>

    <section id="features" style="background:#fff;">
        <div class="container">
            <h2 class="section-title">مميزات النظام</h2>
            <p class="section-subtitle">كل ما يحتاجه السوق لإدارة الديون والعملاء في مكان واحد</p>
            <div class="features-grid">
                @foreach($landing['features'] as $index => $feature)
                    <article class="feature-card">
                        <div class="feature-icon">{{ $index + 1 }}</div>
                        <h3>{{ $feature['title'] ?? '' }}</h3>
                        <p>{{ $feature['description'] ?? '' }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section id="plans">
        <div class="container">
            <h2 class="section-title">خطط الاشتراك</h2>
            <p class="section-subtitle">اختر الخطة المناسبة لسوقك — الأسعار بالدينار العراقي</p>
            <div class="plans-grid">
                @forelse($plans as $plan)
                    <article class="plan-card {{ $loop->first ? 'featured' : '' }}">
                        <div class="plan-name">{{ $plan->name }}</div>
                        <div class="plan-price">
                            {{ number_format((int) $plan->price_monthly, 0) }} <small>د.ع / شهرياً</small>
                        </div>
                        @if($plan->price_yearly)
                            <div class="plan-price" style="font-size:1rem;margin-top:-.5rem;">
                                {{ number_format((int) $plan->price_yearly, 0) }} <small>د.ع / سنوياً</small>
                            </div>
                        @endif
                        <p class="plan-desc">{{ $plan->description ?: 'خطة اشتراك مرنة لسوقك.' }}</p>
                        <ul class="plan-features">
                            <li>حتى {{ $plan->max_customers }} عميل</li>
                            <li>حتى {{ $plan->max_users }} مستخدم</li>
                            <li>{{ $plan->trial_days }} يوم تجربة</li>
                            @if(is_array($plan->features))
                                @foreach($plan->features as $feature)
                                    <li>{{ $feature }}</li>
                                @endforeach
                            @endif
                        </ul>
                        <a href="#subscribe" class="btn btn-primary" style="width:100%;">اشترك الآن</a>
                    </article>
                @empty
                    <div class="about-box" style="grid-column:1/-1;text-align:center;">
                        <p>لا توجد خطط متاحة حالياً. تواصل معنا للاشتراك.</p>
                    </div>
                @endforelse
            </div>
        </div>
    </section>

    <section id="subscribe">
        <div class="container">
            <div class="contact-section">
                <h2>للاشتراك في النظام</h2>
                <p>{{ $landing['subscription_note'] }}</p>
                <div class="contact-box">
                    <span>{{ $landing['owner_name'] }}</span>
                    <a href="tel:{{ preg_replace('/\s+/', '', $landing['subscription_phone']) }}" class="contact-phone">
                        {{ $landing['subscription_phone'] }}
                    </a>
                </div>
                <div style="display:flex;gap:.75rem;justify-content:center;flex-wrap:wrap;">
                    @php
                        $phoneDigits = preg_replace('/\D+/', '', $landing['subscription_phone']);
                        $waPhone = str_starts_with($phoneDigits, '964') ? $phoneDigits : '964'.ltrim($phoneDigits, '0');
                    @endphp
                    <a href="https://wa.me/{{ $waPhone }}?text={{ urlencode('مرحباً، أريد الاشتراك في ' . $landing['company_name']) }}"
                       class="btn btn-accent" target="_blank" rel="noopener">تواصل عبر واتساب</a>
                    <a href="tel:{{ preg_replace('/\s+/', '', $landing['subscription_phone']) }}" class="btn btn-outline" style="color:#fff;border-color:rgba(255,255,255,.35);">اتصال مباشر</a>
                </div>
            </div>
        </div>
    </section>

    <section id="login" class="login-section">
        <div class="container">
            <div class="login-box">
                <h2>تسجيل الدخول</h2>
                <p>اختر نوع حسابك للوصول إلى لوحة التحكم أو بوابة العميل</p>
                <div class="login-actions">
                    <a href="{{ route('market.login') }}" class="btn btn-secondary">دخول مالك السوق</a>
                    <a href="{{ route('portal.global.login') }}" class="btn btn-outline">دخول العميل</a>
                </div>
            </div>
        </div>
    </section>

    <footer class="footer">
        <div class="container">
            <p>© {{ date('Y') }} {{ $landing['company_name'] }} — جميع الحقوق محفوظة</p>
        </div>
    </footer>
    <script>
        (function () {
            var toggle = document.getElementById('navToggle');
            var menu = document.getElementById('navMenu');
            if (!toggle || !menu) return;
            toggle.addEventListener('click', function () {
                menu.classList.toggle('is-open');
            });
            menu.querySelectorAll('a').forEach(function (link) {
                link.addEventListener('click', function () {
                    menu.classList.remove('is-open');
                });
            });
        })();
    </script>
</body>
</html>
