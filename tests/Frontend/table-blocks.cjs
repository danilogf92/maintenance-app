const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const source = fs.readFileSync(path.join(__dirname, '../../resources/views/components/record-editor/load-table-block.blade.php'), 'utf8');
const expression = source.match(/x-data="([\s\S]*?)">/)[1]
    .replace('@js($blockKey)', "'block'")
    .replace('{{ $shown }}', '40');
const requests = [];
const root = {};
let callback;
let released;
let disconnected = false;
class IntersectionObserver {
    constructor(onIntersection, options) {
        callback = onIntersection;
        assert.equal(options.root, root);
    }
    observe() {}
    disconnect() { disconnected = true; }
}
const block = vm.runInNewContext('(' + expression + ')', {IntersectionObserver, window: {IntersectionObserver}});
block.$el = {closest: () => root};
block.$wire = {loadTableBlock(key, count) {
    requests.push([key, count]);
    return new Promise(resolve => { released = resolve; });
}};

(async () => {
    block.init();
    callback([{isIntersecting: false}]);
    assert.deepEqual(requests, []);
    callback([{isIntersecting: true}]);
    await block.load();
    assert.deepEqual(requests, [['block', 40]], 'Automatic and manual triggers share the pending request');
    released();
    await new Promise(resolve => setImmediate(resolve));
    assert.equal(block.busy, false);
    block.destroy();
    assert.equal(disconnected, true);
    console.log('PASS: proximity, serialized block requests and observer cleanup.');
})().catch(error => { console.error(error); process.exitCode = 1; });
