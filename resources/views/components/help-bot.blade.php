@props(['audience', 'tenant' => null])
@use('App\Support\HelpBot')
@php($contact = HelpBot::contactUrl($audience))
{{-- Own styles and plain JavaScript: the landing page loads neither Tailwind nor Alpine. --}}
<div class="hb" data-help-bot>
    <style>
        .hb { font-family: 'Cairo', Tahoma, sans-serif; line-height: 1.7; }
        .hb *, .hb *::before { box-sizing: border-box; }
        .hb-chat, .hb-tabs, .hb-list { scrollbar-width: thin; scrollbar-color: #8FB0D0 transparent; }
        .hb [hidden] { display: none !important; }
        .hb button { font: inherit; cursor: pointer; }
        .hb-toggle { position: fixed; bottom: 1rem; left: 1rem; z-index: 35; display: flex; align-items: center; gap: .5rem; min-height: 48px; padding: .5rem 1.1rem; border: 2px solid #fff; border-radius: 999px; background: #232F72; color: #fff; font-weight: 700; box-shadow: 0 6px 24px rgba(18, 19, 88, .3); }
        .hb-toggle:hover { background: #121358; }
        .hb-panel { position: fixed; bottom: 1rem; left: 1rem; z-index: 60; display: flex; flex-direction: column; width: min(390px, calc(100vw - 2rem)); height: min(620px, calc(100dvh - 2rem)); overflow: hidden; border: 1px solid #B8CFE3; border-radius: 1rem; background: #fff; color: #1e293b; font-size: .875rem; box-shadow: 0 12px 48px rgba(18, 19, 88, .3); }
        .hb-head { display: flex; align-items: center; justify-content: space-between; gap: .5rem; padding: .7rem 1rem; background: #232F72; color: #fff; font-weight: 700; }
        .hb-close { min-width: 40px; min-height: 40px; border: 0; border-radius: .6rem; background: transparent; color: #fff; }
        .hb-close:hover { background: rgba(255, 255, 255, .15); }
        .hb-chat { flex: 1; min-height: 0; overflow-y: auto; padding: 1rem; background: #EEF4FA; }
        .hb-msg { width: fit-content; max-width: 88%; margin-bottom: .6rem; padding: .55rem .85rem; border-radius: .9rem; white-space: pre-line; overflow-wrap: anywhere; }
        .hb-bot { margin-left: auto; border-top-right-radius: .2rem; background: #fff; border: 1px solid #DCE8F4; }
        .hb-me { margin-right: auto; border-top-left-radius: .2rem; background: #2F578A; color: #fff; }
        .hb-msg a { display: block; width: fit-content; margin-top: .3rem; color: #232F72; font-weight: 700; text-decoration: underline; }
        .hb-ask { border-top: 1px solid #DCE8F4; }
        .hb-tabs { display: flex; gap: .4rem; overflow-x: auto; padding: .6rem .75rem; }
        .hb-tab { flex-shrink: 0; min-height: 34px; padding: .15rem .8rem; border: 1px solid #B8CFE3; border-radius: 999px; background: #fff; color: #232F72; font-size: .78rem !important; font-weight: 700 !important; }
        .hb-tab[aria-pressed="true"] { border-color: #232F72; background: #232F72; color: #fff; }
        .hb-list { max-height: 190px; overflow-y: auto; padding: 0 .75rem .75rem; }
        .hb-q { display: block; width: 100%; min-height: 40px; margin-top: .35rem; padding: .4rem .75rem; border: 1px solid #DCE8F4; border-radius: .7rem; background: #fff; color: #121358; text-align: right; font-weight: 600 !important; }
        .hb-q:hover { background: #EEF4FA; border-color: #8FB0D0; }
        .hb-contact { display: block; padding: .6rem; border-top: 1px solid #DCE8F4; color: #232F72; text-align: center; font-weight: 700; }
        .hb :focus-visible { outline: 3px solid #36ADA3; outline-offset: 2px; }
        .dark .hb-panel { border-color: rgb(var(--gray-700)); background: rgb(var(--gray-800)); color: rgb(var(--gray-200)); }
        .dark .hb-chat { background: rgb(var(--gray-900)); }
        .dark .hb-bot, .dark .hb-q, .dark .hb-tab { border-color: rgb(var(--gray-700)); background: rgb(var(--gray-800)); color: rgb(var(--gray-100)); }
        .dark .hb-q:hover { background: rgb(var(--gray-700)); }
        .dark .hb-tab[aria-pressed="true"] { border-color: #5A85B0; background: #2F578A; }
        .dark .hb-ask, .dark .hb-contact { border-color: rgb(var(--gray-700)); }
        .dark .hb-bot a, .dark .hb-contact { color: #8FB0D0; }
        @media print { .hb { display: none; } }
    </style>

    <button type="button" class="hb-toggle" aria-expanded="false" aria-controls="help-bot-panel"><span aria-hidden="true">💬</span> مساعدة</button>

    <div class="hb-panel" id="help-bot-panel" role="dialog" aria-label="المساعد" hidden>
        <div class="hb-head">
            <span>المساعد</span>
            <button type="button" class="hb-close" aria-label="إغلاق المساعد">✕</button>
        </div>
        <div class="hb-chat" role="log" aria-live="polite" tabindex="0" aria-label="المحادثة">
            <div class="hb-msg hb-bot">أهلاً بك 👋 اختر سؤالاً من الأسفل وسأجيبك مباشرة.</div>
        </div>
        <div class="hb-ask">
            <div class="hb-tabs" role="group" aria-label="المواضيع"></div>
            <div class="hb-list"></div>
        </div>
        @if($contact)
            <a class="hb-contact" href="{{ $contact }}" target="_blank" rel="noopener noreferrer">لم تجد سؤالك؟ راسلنا عبر واتساب</a>
        @endif
    </div>

    <script>
        (function () {
            const root = document.currentScript.closest('[data-help-bot]');
            const topics = {{ Illuminate\Support\Js::from(HelpBot::topics($audience, $tenant)) }};
            const [toggle, panel, chat, tabs, list] = ['.hb-toggle', '.hb-panel', '.hb-chat', '.hb-tabs', '.hb-list'].map((name) => root.querySelector(name));

            const make = (tag, className, text) => Object.assign(document.createElement(tag), { className, textContent: text });
            const button = (className, text, onClick) => {
                const element = make('button', className, text);
                element.type = 'button';
                element.addEventListener('click', onClick);
                return element;
            };

            const open = (isOpen) => {
                panel.hidden = !isOpen;
                toggle.hidden = isOpen;
                toggle.setAttribute('aria-expanded', String(isOpen));
                (isOpen ? root.querySelector('.hb-close') : toggle).focus();
            };

            const answer = (item) => {
                const question = make('div', 'hb-msg hb-me', item.q);
                const reply = make('div', 'hb-msg hb-bot', item.a);
                if (item.link) {
                    const link = make('a', '', item.link.text);
                    link.href = item.link.url;
                    if (item.link.url.startsWith('#')) link.addEventListener('click', () => open(false));
                    reply.append(link);
                }
                chat.append(question, reply);
                chat.scrollTop = question.offsetTop - chat.offsetTop - 8;
            };

            const show = (topic) => {
                [...tabs.children].forEach((tab, index) => tab.setAttribute('aria-pressed', String(topics[index] === topic)));
                list.replaceChildren(...topic.questions.map((item) => button('hb-q', item.q, () => answer(item))));
                list.scrollTop = 0;
            };

            // The script runs again when Livewire restores a page from its history, with the old tabs already in it.
            tabs.replaceChildren(...topics.map((topic) => button('hb-tab', topic.title, () => show(topic))));
            tabs.hidden = topics.length < 2;
            show(topics[0]);

            toggle.addEventListener('click', () => open(true));
            root.querySelector('.hb-close').addEventListener('click', () => open(false));
            panel.addEventListener('keydown', (event) => event.key === 'Escape' && open(false));
        })();
    </script>
</div>
