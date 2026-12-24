@push('scripts')
    <script>
        (function () {
            function syncLinkedFields(select, option) {
                var nameTarget = select.dataset.nameTarget ? document.querySelector(select.dataset.nameTarget) : null;
                var employeeTarget = select.dataset.employeeTarget ? document.querySelector(select.dataset.employeeTarget) : null;

                if (nameTarget) {
                    nameTarget.value = option ? (option.dataset.personnelName || '') : '';
                }

                if (employeeTarget) {
                    employeeTarget.value = option ? (option.dataset.employeeNumber || '') : '';
                }
            }

            function normalize(value) {
                return (value || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').trim();
            }

            function makeSearchable(select) {
                if (!select || select.dataset.searchableReady === '1') {
                    return;
                }

                select.dataset.searchableReady = '1';

                var wrapper = document.createElement('div');
                wrapper.style.position = 'relative';
                wrapper.style.zIndex = '3000';
                wrapper.className = 'searchable-wrapper';

                var input = document.createElement('input');
                input.type = 'text';
                input.placeholder = select.dataset.placeholder || 'Buscar personal...';
                input.className = 'searchable-input';
                input.autocomplete = 'off';

                var list = document.createElement('ul');
                list.className = 'searchable-list';
                list.style.position = 'fixed';
                list.style.zIndex = '3200';
                list.style.maxHeight = '220px';
                document.body.appendChild(list);
                list.style.overflowY = 'auto';
                list.style.margin = '4px 0 0';
                list.style.padding = '0';
                list.style.listStyle = 'none';
                list.style.background = '#fff';
                list.style.border = '1px solid #cbd5e1';
                list.style.borderRadius = '12px';
                list.style.boxShadow = '0 12px 24px rgba(15, 23, 42, .12)';
                list.hidden = true;

                var originalOptions = Array.from(select.options);

                function applyOption(option) {
                    if (!option) {
                        return;
                    }

                    select.value = option.value;
                    input.value = option.textContent.trim();
                    list.hidden = true;
                    syncLinkedFields(select, option);
                    select.dispatchEvent(new Event('change', { bubbles: true }));
                }

                function render(filter) {
                    var rect = input.getBoundingClientRect();
                    list.style.left = rect.left + 'px';
                    list.style.top = rect.bottom + 'px';
                    list.style.width = rect.width + 'px';

                    list.innerHTML = '';
                    // Cada palabra debe aparecer, en cualquier orden y sin importar acentos.
                    var terms = normalize(filter).split(/\s+/).filter(Boolean);
                    var shown = 0;

                    originalOptions.forEach(function (option, index) {
                        if (index === 0 || shown >= 60) {
                            return;
                        }

                        var text = option.textContent.trim();
                        var haystack = normalize(text);
                        if (!terms.every(function (term) { return haystack.indexOf(term) !== -1; })) {
                            return;
                        }
                        shown++;

                        var item = document.createElement('li');
                        item.textContent = text;
                        item.dataset.value = option.value;
                        item.style.padding = '10px 12px';
                        item.style.cursor = 'pointer';
                        item.addEventListener('mouseenter', function () {
                            item.style.background = '#eff6ff';
                        });
                        item.addEventListener('mouseleave', function () {
                            item.style.background = '#fff';
                        });
                        item.addEventListener('mousedown', function (event) {
                            event.preventDefault();
                            applyOption(option);
                        });
                        list.appendChild(item);
                    });

                    list.hidden = list.children.length === 0;
                }

                input.addEventListener('focus', function () {
                    input.select();
                    render(input.value);
                });

                input.addEventListener('input', function () {
                    render(this.value);
                });

                // Con data-clearable: borrar el texto regresa a la primera opción (vacía) y un texto sin elegir vuelve a lo elegido.
                if (select.dataset.clearable !== undefined) {
                    input.addEventListener('blur', function () {
                        if (input.value.trim() === '' && select.value !== '') {
                            select.value = '';
                            select.dispatchEvent(new Event('change', { bubbles: true }));
                        }
                        input.value = select.value ? select.selectedOptions[0].textContent.trim() : '';
                        list.hidden = true;
                    });
                }

                input.addEventListener('keydown', function (event) {
                    if (event.key !== 'Enter') {
                        return;
                    }

                    event.preventDefault();

                    var firstVisible = list.querySelector('li');
                    if (!firstVisible) {
                        return;
                    }

                    var selectedOption = originalOptions.find(function (option) {
                        return option.value === firstVisible.dataset.value;
                    });

                    applyOption(selectedOption);
                });

                document.addEventListener('click', function (event) {
                    if (!wrapper.contains(event.target)) {
                        list.hidden = true;
                    }
                });

                select.parentNode.insertBefore(wrapper, select);
                wrapper.appendChild(input);
                document.body.appendChild(list);
                select.style.display = 'none';

                var selectedOption = select.selectedOptions[0];
                if (selectedOption && selectedOption.value) {
                    input.value = selectedOption.textContent.trim();
                    syncLinkedFields(select, selectedOption);
                } else {
                    syncLinkedFields(select, null);
                }
            }

            document.querySelectorAll('.searchable-select').forEach(makeSearchable);
        })();
    </script>
@endpush
