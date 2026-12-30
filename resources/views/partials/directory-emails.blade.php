{{--
    Sugiere correos del Directorio en los campos con data-directory-email; siempre se puede escribir otro.
    Con data-add-email="id" el correo elegido se agrega a esa lista (un correo por renglón) en vez de quedarse en el campo.
--}}
@if($directoryEmails)
@push('scripts')
<script>
(function () {
    const contacts = @json($directoryEmails);
    const normalize = text => (text || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    const list = document.createElement('ul');
    list.id = 'directoryEmailList';
    list.setAttribute('role', 'listbox');
    list.hidden = true;
    list.style.cssText = 'position:fixed; z-index:3200; max-height:220px; overflow-y:auto; margin:0; padding:0; list-style:none; background:#fff; border:1px solid #cbd5e1; border-radius:12px; box-shadow:0 12px 24px rgba(15,23,42,.12);';
    document.body.appendChild(list);
    let input = null, active = -1;

    function place() {
        if (!input || list.hidden) return;
        const box = input.getBoundingClientRect(), above = innerHeight - box.bottom < 180 && box.top > 230;
        list.style.left = box.left + 'px';
        list.style.width = box.width + 'px';
        list.style.top = above ? 'auto' : (box.bottom + 4) + 'px';
        list.style.bottom = above ? (innerHeight - box.top + 4) + 'px' : 'auto';
    }
    function mark(index) {
        active = index;
        [...list.children].forEach((item, i) => {
            item.style.background = i === index ? '#eff6ff' : '#fff';
            item.setAttribute('aria-selected', i === index);
        });
        list.children[index]?.scrollIntoView({ block: 'nearest' });
    }
    function choose(email) {
        const target = input.dataset.addEmail && document.getElementById(input.dataset.addEmail);
        if (target) {
            const lines = target.value.split(/[\s,;]+/).filter(Boolean);
            if (!lines.some(line => line.toLowerCase() === email)) lines.push(email);
            target.value = lines.join('\n');
            target.rows = Math.max(3, lines.length + 1);
            input.value = '';
        } else {
            input.value = email;
        }
        list.hidden = true;
    }
    function render() {
        // Cada palabra debe aparecer, en cualquier orden y sin importar acentos.
        const words = normalize(input.value).split(/\s+/).filter(Boolean);
        list.replaceChildren(...contacts
            .filter(c => { const text = normalize([c.name, c.email, c.title].join(' ')); return words.every(word => text.includes(word)); })
            .slice(0, 60)
            .map((c, i) => {
                const item = document.createElement('li'), mail = document.createElement('small');
                item.setAttribute('role', 'option');
                item.style.cssText = 'padding:8px 12px; cursor:pointer; overflow-wrap:anywhere;';
                item.textContent = [c.name, c.title].filter(Boolean).join(' · ');
                mail.style.display = 'block';
                mail.textContent = c.email;
                item.appendChild(mail);
                item.addEventListener('mousemove', () => { if (active !== i) mark(i); });
                item.addEventListener('mousedown', event => { event.preventDefault(); choose(c.email); });
                return item;
            }));
        active = -1;
        list.hidden = !list.children.length;
        place();
    }

    document.querySelectorAll('[data-directory-email]').forEach(field => {
        field.autocomplete = 'off'; // las sugerencias del navegador taparían la lista
        field.addEventListener('focus', () => { input = field; render(); });
        field.addEventListener('click', () => { if (list.hidden) { input = field; render(); } });
        field.addEventListener('input', () => { input = field; render(); });
        field.addEventListener('blur', () => { list.hidden = true; });
        field.addEventListener('keydown', event => {
            const count = list.hidden ? 0 : list.children.length;
            if (count && (event.key === 'ArrowDown' || event.key === 'ArrowUp')) {
                event.preventDefault();
                mark(event.key === 'ArrowDown' ? (active + 1) % count : (active > 0 ? active : count) - 1);
            } else if (event.key === 'Enter' && (count && active >= 0 || field.dataset.addEmail)) {
                event.preventDefault();
                if (count) list.children[Math.max(active, 0)].dispatchEvent(new MouseEvent('mousedown', { cancelable: true }));
            } else if (event.key === 'Escape' && count) {
                event.stopPropagation(); // cierra la lista, no la ventana
                list.hidden = true;
            }
        });
    });
    addEventListener('scroll', place, true);
    addEventListener('resize', place);
})();
</script>
@endpush
@endif
