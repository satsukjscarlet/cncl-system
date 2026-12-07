const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { chromium } = require(process.env.CNCL_PLAYWRIGHT_MODULE || 'playwright');

// Serve only snapshots and public assets inside Playwright; never contact the application.
const root = path.resolve(__dirname, '..', 'public');
const snapshots = process.env.CNCL_UI_SNAPSHOT_DIR;
assert(snapshots && fs.existsSync(snapshots), 'Generate test HTML with CNCL_UI_SNAPSHOT_DIR first.');
const output = path.join(snapshots, 'screenshots');
fs.mkdirSync(output, { recursive: true });
const mime = { '.css': 'text/css', '.js': 'application/javascript', '.svg': 'image/svg+xml', '.png': 'image/png', '.jpg': 'image/jpeg', '.woff2': 'font/woff2', '.woff': 'font/woff', '.ttf': 'font/ttf' };
const pages = fs.readdirSync(snapshots).filter(name => name.endsWith('.html')).map(name => name.slice(0, -5))
    .filter(name => !process.env.CNCL_UI_PAGES || process.env.CNCL_UI_PAGES.split(',').includes(name));

(async () => {
    const browser = await chromium.launch({
        headless: true,
        ...(process.env.CNCL_BROWSER_BIN ? { executablePath: process.env.CNCL_BROWSER_BIN } : {}),
    });
    const results = [];
    try {
        for (const viewport of [{ width: 1440, height: 900 }, { width: 390, height: 844 }]) {
            for (const name of pages) {
                const page = await browser.newPage({ viewport });
                const errors = [];
                const writes = [];
                page.on('pageerror', error => errors.push(error.message));
                await page.route('**/*', async route => {
                    const request = route.request();
                    if (request.method() !== 'GET') {
                        writes.push(request.method() + ' ' + request.url());
                        return route.fulfill({ status: 405, body: 'UI review is read-only.' });
                    }
                    const url = new URL(request.url());
                    if (url.hostname !== 'cncl-ui.test') return route.abort();
                    if (url.pathname === '/users/check-username') return route.fulfill({ contentType: 'application/json', body: JSON.stringify({ available: false, message: 'Tên đăng nhập đã được sử dụng.' }) });
                    if (url.pathname === '/users/sales-unit-options') return route.fulfill({ contentType: 'application/json', body: JSON.stringify({ results: [{ id: 991, text: 'TEST - Đơn vị thử nghiệm' }], pagination: { more: false } }) });
                    if (url.pathname.startsWith('/__review/')) {
                        const fixture = url.pathname.split('/').pop();
                        if (!pages.includes(fixture)) return route.fulfill({ status: 404 });
                        return route.fulfill({
                            contentType: 'text/html; charset=utf-8',
                            body: fs.readFileSync(path.join(snapshots, fixture + '.html'), 'utf8').replaceAll('http://localhost', 'http://cncl-ui.test'),
                        });
                    }
                    if (url.pathname.endsWith('/feed')) return route.fulfill({ contentType: 'application/json', body: '{"label":0,"dropdown":""}' });
                    const file = path.resolve(root, '.' + decodeURIComponent(url.pathname));
                    if (!file.startsWith(root + path.sep) || !fs.existsSync(file) || !fs.statSync(file).isFile()) {
                        return route.fulfill({ status: 404 });
                    }
                    return route.fulfill({ path: file, contentType: mime[path.extname(file)] || 'application/octet-stream' });
                });
                try {
                    await page.goto('http://cncl-ui.test/__review/' + name, { waitUntil: 'networkidle' });
                    if (name.startsWith('settings-signer-')) {
                        const signerForm = page.locator('form[action$="/system-settings/hard-copy-signer"]');
                        if (name.endsWith('readonly')) {
                            assert.equal(await signerForm.count(), 0);
                            assert(await page.locator('input[name="smartca_signature_text"], textarea[name="smartca_signature_text"]').isDisabled());
                        } else {
                            assert.equal(await signerForm.count(), 1);
                            assert.equal(await signerForm.locator('form').count(), 0, 'Nested form');
                            const input = signerForm.locator('input[name="hard_copy_signer_name"]');
                            assert(await input.isEnabled());
                            await input.fill('Nguyễn Thị Lan');
                            assert(await input.evaluate(el => el.checkValidity()));
                            assert.equal(await signerForm.locator('input[name="smartca_signature_text"], textarea[name="smartca_signature_text"]').count(), 0);
                        }
                        if (name === 'settings-signer-only') {
                            assert.equal(await page.locator('[name="login_device_max_per_user"]').count(), 0);
                            assert.equal(await page.locator('[name="smartca_signature_text"]').count(), 0);
                        }
                    }
                    if (name.startsWith('user-editor-')) {
                        assert(await page.locator('.user-role-band').isVisible());
                        assert(await page.locator('input[name="smartca_user_id"]').isDisabled() === false || name.endsWith('create'));
                        await page.locator('input[name="username"]').fill('occupied');
                        await page.waitForFunction(() => document.querySelector('.user-username-feedback').textContent.length > 0);
                        await page.evaluate(() => window.jQuery('select[name="role"]').val('DonViBanHang').trigger('change'));
                        assert(await page.locator('input[name="email"]').evaluate(el => el.required));
                        assert(await page.locator('#user_sales_unit_id').isDisabled());
                        await page.evaluate(() => {
                            const center = document.querySelector('select[name="distribution_center_id"]');
                            window.jQuery(center).val(center.options[1].value).trigger('change');
                        });
                        assert(await page.locator('#user_sales_unit_id').isEnabled());
                        await page.locator('#user_sales_unit_id + .select2 .select2-selection').click();
                        await page.getByRole('option', { name: 'TEST - Đơn vị thử nghiệm', exact: true }).click();
                        assert.equal(await page.locator('#user_sales_unit_id').inputValue(), '991');
                        await page.evaluate(() => window.jQuery('select[name="distribution_center_id"]').val('').trigger('change'));
                        assert.equal(await page.locator('#user_sales_unit_id').inputValue(), '');
                        await page.evaluate(() => window.jQuery('select[name="role"]').val('DVKH').trigger('change'));
                        const password = page.locator('input[name="password"]').first();
                        if (await password.count()) {
                            await page.locator('.user-password-toggle').first().click();
                            assert.equal(await password.getAttribute('type'), 'text');
                            await page.locator('.user-password-toggle').first().click();
                            assert.equal(await password.getAttribute('type'), 'password');
                        }
                        await page.evaluate(() => window.scrollTo(0, 0));
                    }
                    if (await page.locator('#monthlyChart').count()) {
                        await page.waitForFunction(() => window.Chart && Chart.getChart(document.getElementById('monthlyChart')));
                        assert(await page.locator('#monthlyChart').evaluate(canvas => {
                            const pixels = canvas.getContext('2d').getImageData(0, 0, canvas.width, canvas.height).data;
                            return pixels.some((value, index) => index % 4 === 3 && value > 0);
                        }), 'Dashboard chart is blank');
                    }
                    const bar = page.locator('.workflow-action-bar');
                    const detail = await bar.count() > 0;
                    const deliveryDate = page.locator('#delivery_date');
                    if (name.startsWith('account-email-')) {
                        assert(await page.locator('[data-account-email-warning]').isVisible());
                        assert(await page.locator('[data-account-email-warning] a[href$="/profile"]').count() > 0);
                        if (await page.locator('#request-submit-button').count()) {
                            assert(await page.locator('#request-submit-button').isDisabled());
                            const commitment = page.locator('#customer_commitment_confirmed');
                            if (!await commitment.isChecked()) await page.locator('label[for="customer_commitment_confirmed"]').click();
                            assert(await page.locator('#request-submit-button').isDisabled());
                            assert(await page.locator('button[name="request_action"][value="draft"]').isEnabled());
                        } else {
                            assert(await page.locator('[data-target="#submitDraftModal"]').isDisabled());
                        }
                    }
                    if (name === 'sales-unit-create') {
                        assert(await page.locator('select[name="sales_unit_id"]').isDisabled());
                        assert(await page.locator('input[type="hidden"][name="sales_unit_id"]').inputValue());
                        assert((await page.locator('#request-submit-button').textContent()).includes('Gửi Trung tâm'));
                    }
                    if (name === 'sales-unit-center-review') {
                        await page.locator('[data-target="#returnSalesUnitModal"]').click();
                        await page.locator('#sales_unit_return_reason').waitFor({ state: 'visible' });
                        assert(await page.locator('#sales_unit_return_reason').evaluate(el => el.required));
                        await page.locator('#returnSalesUnitModal .modal-footer [data-dismiss="modal"]').click();
                        await page.locator('#returnSalesUnitModal').waitFor({ state: 'hidden' });
                        await page.locator('.modal-backdrop').waitFor({ state: 'detached' });
                    }
                    if (name === 'sales-unit-certificate') {
                        assert.equal(await page.locator('#hard-copy-supplement-panel').count(), 0);
                        assert.equal(await page.locator('[data-target="#reissueModal"]').count(), 0);
                        assert.equal(await page.locator('.js-print-hard-copy').count(), 0);
                        assert(await page.locator('a[href$="/pdf"]').count() > 0);
                    }
                    if (name === 'user-permissions') {
                        assert(await page.locator('.permission-row').count() > 50);
                        const select = page.locator('select[name="overrides[product.view]"]');
                        assert.equal(await select.inputValue(), 'deny');
                        await select.selectOption('allow');
                        assert.equal((await select.locator('xpath=ancestor::tr').locator('.permission-result').textContent()).trim(), 'Được phép');
                        assert.equal((await page.locator('#permission-change-count').textContent()).trim(), '1 quyền thay đổi');
                        await select.selectOption('deny');
                        await page.locator('#permission-search').fill('quan ly thiet bi');
                        assert.equal(await page.locator('.permission-row:visible').count(), 1);
                        assert(await page.locator('#account-permission-form').evaluate(form => new FormData(form).has('overrides[product.view]')));
                        await page.locator('#permission-search').fill('');
                    }
                    if (name.startsWith('work-report')) {
                        const expectedSections = name.endsWith('-self') ? 3 : name.endsWith('-team') ? 4 : 8;
                        assert.equal(await page.locator('.work-section').count(), expectedSections);
                        assert(await page.getByText('Định nghĩa số liệu', { exact: true }).isVisible());
                        if (name.endsWith('-self')) {
                            assert.equal(await page.locator('#work-user').count(), 0);
                            assert.equal(await page.locator('select[name="department"]').count(), 0);
                            assert.equal(await page.locator('.work-section[data-kind="signed"]').count(), 0);
                        }
                        if (name.endsWith('-team')) {
                            assert.equal(await page.locator('#work-user').count(), 1);
                            assert.equal(await page.locator('select[name="department"]').count(), 0);
                            assert.equal(await page.locator('.work-section[data-kind="dvkh_approve"]').count(), 0);
                        }
                        for (const table of await page.locator('.work-matrix table').all()) {
                            const columns = await table.locator('thead th').count();
                            assert.equal(columns, 31, 'Leap-year February must have 29 day columns plus label and total');
                            let sectionTotal = 0;
                            for (const row of await table.locator('tbody tr').all()) {
                                const cells = await row.locator('td').allTextContents();
                                assert.equal(cells.length, 30);
                                const daily = cells.slice(0, -1).map(value => Number(value.trim()));
                                const total = Number(cells.at(-1).trim());
                                assert.equal(daily.reduce((sum, value) => sum + value, 0), total);
                                sectionTotal += total;
                            }
                            const footer = await table.locator('tfoot th').allTextContents();
                            assert.equal(Number(footer.at(-1).trim()), sectionTotal);
                        }
                    }
                    if (name.startsWith('supplement-report')) {
                        assert.equal(await page.locator('.supplement-report-kpis .small-box').count(), 4);
                        assert.equal(await page.locator('.supplement-report-secondary > div').count(), 5);
                        assert(await page.locator('.supplement-filter details').evaluate(el => el.open));
                        assert.equal(await page.locator('#supplement-center').count(), name.endsWith('-center') ? 0 : 1);
                        assert(await page.getByText('Định nghĩa số liệu', {exact: true}).isVisible());
                        if (name.endsWith('-empty')) {
                            assert.equal(await page.locator('.supplement-report-kpis h3').allTextContents().then(values => values.every(value => value.trim() === '0')), true);
                        }
                    }
                    if (name === 'hard-copy-completed-report') {
                        assert.equal(await page.locator('.hard-copy-kpi .small-box').count(), 4);
                        assert(await page.locator('.hard-copy-kpi').getByText('Tờ In đơn dự kiến', {exact: true}).isVisible());
                        assert(await page.locator('.hard-copy-kpi').getByText('Tờ In bộ dự kiến', {exact: true}).isVisible());
                        const detailTable = page.locator('.hard-copy-table');
                        assert.equal(await detailTable.locator('tbody tr').count(), 2);
                        const headers = await detailTable.locator('thead th').count();
                        for (const row of await detailTable.locator('tbody tr').all()) {
                            assert.equal(await row.locator('td').count(), headers, 'Report column mismatch');
                        }
                        assert.equal(headers, 16);
                        assert(await page.getByText('Định nghĩa số liệu', {exact: true}).isVisible());
                        assert.equal(await detailTable.locator('a[href*="quality_certificate_id="]').count(), 2);
                        await detailTable.scrollIntoViewIfNeeded();
                        await page.screenshot({path: path.join(output, `${name}-${viewport.width}-detail.png`)});
                        await page.evaluate(() => scrollTo(0, 0));
                    }
                    if (name.startsWith('supplement-list-')) {
                        assert.equal(await page.locator('.supplement-filter-panel').count(), 1);
                        assert.equal(await page.locator('.supplement-list-heading').count(), 1);
                        assert.equal(await page.locator('#supplement-center').count(), name.endsWith('-center') ? 0 : 1);
                        assert(await page.locator('a[aria-label^="Xem chi tiết BSKT-"]').first().isVisible());
                        const advanced = page.locator('.supplement-filter details');
                        await advanced.locator('summary').click();
                        assert(await advanced.evaluate(el => el.open), 'Advanced filters did not open');
                        await advanced.locator('summary').click();
                    }
                    if (name.startsWith('supplement-certificate-')) {
                        await page.locator('a[href="#hard-copy-supplement-panel"]').click();
                        assert(await page.locator('#hard-copy-supplement-panel').evaluate(el => el.open), 'Supplement panel did not open');
                        const createForm = page.locator('#hard-copy-supplement-panel form');
                        assert.equal(await createForm.count(), name.endsWith('-center') ? 1 : 0);
                        if (name.endsWith('-center')) assert(await createForm.locator('input[name="quantity"]').isVisible());
                    }
                    if (name === 'supplement-ptn') {
                        let dialogs = 0;
                        page.once('dialog', dialog => { dialogs++; return dialog.dismiss(); });
                        await page.locator('button[form="completeSupplementForm"]').click();
                        assert.equal(dialogs, 1, 'Supplement completion confirmation did not open');
                        assert.equal(await page.locator('.cncl-loading').count(), 0, 'Cancel completion left loading active');
                    }
                    if (name.startsWith('group-default-')) {
                        const select = page.locator('#default_quality_standard_id');
                        const box = page.locator('#default_quality_standard_id + .select2 .select2-selection--single');
                        assert.equal(await box.evaluate(el => Math.round(el.getBoundingClientRect().height)), 40);
                        assert.equal(await box.evaluate(el => getComputedStyle(el).display), 'flex');
                        await box.click();
                        const search = page.locator('.select2-container--open .select2-search__field');
                        await search.waitFor({ state: 'visible' });
                        await page.waitForFunction(() => document.activeElement?.classList.contains('select2-search__field'));
                        await search.fill('STD-A');
                        const result = page.locator('.select2-results__option--selectable').filter({ hasText: 'STD-A' });
                        await result.first().click();
                        assert.notEqual(await select.inputValue(), '');
                        assert.equal(await page.locator('.select2-container--open').count(), 0);
                    }
                    if (name === 'product-default-create' || name === 'product-default-edit') {
                        const result = await page.evaluate(() => {
                            const group = $('#product_group_id');
                            const standard = $('#quality_standard_id');
                            const groups = Object.fromEntries(group.find('option').toArray().filter(o => o.value).map(o => [o.textContent.trim().split(' - ')[0], o.value]));
                            const standards = Object.fromEntries(standard.find('option').toArray().filter(o => o.value).map(o => [o.textContent.trim().split(' - ')[0], o.value]));
                            const initial = standard.val();
                            const values = [];
                            group.val(groups.GROUP).trigger('change');
                            values.push(standard.val());
                            group.val(groups['GROUP-B']).trigger('change');
                            values.push(standard.val());
                            standard.val(standards['STD-C']).trigger('change');
                            group.val(groups.GROUP).trigger('change');
                            values.push(standard.val());
                            standard.val('').trigger('change');
                            group.val(groups['GROUP-B']).trigger('change');
                            values.push(standard.val());
                            return { initial, values, standards, select2: group.hasClass('select2-hidden-accessible') };
                        });
                        assert(result.select2, 'Select2 did not initialize');
                        assert.equal(result.initial, name.endsWith('-edit') ? result.standards['STD-B'] : '');
                        assert.deepEqual(result.values, [
                            name.endsWith('-edit') ? result.standards['STD-B'] : result.standards['STD-A'],
                            result.standards['STD-B'], result.standards['STD-C'], '',
                        ]);
                    }
                    if (await deliveryDate.count() && !name.startsWith('account-email-')) {
                        const original = await deliveryDate.inputValue();
                        const today = await deliveryDate.getAttribute('data-today');
                        const nextDate = days => {
                            const date = new Date(today + 'T12:00:00Z');
                            date.setUTCDate(date.getUTCDate() + days);
                            return date.toISOString().slice(0, 10);
                        };
                        assert.equal(await deliveryDate.getAttribute('max'), null);
                        assert.equal(await page.locator('[name="confirmed_delivery_date"]').count(), 0);
                        const submit = page.locator('#request-submit-button');
                        const commitment = page.locator('#customer_commitment_confirmed');
                        if (!await commitment.isChecked()) await page.locator('label[for="customer_commitment_confirmed"]').click();
                        assert(await commitment.isChecked());
                        await deliveryDate.fill(nextDate(1));
                        assert(await page.locator('#future-delivery-warning').isVisible());
                        assert(await submit.isEnabled());
                        await deliveryDate.fill(nextDate(2));
                        assert(await submit.isEnabled());
                        const saveDraft = page.locator('button[name="request_action"][value="draft"]');
                        if (await saveDraft.count()) assert(await saveDraft.isEnabled());
                        await deliveryDate.fill(today);
                        assert.equal(await page.locator('#future-delivery-warning').isVisible(), false);
                        assert(await submit.isEnabled());
                        await deliveryDate.fill(original);
                    }
                    async function checkBounds() {
                        const bounds = await page.evaluate(() => {
                            const bar = document.querySelector('.workflow-action-bar');
                            const rect = bar?.getBoundingClientRect();
                            const content = document.querySelector('.content-wrapper').getBoundingClientRect();
                            return { width: innerWidth, height: innerHeight, scrollWidth: document.documentElement.scrollWidth,
                                bar: rect ? { left: rect.left, right: rect.right, bottom: rect.bottom, height: rect.height } : null,
                                contentLeft: content.left };
                        });
                        assert(bounds.scrollWidth <= bounds.width + 2, `Horizontal overflow: ${JSON.stringify(bounds)}`);
                        if (bounds.bar) {
                            assert(Math.abs(bounds.bar.bottom - bounds.height) < 2, 'Action bar is not at viewport bottom');
                            assert(Math.abs(bounds.bar.left - Math.max(0, bounds.contentLeft)) < 2, 'Sidebar/action bar alignment');
                            assert(bounds.bar.right <= bounds.width + 2 && bounds.bar.height < bounds.height * 0.55, 'Action bar overflow');
                        }
                    }
                    await checkBounds();
                    await page.screenshot({ path: path.join(output, `${name}-${viewport.width}-top.png`) });
                    if (detail) {
                        const search = page.locator('[data-product-search]');
                        if (await search.count()) {
                            const tableId = await search.getAttribute('data-product-search');
                            const rows = page.locator(`#${tableId} tbody tr[data-product-text]`);
                            const total = await rows.count();
                            await search.fill('__no_matching_product__');
                            assert.equal(await rows.evaluateAll(items => items.filter(item => !item.hidden).length), 0);
                            assert(await page.getByText('Không tìm thấy sản phẩm phù hợp.', { exact: true }).isVisible());
                            if (total > 0) {
                                const firstCode = (await rows.first().getAttribute('data-product-text')).trim().split(/\s+/)[0];
                                await search.fill(firstCode);
                                assert(await rows.evaluateAll(items => items.filter(item => !item.hidden).length) > 0);
                            }
                            await search.fill('');
                            assert.equal(await rows.evaluateAll(items => items.filter(item => !item.hidden).length), total);
                        }
                        if (viewport.width > 1000) {
                            await page.locator('[data-widget="pushmenu"]').first().click();
                            await page.waitForTimeout(400);
                            await checkBounds();
                        }
                        const secondary = page.locator('.workflow-secondary-actions > summary');
                        if (await secondary.count()) {
                            await secondary.click();
                            await page.waitForTimeout(100);
                            await checkBounds();
                            await secondary.click();
                        }
                        await page.evaluate(() => {
                            document.querySelectorAll('.workflow-detail-table').forEach(table => { table.scrollTop = table.scrollHeight; });
                            scrollTo(0, document.body.scrollHeight);
                        });
                        await checkBounds();
                        await page.screenshot({ path: path.join(output, `${name}-${viewport.width}-bottom.png`) });
                        const modalButton = bar.locator('[data-toggle="modal"]:visible:not(:disabled)').first();
                        if (await modalButton.count()) {
                            await modalButton.click();
                            const modal = page.locator('.modal.show');
                            await modal.waitFor({ state: 'visible' });
                            await page.waitForTimeout(350);
                            const modalBounds = await modal.locator('.modal-dialog').boundingBox();
                            assert(modalBounds.y >= 0 && modalBounds.x >= 0 && modalBounds.x + modalBounds.width <= viewport.width + 2, 'Modal is clipped');
                            assert(await modal.evaluate(element => Number(getComputedStyle(element).zIndex)) > 1030);
                            await page.screenshot({ path: path.join(output, `${name}-${viewport.width}-modal.png`) });
                            await modal.locator('[data-dismiss="modal"]').first().click();
                            await modal.waitFor({ state: 'hidden' });
                            assert.equal(await page.locator('.cncl-loading').count(), 0, 'Cancel left loading active');
                        }
                        const confirmFormButton = bar.locator('form[onsubmit*="confirm"] button[type="submit"]').first();
                        if (await confirmFormButton.count() && await confirmFormButton.isVisible()) {
                            let dialogs = 0;
                            page.once('dialog', dialog => { dialogs++; return dialog.dismiss(); });
                            await confirmFormButton.click();
                            assert.equal(dialogs, 1, 'Confirmation dialog did not open');
                            assert.equal(await page.locator('.cncl-loading').count(), 0, 'Cancel confirmation left loading active');
                        }
                    }
                    if (!detail) {
                        const confirmButton = page.locator('form[onsubmit*="confirm"] button').first();
                        if (await confirmButton.count() && await confirmButton.isVisible()) {
                            let dialogs = 0;
                            page.once('dialog', dialog => { dialogs++; return dialog.dismiss(); });
                            await confirmButton.click();
                            assert.equal(dialogs, 1, 'List confirmation dialog did not open');
                            assert.equal(await page.locator('.cncl-loading').count(), 0);
                        }
                    }
                    assert.deepEqual(writes, [], 'Browser attempted to submit data');
                    assert.deepEqual(errors, [], 'Browser JavaScript errors');
                    results.push({ name, viewport: viewport.width, passed: true });
                    console.log(`PASS ${name} ${viewport.width}`);
                } catch (error) {
                    results.push({ name, viewport: viewport.width, passed: false, error: error.message });
                    await page.screenshot({ path: path.join(output, `${name}-${viewport.width}-failure.png`) });
                    console.log(`FAIL ${name} ${viewport.width}: ${error.message}`);
                } finally {
                    await page.close();
                }
            }
        }
    } finally {
        await browser.close();
    }
    fs.writeFileSync(path.join(snapshots, 'browser-results.json'), JSON.stringify(results, null, 2));
    console.log(`Screenshots: ${output}`);
    if (results.some(result => !result.passed)) process.exitCode = 1;
})().catch(error => { console.error(error); process.exitCode = 1; });
