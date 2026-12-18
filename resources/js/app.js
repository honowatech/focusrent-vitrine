import './search';
import './password-toggle';
import './blog';

document.getElementById('menu-toggler')?.addEventListener('click', () => {
    const spans = document.querySelectorAll('#menu-toggler span');
    spans[0]?.classList.toggle('rotate-45');
    spans[0]?.classList.toggle('translate-y-2');
    spans[1]?.classList.toggle('opacity-0');
    spans[2]?.classList.toggle('-rotate-45');
    spans[2]?.classList.toggle('-translate-y-2');
    document.getElementById('mobile-menu')?.classList.toggle('hidden');
});

const carouselInner = document.querySelector('.carousel-inner');
if (carouselInner) {
    let activeIndex = 0;
    const updateCarousel = () => {
        [...carouselInner.children].forEach((el, index) => {
            el.classList.toggle('active', index === activeIndex);
        });
    };

    document.getElementById('prev-btn')?.addEventListener('click', () => {
        activeIndex = (activeIndex - 1 + carouselInner.children.length) % carouselInner.children.length;
        updateCarousel();
    });

    document.getElementById('next-btn')?.addEventListener('click', () => {
        activeIndex = (activeIndex + 1) % carouselInner.children.length;
        updateCarousel();
    });
}

const waChat = document.getElementById('wa-chat');
if (waChat) {
    const panel = document.getElementById('wa-chat-panel');
    const toggle = document.getElementById('wa-chat-toggle');
    const input = document.getElementById('wa-chat-input');
    const autosize = () => {
        input.style.height = 'auto';
        input.style.height = `${input.scrollHeight}px`;
    };
    const setOpen = (open) => {
        panel.hidden = !open;
        toggle.setAttribute('aria-expanded', String(open));
        if (open) {
            autosize();
            input.focus();
            input.setSelectionRange(input.value.length, input.value.length);
        } else {
            toggle.focus();
        }
    };
    toggle.addEventListener('click', () => setOpen(panel.hidden));
    document.getElementById('wa-chat-close')?.addEventListener('click', () => setOpen(false));
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !panel.hidden) setOpen(false);
    });
    input.addEventListener('input', autosize);
    input.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            input.form.requestSubmit();
        }
    });
    document.getElementById('wa-chat-form').addEventListener('submit', (e) => {
        e.preventDefault();
        const text = input.value.trim();
        const url = waChat.dataset.base + (text ? `?text=${encodeURIComponent(text)}` : '');
        window.gtag?.('event', 'whatsapp_chat', {transport_type: 'beacon'});
        window.open(url, '_blank', 'noopener,noreferrer');
    });
}
