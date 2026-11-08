import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import test from 'node:test';

const source = await readFile(new URL('../../assets/controllers/post_editor_controller.js', import.meta.url), 'utf8');

async function createFixture() {
    const moduleSource = source.replace("import { Controller } from '@hotwired/stimulus';", 'class Controller {}');
    const { default: PostEditorController } = await import(`data:text/javascript;base64,${Buffer.from(moduleSource).toString('base64')}#${Math.random()}`);
    const document = new EventTarget();
    const scripts = [];
    document.createElement = () => ({ remove() {} });
    document.head = { appendChild: (script) => scripts.push(script) };
    globalThis.document = document;
    globalThis.window = { location: { origin: 'http://localhost' } };

    const form = new EventTarget();
    const textarea = {
        value: '',
        closest: () => form,
        hasAttribute: () => true,
    };
    const closeButton = new EventTarget();
    const cancelButton = new EventTarget();
    const modal = { classList: { add() {} } };
    const elements = {
        'textarea.editor-tinymce': textarea,
        '#gallery-modal': modal,
        '#close-gallery-btn': closeButton,
        '#cancel-gallery-btn': cancelButton,
    };
    const controller = new PostEditorController();
    controller.element = { querySelector: (selector) => elements[selector] };
    return { controller, document, scripts, textarea, form };
}

test('initializes, saves and removes the editor across Turbo navigation', async () => {
    const { controller, document, scripts, textarea, form } = await createFixture();
    let saves = 0;
    let removals = 0;
    let settings;
    const editor = {
        save() { saves++; textarea.value = 'Saved content'; },
        remove() { removals++; },
    };
    controller.connect();
    assert.equal(scripts.length, 1);
    window.tinymce = {
        init(options) {
            settings = options;
            options.setup(editor);
            return Promise.resolve([editor]);
        },
    };
    scripts[0].onload();
    await new Promise(setImmediate);
    assert.equal(settings.target, textarea);
    assert.equal(settings.images_upload_url, '/api/gallery/image/upload');
    form.dispatchEvent(new Event('submit', { cancelable: true }));
    assert.equal(textarea.value, 'Saved content');
    assert.equal(saves, 1);
    document.dispatchEvent(new Event('turbo:before-cache'));
    assert.equal(removals, 1);
    assert.equal(saves, 2);
    controller.disconnect();

    controller.connect();
    await new Promise(setImmediate);
    assert.equal(scripts.length, 1);
    controller.disconnect();
    assert.equal(removals, 2);
});

test('does not initialize after navigating away while the script loads', async () => {
    const { controller, scripts } = await createFixture();
    let calls = 0;
    controller.connect();
    controller.disconnect();
    window.tinymce = { init() { calls++; } };
    scripts[0].onload();
    await new Promise(setImmediate);
    assert.equal(calls, 0);
});

test('reports loading errors and retries on a later visit', async () => {
    const { controller, scripts } = await createFixture();
    const messages = [];
    const originalError = console.error;
    console.error = (...args) => messages.push(args);
    try {
        controller.connect();
        scripts[0].onerror();
        await new Promise(setImmediate);
        assert.match(messages[0][1].message, /Failed to load TinyMCE/);
        controller.disconnect();
        controller.connect();
        assert.equal(scripts.length, 2);
        controller.disconnect();
    } finally {
        console.error = originalError;
    }
});
