document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('input[type="password"]:not([data-password-toggle-ready])').forEach(function (input) {
        input.dataset.passwordToggleReady = 'true';
        input.style.paddingRight = '3rem';

        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'password-visibility-toggle';
        button.setAttribute('aria-label', 'Show password');
        button.setAttribute('aria-pressed', 'false');
        button.innerHTML = '<i class="bi bi-eye" aria-hidden="true"></i>';
        Object.assign(button.style, {
            position: 'absolute', right: '0.65rem', top: '50%', transform: 'translateY(-50%)',
            border: '0', background: 'transparent', color: 'inherit', cursor: 'pointer',
            padding: '0.25rem', lineHeight: '1', zIndex: '3'
        });

        const wrapper = document.createElement('span');
        wrapper.className = 'password-visibility-field';
        Object.assign(wrapper.style, { display: 'block', position: 'relative', width: '100%' });
        input.parentNode.insertBefore(wrapper, input);
        wrapper.appendChild(input);
        wrapper.appendChild(button);

        button.addEventListener('click', function () {
            const visible = input.type === 'password';
            input.type = visible ? 'text' : 'password';
            button.setAttribute('aria-label', visible ? 'Hide password' : 'Show password');
            button.setAttribute('aria-pressed', String(visible));
            button.innerHTML = '<i class="bi ' + (visible ? 'bi-eye-slash' : 'bi-eye') + '" aria-hidden="true"></i>';
            input.focus();
        });
    });
});
