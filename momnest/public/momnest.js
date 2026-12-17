document.addEventListener('DOMContentLoaded', () => {
    window.lucide?.createIcons();

    const nav = document.querySelector('.site-nav');
    const workspaceNav = document.querySelector('[data-workspace-nav]');
    const desktop = window.matchMedia('(min-width: 761px)');
    const updateNavigation = () => {
        [nav, workspaceNav].filter(Boolean).forEach((details) => {
            details.open = desktop.matches;
        });
    };
    updateNavigation();
    desktop.addEventListener('change', updateNavigation);
    nav?.addEventListener('click', (event) => {
        if (!desktop.matches && event.target.closest('a')) nav.open = false;
    });

    for (const link of document.querySelectorAll('.sidebar a')) {
        if (new URL(link.href).pathname === window.location.pathname)
            link.setAttribute('aria-current', 'page');
    }

    for (const control of document.querySelectorAll('[data-reveal]')) {
        control.addEventListener('click', () => {
            const input = control.previousElementSibling;
            input.type = input.type === 'password' ? 'text' : 'password';
            control.setAttribute('aria-pressed', String(input.type === 'text'));
        });
    }

    for (const field of document.querySelectorAll('[data-local-date]')) {
        const text = field.querySelector('[data-local-date-text]');
        const button = field.querySelector('[data-local-date-button]');
        const picker = field.querySelector('[data-local-date-picker]');
        if (typeof picker.showPicker !== 'function') continue;

        button.hidden = false;
        button.addEventListener('click', () => {
            const parts = /^(\d{1,2})\/(\d{1,2})\/(\d{4})(?:\s+(\d{2}:\d{2}))?/.exec(text.value.trim());
            picker.value = '';
            if (parts) {
                const [, day, month, year, time] = parts;
                const isoDay = [year, month.padStart(2, '0'), day.padStart(2, '0')].join('-');
                picker.value = picker.type === 'datetime-local' ? isoDay + 'T' + (time ?? '00:00') : isoDay;
            }
            try {
                picker.showPicker();
            } catch {
                text.focus();
            }
        });
        picker.addEventListener('change', () => {
            if (!picker.value) return;
            const [isoDay, time] = picker.value.split('T');
            const [year, month, day] = isoDay.split('-');
            text.value = [day, month, year].join('/') + (time ? ' ' + time : '');
            text.dispatchEvent(new Event('input', { bubbles: true }));
        });
    }

    document.addEventListener(
        'invalid',
        (event) => {
            const field = event.target;
            const validity = field.validity;
            if (!validity || validity.customError) return;

            let message = 'Vui lòng kiểm tra giá trị đã nhập.';
            if (validity.valueMissing) message = 'Vui lòng điền hoặc chọn thông tin này.';
            else if (validity.typeMismatch && field.type === 'email')
                message = 'Vui lòng nhập địa chỉ thư điện tử hợp lệ.';
            else if (validity.typeMismatch && field.type === 'url')
                message = 'Vui lòng nhập địa chỉ liên kết hợp lệ.';
            else if (validity.rangeUnderflow) message = 'Giá trị tối thiểu là ' + field.min + '.';
            else if (validity.rangeOverflow) message = 'Giá trị tối đa là ' + field.max + '.';
            else if (validity.tooLong)
                message = 'Thông tin này được nhập tối đa ' + field.maxLength + ' ký tự.';
            field.setCustomValidity(message);
        },
        true,
    );
    const clearFieldError = (event) => event.target.setCustomValidity?.('');
    document.addEventListener('input', clearFieldError);
    document.addEventListener('change', clearFieldError);

    for (const control of document.querySelectorAll('[data-ml]')) {
        control.addEventListener('click', () => {
            const input = control.form.elements.ml;
            input.value = control.dataset.ml;
            input.focus();
        });
    }

    const foodSelect = document.querySelector('[data-food-select]');
    if (foodSelect) {
        const warning = document.querySelector('[data-food-warning]');
        const update = (changed) => {
            const option = foodSelect.selectedOptions[0];
            const text = option?.dataset.warning ?? '';
            const source = warning.querySelector('a');
            warning.querySelector('span').textContent = text;
            warning.hidden = !text.trim();
            source.hidden = !option?.dataset.source;
            if (!source.hidden) source.href = option.dataset.source;
            if (changed && option?.dataset.portion)
                foodSelect.form.elements.grams.value = Number(option.dataset.portion);
        };
        update(false);
        foodSelect.addEventListener('change', () => update(true));
    }

    for (const form of document.querySelectorAll('[data-confirm]')) {
        form.addEventListener('submit', async (event) => {
            if (form.dataset.confirmed) return;
            event.preventDefault();
            const message = form.dataset.confirm;
            const accepted = window.Swal
                ? (
                      await window.Swal.fire({
                          text: message,
                          showCancelButton: true,
                          confirmButtonText: 'Xác nhận',
                          cancelButtonText: 'Hủy',
                          confirmButtonColor: '#28543e',
                      })
                  ).isConfirmed
                : window.confirm(message);
            if (accepted) {
                form.dataset.confirmed = '1';
                form.requestSubmit(event.submitter);
            }
        });
    }

    for (const builder of document.querySelectorAll('[data-recipe-builder]')) {
        const rows = builder.querySelector('[data-recipe-rows]');
        const template = builder.querySelector('[data-recipe-template]');
        const add = builder.querySelector('[data-recipe-add]');
        let nextIndex =
            Math.max(
                -1,
                ...Array.from(rows.querySelectorAll('select'), (field) =>
                    Number(field.name.match(/\[(\d+)\]/)?.[1] ?? -1),
                ),
            ) + 1;
        const sync = () => {
            add.disabled = rows.children.length >= 20;
        };
        add.addEventListener('click', () => {
            const row = template.content.cloneNode(true);
            row.querySelectorAll('[name]').forEach((field) => {
                field.name = field.name.replace('RECIPE_INDEX', String(nextIndex));
            });
            nextIndex += 1;
            rows.append(row);
            window.lucide?.createIcons();
            rows.lastElementChild.querySelector('select')?.focus();
            sync();
        });
        rows.addEventListener('click', (event) => {
            const remove = event.target.closest('[data-recipe-remove]');
            if (!remove) return;
            const row = remove.closest('[data-recipe-row]');
            if (rows.children.length === 1)
                row.querySelectorAll('[name]').forEach((field) => {
                    field.value = '';
                });
            else row.remove();
            add.focus();
            sync();
        });
        sync();
    }

    if (window.Chart) {
        const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        const draw = (canvas) => {
            const config = JSON.parse(canvas.dataset.chart);
            config.options = {
                responsive: true,
                maintainAspectRatio: false,
                locale: 'vi-VN',
                ...config.options,
            };
            if (reducedMotion) config.options.animation = false;
            new window.Chart(canvas, config);
        };
        const charts = document.querySelectorAll('[data-chart]');
        if ('IntersectionObserver' in window) {
            const observer = new IntersectionObserver(
                (entries) => {
                    entries
                        .filter((entry) => entry.isIntersecting)
                        .forEach((entry) => {
                            draw(entry.target);
                            observer.unobserve(entry.target);
                        });
                },
                { rootMargin: '160px' },
            );
            charts.forEach((canvas) => observer.observe(canvas));
        } else charts.forEach(draw);
    }

    const clock = document.querySelector('[data-clock]');
    if (clock) {
        const start = new Date(clock.dataset.clock).getTime();
        const update = () => {
            const seconds = Math.max(0, Math.floor((Date.now() - start) / 1000));
            const parts = [Math.floor(seconds / 3600), Math.floor(seconds / 60) % 60, seconds % 60];
            clock.textContent = parts.map((value) => String(value).padStart(2, '0')).join(':');
        };
        update();
        window.setInterval(update, 1000);
    }

    const printButton = document.querySelector('[data-print]');
    printButton?.addEventListener('click', () => window.print());

    const waterForm = document.querySelector('[data-water-form]');
    if (waterForm)
        waterForm.addEventListener('submit', async (event) => {
            if (!event.submitter) return;
            event.preventDefault();
            const status = document.querySelector('[data-water-status]');
            const buttons = [...waterForm.querySelectorAll('button')];
            buttons.forEach((button) => {
                button.disabled = true;
            });
            const data = new FormData(waterForm);
            data.set('ml', event.submitter.value);
            try {
                const response = await fetch(waterForm.action, {
                    method: 'POST',
                    headers: { Accept: 'application/json' },
                    body: data,
                });
                if (!response.ok || response.redirected) throw new Error('Không lưu được lượng nước.');
                const result = await response.json();
                document.querySelector('[data-water-total]').textContent = result.water;
                const progress = document.querySelector('[data-water-progress]');
                if (progress) progress.value = Math.min(result.water, progress.max);
                status.textContent = result.message;
            } catch {
                status.textContent = 'Chưa xác nhận được bản ghi. Hãy mở lịch sử để kiểm tra.';
            } finally {
                buttons.forEach((button) => {
                    button.disabled = false;
                });
            }
        });
});
