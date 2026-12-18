/**
 * Article de blog : barre de progression, sommaire actif, copie du lien,
 * partage natif. Ne fait rien hors d'un article.
 */
const article = document.querySelector('[data-blog-article]');

if (article) {
    // Barre de progression de lecture.
    const bar = document.querySelector('[data-blog-progress]');
    const prose = article.querySelector('[data-blog-prose]');
    if (bar && prose) {
        let ticking = false;
        const update = () => {
            const rect = prose.getBoundingClientRect();
            const total = rect.height - window.innerHeight * 0.6;
            const read = Math.min(1, Math.max(0, -rect.top / Math.max(1, total)));
            bar.style.transform = `scaleX(${read})`;
            ticking = false;
        };
        window.addEventListener('scroll', () => {
            if (!ticking) {
                ticking = true;
                requestAnimationFrame(update);
            }
        }, { passive: true });
        update();
    }

    // Sommaire : fermé par défaut sur mobile, section en cours surlignée.
    const toc = article.querySelector('[data-blog-toc]');
    if (toc && window.matchMedia('(max-width: 1023px)').matches) {
        toc.open = false;
    }

    const links = [...article.querySelectorAll('[data-toc-link]')];
    const targets = links
        .map((link) => document.getElementById(decodeURIComponent(link.hash.slice(1))))
        .filter(Boolean);

    if (targets.length && 'IntersectionObserver' in window) {
        const setActive = (id) => {
            links.forEach((link) => {
                const active = link.hash === '#' + id;
                link.classList.toggle('is-active', active);
                if (active) {
                    link.setAttribute('aria-current', 'true');
                } else {
                    link.removeAttribute('aria-current');
                }
            });
        };

        const observer = new IntersectionObserver((entries) => {
            const visible = entries
                .filter((entry) => entry.isIntersecting)
                .sort((a, b) => a.boundingClientRect.top - b.boundingClientRect.top);
            if (visible[0]) {
                setActive(visible[0].target.id);
            }
        }, { rootMargin: '-90px 0px -65% 0px' });

        targets.forEach((target) => observer.observe(target));

        links.forEach((link) => link.addEventListener('click', () => {
            if (toc && window.matchMedia('(max-width: 1023px)').matches) {
                toc.open = false;
            }
        }));
    }

    // Copier le lien.
    document.querySelectorAll('[data-blog-copy]').forEach((button) => {
        button.addEventListener('click', async () => {
            const url = button.dataset.blogCopy;
            try {
                await navigator.clipboard.writeText(url);
            } catch {
                const input = document.createElement('input');
                input.value = url;
                document.body.appendChild(input);
                input.select();
                document.execCommand('copy');
                input.remove();
            }
            const label = button.getAttribute('aria-label');
            button.classList.add('is-copied');
            button.setAttribute('aria-label', button.dataset.copiedLabel);
            button.title = button.dataset.copiedLabel;
            window.gtag?.('event', 'share', { method: 'copy', content_type: 'article', transport_type: 'beacon' });
            setTimeout(() => {
                button.classList.remove('is-copied');
                button.setAttribute('aria-label', label);
                button.title = label;
            }, 2000);
        });
    });

    // Partage natif (mobile).
    if (navigator.share) {
        document.querySelectorAll('.blog-share-native').forEach((item) => { item.hidden = false; });
        document.querySelectorAll('[data-blog-share]').forEach((button) => {
            button.addEventListener('click', () => {
                navigator.share({ title: button.dataset.title, url: button.dataset.url }).catch(() => {});
            });
        });
    }

    // Suivi des partages et du bouton d'action.
    article.querySelectorAll('.blog-share-list a').forEach((link) => {
        link.addEventListener('click', () => {
            window.gtag?.('event', 'share', { method: link.getAttribute('aria-label'), content_type: 'article', transport_type: 'beacon' });
        });
    });
    article.querySelectorAll('[data-blog-cta]').forEach((link) => {
        link.addEventListener('click', () => {
            window.gtag?.('event', 'blog_cta', { article: link.dataset.blogCta, transport_type: 'beacon' });
        });
    });
}
