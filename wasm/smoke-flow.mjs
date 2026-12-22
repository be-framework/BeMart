import { writeFileSync } from 'node:fs';

export async function run({ request, post, expect, hidden, step, results }) {
    const formOf = (html, marker) => { const i = html.indexOf(marker); expect(i >= 0, 'no form ' + marker); return html.slice(html.lastIndexOf('<form', i), html.indexOf('</form>', i)); };
    const follow = async (r) => { while (r.status === 303 || r.status === 302) r = await request('GET', r.location); return r; };

    // Collects what a browser would submit for the form containing `marker`.
    const formFields = (html, marker, overrides = {}) => {
        const i = html.indexOf(marker); expect(i >= 0, 'no form ' + marker);
        const f = html.slice(html.lastIndexOf('<form', i), html.indexOf('</form>', i));
        const out = {};
        const dec = v => v.replaceAll('&amp;', '&').replaceAll('&quot;', '"').replaceAll('&#039;', "'").replaceAll('&lt;', '<').replaceAll('&gt;', '>');
        for (const m of f.matchAll(/<input[^>]*>/g)) {
            const t = m[0], n = t.match(/name="([^"]+)"/); if (!n) continue;
            const type = (t.match(/type="(\w+)"/) || [, 'text'])[1];
            const v = t.match(/value="([^"]*)"/);
            if ((type === 'checkbox' || type === 'radio') && !/\schecked/.test(t)) continue;
            if (type === 'submit' || type === 'button' || type === 'file') continue;
            out[n[1]] = v ? dec(v[1]) : '';
        }
        for (const m of f.matchAll(/<select[^>]*name="([^"]+)"[^>]*>([\s\S]*?)<\/select>/g)) {
            const opts = [...m[2].matchAll(/<option[^>]*value="([^"]*)"[^>]*>/g)];
            const sel = opts.find(o => /\sselected/.test(o[0])) ?? opts[0];
            if (sel) out[m[1]] = dec(sel[1]);
        }
        for (const m of f.matchAll(/<textarea[^>]*name="([^"]+)"[^>]*>([\s\S]*?)<\/textarea>/g)) out[m[1]] = dec(m[2]);
        const action = f.match(/<form[^>]*action="([^"]*)"/)[1];
        return { action, fields: { ...out, ...overrides } };
    };
    const submit = async (html, marker, overrides = {}, action) => { const f = formFields(html, marker, overrides); return post(action ?? f.action, f.fields); };
    const codeOf = 'IDEA000001';
    let r;
    await step('top', async () => { r = await request('GET', '/'); expect(r.status === 200 && r.html.includes('IDEA STORE'), `top ${r.status}`); });
    await step('products', async () => { r = await request('GET', '/products'); expect(r.status === 200 && r.html.includes('idea-'), `products ${r.status}`); });
    await step('products search', async () => { r = await request('GET', '/products?name=' + encodeURIComponent('収納')); expect(r.status === 200, `search ${r.status}`); });
    await step('product detail', async () => { r = await request('GET', `/product?productCode=${codeOf}`); expect(r.status === 200 && r.html.includes('カートに入れる'), `detail ${r.status}`); });
    await step('login (wrong password)', async () => {
        r = await request('GET', '/login');
        r = await post('/login', { ...hidden(r.html), email: 'login-test@example.com', password: 'wrong' });
        expect(r.status < 500 && r.status !== 303, `bad login ${r.status}`);
    });
    await step('login (customer)', async () => {
        r = await request('GET', '/login');
        r = await post('/login', { ...hidden(r.html), email: 'login-test@example.com', password: 'local-dev-member-password' });
        expect(r.status === 303 && r.location === '/mypage', `login ${r.status} ${r.location}`);
        r = await follow(r);
        expect(r.status === 200, `mypage ${r.status}`);
    });
    await step('cart add', async () => {
        r = await request('GET', `/product?productCode=${codeOf}`);
        const f = formOf(r.html, 'doAddCartItem');
        r = await post('/cart/item', { ...hidden(f), quantity: '2' });
        expect(r.status === 303, `add ${r.status}`);
        r = await follow(r);
        expect(r.status === 200 && (r.html.includes(codeOf) || r.html.includes('doRemoveCartItem')), 'cart does not list the item');
    });
    await step('cart update quantity', async () => {
        const f = formOf(r.html, 'doUpdateCartItemQuantity');
        r = await post('/cart/item-update', { ...hidden(f), quantity: '3' });
        expect(r.status === 303, `update ${r.status}`);
        r = await follow(r);
        expect(r.status === 200, 'cart after update');
    });
    await step('cart add 2nd product + remove', async () => {
        r = await request('GET', '/product?productCode=IDEA000002');
        const f = formOf(r.html, 'doAddCartItem');
        r = await post('/cart/item', { ...hidden(f), quantity: '1' });
        r = await follow(r);
        const rm = formOf(r.html.slice(r.html.indexOf('IDEA000002') - 800), 'doRemoveCartItem');
        r = await post('/cart/item-remove', { ...hidden(rm), productCode: 'IDEA000002' });
        expect(r.status === 303, `remove ${r.status}`);
        r = await follow(r);
        expect(r.status === 200, 'cart after remove');
    });
    await step('favorite add', async () => {
        r = await request('GET', `/product?productCode=${codeOf}`);
        const f = formOf(r.html, 'doAddFavorite');
        r = await post('/mypage/favorite', hidden(f));
        expect(r.status < 400, `favorite ${r.status}`);
    });
    await step('mypage/favorite page', async () => { r = await request('GET', '/mypage/favorite-list'); console.log('FAVBODY', r.status, r.html.replace(/<[^>]+>/g,' ').replace(/\s+/g,' ').slice(0,260)); expect(r.status === 200 && r.html.includes(codeOf), `fav page ${r.status}`); });
    let order;
    await step('shopping (checkout form)', async () => { r = await request('GET', '/shopping'); expect(r.status === 200 && r.html.includes('doConfirmOrder'), `shopping ${r.status}`); });
    await step('shopping confirm', async () => {
        r = await post('/shopping/confirm', { ...hidden(formOf(r.html, 'doConfirmOrder')), payment: '2' });
        console.log('confirm ->', r.status, r.location);
        r = await follow(r);
        expect(r.status === 200 && r.html.includes('doCheckout'), `confirm page ${r.status}`);
    });
    await step('checkout (order write)', async () => {
        r = await post('/shopping/checkout?mode=form', hidden(formOf(r.html, 'doCheckout')));
        console.log('checkout ->', r.status, r.location);
        expect(r.status === 303 && /orderNo=/.test(r.location), `checkout ${r.status}`);
        order = r.location;
        r = await follow(r);
        expect(r.status === 200, `complete ${r.status}`);
    });
    await step('order history list + detail', async () => {
        r = await request('GET', '/mypage/order-history');
        expect(r.status === 200, `order-history ${r.status}`);
        const no = new URL(order, 'http://x').searchParams.get('orderNo');
        expect(r.html.includes(no), 'new order not listed');
        r = await request('GET', '/mypage/history?orderNo=' + no);
        expect(r.status === 200, `order detail ${r.status}`);
    });
    await step('mypage change / address list', async () => {
        r = await request('GET', '/mypage/change'); expect(r.status === 200, `change ${r.status}`);
        r = await request('GET', '/mypage/address-list'); expect(r.status === 200, `address-list ${r.status}`);
    });
    await step('logout', async () => {
        r = await request('GET', `/product?productCode=${codeOf}`);
        r = await post('/logout', { csrfToken: hidden(r.html).csrfToken });
        expect(r.status === 303, `logout ${r.status}`);
    });

    // ---- admin ----
    const { totp } = await import('./totp.mjs');
    const signInAdmin = async () => {
        r = await request('GET', '/admin/login');
        r = await post('/admin/login', { ...hidden(r.html), loginId: 'test-admin', password: 'wasm-demo-admin-password' });
        expect(r.status === 303 && r.location === '/admin/two-factor-auth-set', `admin login ${r.status} ${r.location}`);
        r = await request('GET', r.location);
        const key = r.html.match(/name="authKey" value="([^"]+)"/)[1];
        const f = r.html.slice(r.html.indexOf('<form method="post" action="/admin/two-factor-auth-set"'));
        r = await post('/admin/two-factor-auth-set', { ...hidden(f.slice(0, f.indexOf('</form>'))), deviceToken: totp(key) });
        expect(r.status === 303 && r.location === '/admin/index', `2fa set ${r.status} ${r.location}`);
        r = await request('GET', '/admin/index');
        expect(r.status === 200 && r.html.includes('ダッシュボード'), `dashboard ${r.status}`);
    };
    await step('admin login -> 2FA setup -> dashboard', signInAdmin);
    const pages = (process.env.ADMIN_PAGES ?? '').split(' ').filter(Boolean);
    for (const p of pages) {
        await step('admin GET ' + p, async () => { r = await request('GET', p); expect(r.status < 500 && r.status !== 403, `${p} ${r.status}`); });
    }

    const code = 'IDEA' + Date.now().toString().slice(-8);
    await step('admin order: tracking number + status', async () => {
        const no = new URL(order, 'http://x').searchParams.get('orderNo');
        r = await request('GET', '/admin/order?orderNo=' + no);
        expect(r.status === 200, `admin order ${r.status}`);
        r = await submit(r.html, 'order_tracking_number_form', { trackingNumber: 'WASM-123' });
        expect(r.status < 400, `tracking ${r.status}`);
        r = await request('GET', '/admin/order?orderNo=' + no);
        r = await submit(r.html, 'order_edit_form', { orderStatus: '4' });
        expect(r.status < 400, `order update ${r.status}`);
        r = await request('GET', '/admin/order-list');
        expect(r.status === 200 && r.html.includes(no), 'order not in admin list');
    });
    await step('admin product create', async () => {
        r = await request('GET', '/admin/product-new');
        r = await submit(r.html, 'idea-product-form', { productName: 'Wasm smoke 商品', productCode: code, price02: '1234', stock: '5', productStatus: '1' });
        expect(r.status < 400, `product create ${r.status} ${r.html.replace(/<[^>]+>/g,' ').replace(/\s+/g,' ').slice(200,500)}`);
        r = await request('GET', '/admin/product/edit?productCode=' + code);
        expect(r.status === 200 && r.html.includes('Wasm smoke'), `edit ${r.status}`);
    });
    await step('admin product update', async () => {
        r = await submit(r.html, 'idea-product-form', { productName: 'Wasm smoke 更新', price02: '2345', stock: '9' });
        expect(r.status < 400, `product update ${r.status}`);
        r = await request('GET', '/admin/product/edit?productCode=' + code);
        expect(r.html.includes('Wasm smoke 更新') && r.html.includes('2345'), 'update not persisted');
    });
    await step('admin product copy + delete', async () => {
        r = await submit(r.html, 'product-copy-form');
        expect(r.status < 400, `copy ${r.status}`);
        r = await request('GET', '/admin/product-list?name=' + encodeURIComponent('Wasm smoke'));
        const codes = [...r.html.matchAll(/productCode=([A-Za-z0-9_-]+)/g)].map(m => m[1]).filter(c => c !== code);
        expect(codes.length > 0, 'copied product not listed');
        const copy = [...new Set(codes)].find(c => c.startsWith('IDEA') || c !== code);
        r = await request('GET', '/admin/product/edit?productCode=' + copy);
        r = await submit(r.html, 'product-delete-form');
        expect(r.status < 400, `delete ${r.status}`);
    });
    await step('admin news create', async () => {
        r = await request('GET', '/admin/news/news');
        r = await submit(r.html, 'news_form', { publishDate: '2026-12-16', newsTitle: 'Wasm news', newsDescription: 'from smoke', newsUrl: 'https://example.com/wasm' });
        expect(r.status < 400, `news ${r.status} ${r.html.replace(/<[^>]+>/g,' ').replace(/\s+/g,' ').slice(200,500)}`);
        r = await request('GET', '/admin/news/news-list');
        expect(r.html.includes('Wasm news'), 'news not listed');
    });
    await step('admin base-info update', async () => {
        r = await request('GET', '/admin/base-info');
        r = await submit(r.html, 'base_info_form', { shop_name: 'IDEA STORE wasm' });
        expect(r.status < 400, `base-info ${r.status}`);
        r = await request('GET', '/admin/base-info');
        expect(r.html.includes('IDEA STORE wasm'), 'base info not persisted');
    });
    await step('admin logout', async () => {
        r = await request('GET', '/admin/index');
        const f = r.html.indexOf('/admin/logout');
        expect(f > 0, 'no logout form');
        r = await submit(r.html, '/admin/logout');
        expect(r.status === 303, `admin logout ${r.status}`);
    });
    await step('reset', async () => {
        r = await request('GET', '/login');
        r = await post('/login', { ...hidden(r.html), email: 'login-test@example.com', password: 'local-dev-member-password' });
        expect(r.status === 303, `login ${r.status}`);
        r = await request('GET', '/product?productCode=' + code);
        expect(r.status === 200 && r.html.includes('Wasm smoke'), `created product ${r.status}`);
        r = await request('GET', '/?reset');
        expect(r.status === 200 && r.html.includes('リセットされました'), `reset ${r.status}`);
        r = await request('GET', '/product?productCode=' + code);
        expect(r.status === 404, `the deleted product page after a reset ${r.status}`);
        r = await request('GET', '/mypage');
        expect(r.status !== 200, 'a reset does not sign the customer out');
        await signInAdmin();
        r = await request('GET', '/admin/news/news-list');
        expect(r.status === 200 && !r.html.includes('Wasm news'), 'the news is still there after a reset');
    });
    await step('reset a broken database', async () => {
        writeFileSync('persist/bemart.sqlite3', '');
        r = await request('GET', '/products');
        expect(r.status >= 500, `an empty database does not fail ${r.status}`);
        await request('GET', '/?reset');
        r = await request('GET', '/products');
        expect(r.status === 200, `products after a reset ${r.status}`);
    });
    console.log(JSON.stringify(results, null, 1));
    if (results.some(x => x[1] !== 'OK')) process.exitCode = 1;
}
