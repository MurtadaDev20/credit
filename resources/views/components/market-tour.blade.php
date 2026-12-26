@props(['tenant'])
@use('App\Support\MarketTour')
{{-- Remembered in the browser, per user: the tour is offered once, and the menu starts it again. --}}
<div class="mt" data-market-tour>
    <style>
        .mt { font-family: 'Cairo', Tahoma, sans-serif; line-height: 1.8; }
        .mt [hidden] { display: none !important; }
        .mt-cover { position: fixed; inset: 0; z-index: 70; }
        .mt-cover.mt-dim { background: rgba(10, 12, 50, .6); }
        .mt-spot { position: fixed; z-index: 71; border-radius: .9rem; box-shadow: 0 0 0 4px #36ADA3, 0 0 0 200vmax rgba(10, 12, 50, .6); pointer-events: none; }
        .mt-card { position: fixed; z-index: 72; box-sizing: border-box; width: min(400px, calc(100vw - 1.5rem)); max-height: calc(100dvh - 1.5rem); overflow-y: auto; padding: 1.1rem 1.25rem; border-radius: 1rem; background: #fff; color: #1e293b; font-size: .9rem; box-shadow: 0 12px 48px rgba(10, 12, 50, .4); }
        .mt-count { color: #2F578A; font-size: .78rem; font-weight: 700; }
        .mt-title { margin: .1rem 0 .3rem; color: #121358; font-size: 1.1rem; font-weight: 800; }
        .mt-buttons { display: flex; flex-wrap: wrap; gap: .5rem; margin-top: 1rem; }
        .mt button { min-height: 42px; padding: .3rem 1.1rem; border: 1px solid #B8CFE3; border-radius: .7rem; background: #fff; color: #232F72; font: inherit; font-weight: 700; cursor: pointer; }
        .mt button:hover { background: #EEF4FA; }
        .mt button.mt-main { border-color: #232F72; background: #232F72; color: #fff; }
        .mt button.mt-main:hover { background: #121358; }
        .mt button.mt-end { margin-inline-start: auto; border-color: transparent; color: #475569; }
        .mt-card:focus { outline: none; }
        .mt button:focus-visible { outline: 3px solid #36ADA3; outline-offset: 2px; }
        .dark .mt-card { background: rgb(var(--gray-800)); color: rgb(var(--gray-200)); }
        .dark .mt-title { color: #fff; }
        .dark .mt-count { color: #8FB0D0; }
        .dark .mt button { border-color: rgb(var(--gray-600)); background: rgb(var(--gray-800)); color: rgb(var(--gray-100)); }
        .dark .mt button:hover { background: rgb(var(--gray-700)); }
        .dark .mt button.mt-main { border-color: #36ADA3; background: #2F578A; }
        .dark .mt button.mt-end { border-color: transparent; color: rgb(var(--gray-300)); }
        @media print { .mt { display: none; } }
    </style>

    <div class="mt-cover" hidden></div>
    <div class="mt-spot" hidden></div>
    <div class="mt-card" role="dialog" aria-modal="true" aria-labelledby="market-tour-title" aria-describedby="market-tour-text" tabindex="-1" hidden>
        <div class="mt-count"></div>
        <h2 class="mt-title" id="market-tour-title"></h2>
        <p id="market-tour-text"></p>
        <div class="mt-buttons"></div>
    </div>

    <script>
        (function () {
            const root = document.currentScript.closest('[data-market-tour]');
            const steps = {{ Illuminate\Support\Js::from(MarketTour::steps(auth()->user(), $tenant)) }};
            const offerHere = {{ Illuminate\Support\Js::from(request()->routeIs('tenant.dashboard')) }};
            const platform = {{ Illuminate\Support\Js::from(app(\App\Services\SettingService::class)->platformName()) }};
            const key = 'market-tour-{{ auth()->id() }}';
            const [cover, spot, card, count, title, buttons] = ['.mt-cover', '.mt-spot', '.mt-card', '.mt-count', '.mt-title', '.mt-buttons'].map((name) => root.querySelector(name));
            const text = root.querySelector('#market-tour-text');
            let target = null;

            // A browser that blocks storage still gets the page, only without a remembered tour.
            const read = (store) => { try { return window[store].getItem(key); } catch { return null; } };
            const write = (store, value) => { try { value === null ? window[store].removeItem(key) : window[store].setItem(key, value); } catch {} };

            const place = () => {
                if (card.hidden || !root.isConnected) return;
                const gap = 14;
                const [width, height] = [card.offsetWidth, card.offsetHeight];
                const [pageWidth, pageHeight] = [document.documentElement.clientWidth, window.innerHeight];
                let [left, top] = [(pageWidth - width) / 2, (pageHeight - height) / 2];
                if (target) {
                    const box = target.getBoundingClientRect();
                    const spotTop = Math.max(box.top - 6, 6);
                    let spotHeight = box.bottom + 6 - spotTop;
                    const room = pageHeight - height - gap - 8;
                    const above = spotTop + spotHeight > room && spotTop - height - gap >= 8;
                    // A tall form is lit only as far as leaves room for the explanation below it.
                    if (!above) spotHeight = Math.max(Math.min(spotHeight, room - spotTop), 40);
                    Object.assign(spot.style, { left: box.left - 6 + 'px', top: spotTop + 'px', width: box.width + 12 + 'px', height: spotHeight + 'px' });
                    left = box.left + box.width / 2 - width / 2;
                    top = above ? spotTop - height - gap : spotTop + spotHeight + gap;
                }
                card.style.left = Math.min(Math.max(left, 12), pageWidth - width - 12) + 'px';
                card.style.top = Math.min(Math.max(top, 8), Math.max(pageHeight - height - 8, 8)) + 'px';
            };

            const show = (content, element = null) => {
                target = element;
                count.textContent = content.count ?? '';
                count.hidden = !content.count;
                title.textContent = content.title;
                text.textContent = content.text;
                buttons.replaceChildren(...content.buttons.map(([label, className, onClick]) => {
                    const button = Object.assign(document.createElement('button'), { type: 'button', className, textContent: label });
                    button.addEventListener('click', onClick);
                    return button;
                }));
                cover.hidden = card.hidden = false;
                spot.hidden = !element;
                cover.classList.toggle('mt-dim', !element);
                if (element) window.scrollBy(0, element.getBoundingClientRect().top - 84);
                place();
                card.focus({ preventScroll: true });
            };

            const close = () => {
                write('localStorage', 'done');
                write('sessionStorage', null);
                cover.hidden = spot.hidden = card.hidden = true;
                target = null;
            };

            const samePage = (url) => new URL(url).pathname === location.pathname;

            const go = (index) => {
                write('localStorage', 'done');
                if (samePage(steps[index].url)) return step(index);
                write('sessionStorage', String(index));
                location.href = steps[index].url;
            };

            const step = (index) => {
                const last = index === steps.length - 1;
                show({
                    count: `${index + 1} من ${steps.length}`,
                    title: steps[index].title,
                    text: steps[index].text,
                    buttons: [
                        ['التالي', 'mt-main', () => last ? finish() : go(index + 1)],
                        ...(index > 0 ? [['السابق', '', () => go(index - 1)]] : []),
                        ['إنهاء الجولة', 'mt-end', close],
                    ],
                }, document.querySelector(`[data-tour="${steps[index].target}"]`));
            };

            const finish = () => show({
                title: 'أصبحت جاهزاً 👏',
                text: 'ابدأ بإضافة أول عميل. وإذا احتجت شيئاً فاضغط زر «مساعدة» أسفل الشاشة، أو أعد الجولة من القائمة.',
                buttons: [
                    ['إضافة عميل', 'mt-main', () => { close(); location.href = steps.find((item) => item.target === 'customer-form').url; }],
                    ['إغلاق', '', close],
                ],
            });

            const start = () => {
                // A step reached by the tour's own buttons is shown once; moving away by hand ends the tour.
                const index = read('sessionStorage');
                write('sessionStorage', null);
                if (index !== null && steps[index]) return step(Number(index));
                if (offerHere && read('localStorage') === null) show({
                    title: `أهلاً بك في ${platform} 👋`,
                    text: 'هل تريد جولة قصيرة تتعلم فيها كيف تضيف العملاء وتنشئ العقود وتسجل الدفعات؟ يمكنك إنهاؤها في أي وقت.',
                    buttons: [
                        ['نعم، علّمني', 'mt-main', () => go(0)],
                        ['لا، شكراً', '', close],
                    ],
                });
            };

            document.querySelectorAll('[data-tour-start]').forEach((button) => button.addEventListener('click', () => go(0)));
            card.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') return close();
                if (event.key !== 'Tab') return;
                const items = [...buttons.children];
                const edge = event.shiftKey ? items[0] : items.at(-1);
                if (document.activeElement === edge || document.activeElement === card) {
                    event.preventDefault();
                    (event.shiftKey ? items.at(-1) : items[0]).focus();
                }
            });
            window.addEventListener('resize', place);
            window.addEventListener('scroll', place, { passive: true });
            new ResizeObserver(place).observe(document.body);
            document.readyState === 'complete' ? start() : window.addEventListener('load', start, { once: true });
        })();
    </script>
</div>
