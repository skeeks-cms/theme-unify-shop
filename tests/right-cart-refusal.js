// node tests/right-cart-refusal.js [src/assets/src/js/classes/Shop.js]
// Выезжающая корзина: при удаче открывается сразу, как раньше; при отказе сервера закрывается, если её открыло это же нажатие.
const fs = require('fs'), path = require('path');
const source = fs.readFileSync(process.argv[2] || path.join(__dirname, '../src/assets/src/js/classes/Shop.js'), 'utf8');
const from = source.indexOf('var isOpenedByAdd'), to = source.indexOf('sx.Shop.on("change", updateRightCart);');
const check = (ok, message) => { if (!ok) { console.error('FAIL: ' + message); process.exit(1); } };
check(from > 0 && to > from, 'не найдены обработчики панели');

function page() {
    const classes = {}, handlers = {}, frames = [];
    const $ = (selector) => {
        const own = classes[selector] = classes[selector] || new Set();
        const node = { addClass: (c) => (own.add(c), node), removeClass: (c) => (own.delete(c), node), hasClass: (c) => own.has(c) };
        return node;
    };
    const sx = { Shop: { on: (name, call) => { (handlers[name] = handlers[name] || []).push(call); } } };
    const window = { requestAnimationFrame: (call) => frames.push(call) };
    new Function('$', 'sx', 'window', 'ensureRightCart', 'updateRightCart', source.slice(from, to))($, sx, window, () => $('#sx-cart-right'), () => {});
    return {
        fire: (name) => (handlers[name] || []).forEach((call) => call()),
        draw: () => { while (frames.length) { frames.shift()(); } },
        isOpen: () => $('body').hasClass('sx-right-cart-opened') && $('#sx-cart-right').hasClass('sx-open'),
        isClosed: () => !$('body').hasClass('sx-right-cart-opened') && !$('#sx-cart-right').hasClass('sx-open'),
    };
}
for (const event of ['beforeAddProduct', 'beforeAddProducts']) {
    let p = page();
    p.fire(event); p.draw(); check(p.isOpen(), event + ': панель открывается до ответа');
    p.fire('addRefused'); check(p.isClosed(), event + ': при отказе закрывается');
    p.fire(event); p.draw(); check(p.isOpen(), event + ': следующее нажатие снова открывает');
    p = page();
    p.fire(event); p.fire('addRefused'); p.draw(); check(p.isClosed(), event + ': отказ раньше показа — не открывается');
    p = page();
    p.fire(event); p.draw(); p.fire(event); p.draw(); p.fire('addRefused'); check(p.isOpen(), event + ': открытая до нажатия остаётся');
}
console.log('OK: при отказе панель корзины закрывается, при удаче открыта, как прежде.');
