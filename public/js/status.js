const tip = document.createElement('div');
tip.className = 'tooltip';
tip.hidden = true;
document.body.appendChild(tip);

document.querySelectorAll('.bar').forEach((bar) => {
    bar.addEventListener('mouseenter', () => {
        tip.textContent = bar.dataset.tip || '';
        tip.hidden = false;
        const rect = bar.getBoundingClientRect();
        tip.style.left = `${rect.left + (rect.width / 2)}px`;
        tip.style.top = `${rect.top - 8}px`;
    });

    bar.addEventListener('mouseleave', () => {
        tip.hidden = true;
    });
});

document.querySelectorAll('[data-group]').forEach((group) => {
    const button = group.querySelector('.group-toggle');
    const body = group.querySelector('.group-body');

    button?.addEventListener('click', () => {
        const open = button.getAttribute('aria-expanded') === 'true';
        button.setAttribute('aria-expanded', open ? 'false' : 'true');
        if (body) {
            body.hidden = open;
        }
    });
});

const dialog = document.getElementById('subscribe-dialog');

document.querySelectorAll('[data-subscribe]').forEach((button) => {
    button.addEventListener('click', () => dialog?.showModal());
});

dialog?.querySelector('[data-close]')?.addEventListener('click', () => dialog.close());
