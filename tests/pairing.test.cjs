const assert = require('node:assert/strict');
const { readFileSync } = require('node:fs');
const path = require('node:path');
const { test } = require('node:test');
const { runInContext, createContext } = require('node:vm');

const assets = path.join(__dirname, '..', 'assets');
const qrSource = readFileSync(path.join(assets, 'vendor/qrcode.js'), 'utf8');
const pairingSource = readFileSync(path.join(assets, 'pairing.js'), 'utf8');
const example = '{"url":"https://shop.example.test","ck":"ck_fixture","cs":"cs_fixture","name":"Duka \\u00d6l\\u00e7\\u00fc"}';

function pairingPage(clipboard, withEncoder = true) {
    const operations = [];
    const painter = {
        fillRect(...args) { operations.push(['fill', this.fillStyle, ...args]); },
        translate(...args) { operations.push(['translate', ...args]); },
    };
    const payload = {
        value: example,
        focus() { this.focused = true; },
        select() { this.selected = true; },
    };
    const canvas = { hidden: true, getContext: () => painter };
    const fallback = { open: false };
    const copy = {
        hidden: true,
        addEventListener(event, handler) { this[event] = handler; },
    };
    const copied = { hidden: true };
    const elements = {
        'openwoo-pairing-json': payload,
        'openwoo-pairing-qr': canvas,
        'openwoo-pairing-fallback': fallback,
        'openwoo-copy-pairing': copy,
        'openwoo-copy-status': copied,
    };
    const context = createContext({
        document: { getElementById: id => elements[id] },
        navigator: { clipboard },
    });
    context.window = context;
    if (withEncoder) runInContext(qrSource, context);
    runInContext(pairingSource, context);
    return { operations, payload, canvas, fallback, copy, copied };
}

test('renders the QR locally with a four-module quiet zone', () => {
    const page = pairingPage();
    assert.equal(page.canvas.hidden, false);
    assert.equal(page.fallback.open, false);
    const { width, height } = page.canvas;
    assert.ok(width > 40);
    assert.equal(width, height);
    assert.deepEqual(page.operations[0], ['fill', '#fff', 0, 0, width, height]);
    assert.deepEqual(page.operations[1], ['translate', 20, 20]);
    assert.deepEqual(page.operations[2], ['fill', 'black', 0, 0, 5, 5]);
    assert.equal(page.operations.length - 2, ((width - 40) / 5) ** 2);
});

test('copies the original JSON and announces success', async () => {
    let clipboard;
    const page = pairingPage({ writeText: async value => { clipboard = value; } });
    await page.copy.click();
    assert.equal(clipboard, example);
    assert.equal(page.copied.hidden, false);
});

test('offers manual copying if the encoder or clipboard is unavailable', async () => {
    const page = pairingPage(undefined, false);
    assert.equal(page.canvas.hidden, true);
    assert.equal(page.fallback.open, true);
    await page.copy.click();
    assert.equal(page.payload.focused, true);
    assert.equal(page.payload.selected, true);
    assert.equal(page.copied.hidden, true);
});
