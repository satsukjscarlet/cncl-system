(function () {
    'use strict';
    const $ = window.jQuery;
    const form = document.querySelector('form.user-editor');
    if (!form || !$) return;
    const context = form.querySelector('.user-editor-context');
    const role = form.elements.role;
    const center = form.elements.distribution_center_id;
    const unit = form.elements.sales_unit_id;
    const email = form.elements.email;
    const smartca = form.elements.smartca_user_id;
    const scope = form.elements.work_report_scope;
    const roleGroup = role.closest('.form-group');
    roleGroup.classList.add('user-role-band');
    form.querySelector('.card-body').insertBefore(roleGroup, context.nextSibling);
    const status = form.querySelector('#is_active').closest('.col-md-6');
    status.classList.add('user-status');
    roleGroup.append(status);
    const heading = document.createElement('h2');
    heading.className = 'user-section-heading';
    heading.textContent = 'Thông tin đăng nhập';
    roleGroup.after(heading);
    form.querySelector('.d-flex.justify-content-end').classList.add('user-actions');
    const initialSmartca = Boolean(smartca.value) || context.dataset.existingSigner === '1';
    let unitRequest;
    function display(group, visible) {
        if (!group) return;
        group.hidden = !visible;
        group.querySelectorAll('input, select, textarea').forEach(input => { input.disabled = !visible; });
    }
    function update() {
        const external = ['TrungTam', 'DonViBanHang'].includes(role.value);
        display(center.closest('.form-group'), external);
        center.required = external;
        if (unit) {
            display(unit.closest('.form-group'), role.value === 'DonViBanHang');
            unit.required = role.value === 'DonViBanHang';
            unit.disabled = role.value !== 'DonViBanHang' || !center.value;
        }
        email.required = external && context.dataset.existingExternal !== '1';
        form.querySelector('.user-email-required').hidden = !email.required;
        display(smartca.closest('.form-group'), initialSmartca || role.selectedOptions[0]?.dataset.canSign === '1');
        if (scope) {
            const internal = !external;
            display(form.querySelector('.user-work-settings'), internal);
            display(scope.closest('.form-group'), internal);
            display(form.elements.work_department.closest('.form-group'), internal);
            display(form.querySelector('.user-report-departments'), internal && scope.value === 'team');
        }
    }
    function clearUnit() {
        if (unitRequest) unitRequest.abort();
        if (unit) $(unit).empty().append(new Option('', '', true, true)).trigger('change');
    }
    $(role).on('change', function () { clearUnit(); update(); });
    $(center).on('change', function () { clearUnit(); update(); });
    if (scope) $(scope).on('change', update);
    if (unit && $.fn.select2) {
        $(unit).select2({
            width: '100%', placeholder: '-- Chọn đơn vị bán hàng --', allowClear: true,
            language: { searching: () => 'Đang tìm kiếm…', noResults: () => 'Không tìm thấy đơn vị bán hàng' },
            ajax: {
                url: context.dataset.unitUrl, dataType: 'json', delay: 250,
                data: params => ({ q: params.term || '', page: params.page || 1, distribution_center_id: center.value }),
                transport: function (params, success, failure) {
                    const selectedCenter = center.value;
                    unitRequest = $.ajax(params);
                    unitRequest.then(data => {
                        if (center.value === selectedCenter && role.value === 'DonViBanHang') success(data);
                    }, failure);
                    return unitRequest;
                },
                processResults: data => data
            }
        });
    }
    update();
    let timer, request;
    const username = form.elements.username;
    const feedback = form.querySelector('.user-username-feedback');
    username.addEventListener('input', function () {
        clearTimeout(timer);
        if (request) request.abort();
        feedback.textContent = '';
        const value = username.value.trim();
        if (!value) return;
        timer = setTimeout(async function () {
            request = new AbortController();
            const params = new URLSearchParams({ username: value });
            if (context.dataset.userId) params.set('exclude_id', context.dataset.userId);
            try {
                const response = await fetch(context.dataset.usernameUrl + '?' + params, {
                    signal: request.signal, headers: { Accept: 'application/json' }, cache: 'no-store'
                });
                if (!response.ok) return;
                const data = await response.json();
                if (username.value.trim() !== value) return;
                feedback.textContent = data.message;
                feedback.className = 'user-username-feedback d-block ' + (data.available ? 'text-success' : 'text-danger');
            } catch (_) { /* Server validation remains authoritative if the lookup fails. */ }
        }, 350);
    });
    document.querySelectorAll('.user-editor input[type=password], .user-password-reset input[type=password]').forEach(function (input, index) {
        input.autocomplete = 'new-password';
        input.minLength = 8;
        input.id = 'account-password-' + index;
        const label = input.closest('.form-group').querySelector('label');
        if (label) label.htmlFor = input.id;
        const wrapper = document.createElement('div');
        wrapper.className = 'input-group';
        input.before(wrapper);
        wrapper.append(input);
        const append = document.createElement('div');
        append.className = 'input-group-append';
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'btn btn-outline-secondary user-password-toggle';
        button.title = 'Hiện mật khẩu';
        button.setAttribute('aria-label', button.title);
        button.setAttribute('aria-controls', input.id);
        button.innerHTML = '<i class="fas fa-eye" aria-hidden="true"></i>';
        button.addEventListener('click', function () {
            input.type = input.type === 'password' ? 'text' : 'password';
            button.title = input.type === 'password' ? 'Hiện mật khẩu' : 'Ẩn mật khẩu';
            button.setAttribute('aria-label', button.title);
            button.setAttribute('aria-pressed', input.type === 'text' ? 'true' : 'false');
            button.firstChild.className = input.type === 'password' ? 'fas fa-eye' : 'fas fa-eye-slash';
        });
        append.append(button);
        wrapper.append(append);
    });
})();
