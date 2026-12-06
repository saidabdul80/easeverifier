import { compileScript, parse } from '@vue/compiler-sfc';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import ts from 'typescript';
import { createRenderer, nextTick } from 'vue';

const { descriptor } = parse(
    readFileSync(
        new URL(
            '../../resources/js/pages/Admin/Customers/Index.vue',
            import.meta.url,
        ),
        'utf8',
    ),
);
const compiled = compileScript(descriptor, { id: 'customer-search-test' });
const { outputText } = ts.transpileModule(compiled.content, {
    compilerOptions: {
        target: ts.ScriptTarget.ES2022,
        module: ts.ModuleKind.ESNext,
    },
});
const inertiaStub = `data:text/javascript;base64,${Buffer.from(
    `
    export const Head = {};
    export const router = { get(...args) { globalThis.customerSearchTestRouter(...args); } };
    export const useForm = (fields) => fields;
`,
).toString('base64')}`;
const source = outputText
    .replace(/from ['"]vue['"]/g, `from "${import.meta.resolve('vue')}"`)
    .replace(/from ['"]@inertiajs\/vue3['"]/g, `from "${inertiaStub}"`)
    .replace(
        /import AdminLayout from ['"]@\/layouts\/AdminLayout.vue['"];?/,
        'const AdminLayout = {};',
    );
const { default: Customers } = await import(
    `data:text/javascript;base64,${Buffer.from(source).toString('base64')}`
);

function mount(context) {
    context.mock.timers.enable({ apis: ['setTimeout'] });
    const calls = [];
    globalThis.customerSearchTestRouter = (url, data, options) => {
        const call = { url, data, options, cancelled: false };
        calls.push(call);
        options.onCancelToken({
            cancel() {
                call.cancelled = true;
                options.onFinish();
            },
        });
    };
    const renderer = createRenderer({
        createComment: () => ({}),
        createText: () => ({}),
        createElement: () => ({}),
        insert() {},
        remove() {},
        patchProp() {},
        setText() {},
        setElementText() {},
        parentNode: () => null,
        nextSibling: () => null,
    });
    Customers.render = () => null;
    const app = renderer.createApp(Customers, {
        user: { name: 'Admin', email: 'admin@example.test' },
        customers: { current_page: 3, last_page: 4 },
        filters: { search: '', status: 'active' },
    });
    const instance = app.mount({});
    context.after(() => {
        app.unmount();
        delete globalThis.customerSearchTestRouter;
    });

    return { app, state: instance.$.setupState, calls };
}

test('typing quickly sends one partial request for the final search term', async (context) => {
    const { state, calls } = mount(context);
    state.search = 'g';
    await nextTick();
    context.mock.timers.tick(100);
    state.search = 'go';
    await nextTick();
    context.mock.timers.tick(249);
    assert.equal(calls.length, 0);
    assert.equal(state.isSearching, true);
    context.mock.timers.tick(1);
    assert.equal(calls.length, 1);
    assert.deepEqual(calls[0].data, {
        search: 'go',
        status: 'active',
        page: 1,
    });
    assert.deepEqual(calls[0].options.only, ['customers', 'filters']);
    calls[0].options.onSuccess({ props: { customers: { current_page: 1 } } });
    calls[0].options.onFinish();
    assert.equal(state.currentPage, 1);
    assert.equal(state.isSearching, false);
});

test('a newer search cancels the previous request without clearing the loading state', async (context) => {
    const { state, calls } = mount(context);
    state.search = 'g';
    await nextTick();
    context.mock.timers.tick(250);
    state.search = 'go';
    await nextTick();
    assert.equal(calls[0].cancelled, true);
    assert.equal(state.isSearching, true);
    context.mock.timers.tick(250);
    calls[0].options.onFinish();
    assert.equal(state.isSearching, true);
    assert.equal(calls.length, 2);
    calls[1].options.onFinish();
    assert.equal(state.isSearching, false);
});

test('clearing search restores the list and pagination retains the search and status', async (context) => {
    const { state, calls } = mount(context);
    state.search = '  go  ';
    await nextTick();
    state.goToPage(2);
    assert.deepEqual(calls[0].data, {
        search: 'go',
        status: 'active',
        page: 2,
    });
    context.mock.timers.tick(250);
    assert.equal(calls.length, 1);
    state.search = null;
    await nextTick();
    context.mock.timers.tick(250);
    assert.deepEqual(calls[1].data, {
        search: undefined,
        status: 'active',
        page: 1,
    });
});

test('leaving the page clears pending searches and cancels active requests', async (context) => {
    const { app, state, calls } = mount(context);
    state.search = 'go';
    await nextTick();
    context.mock.timers.tick(250);
    state.search = 'gold';
    await nextTick();
    app.unmount();
    context.mock.timers.tick(250);
    assert.equal(calls.length, 1);
    assert.equal(calls[0].cancelled, true);
});
