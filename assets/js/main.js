// ADD to assets/js/main.js ONLY if your existing code does not already handle data-confirm on buttons
document.addEventListener('click', function (ev) {
    var el = ev.target.closest('[data-confirm]');
    if (el && !window.confirm(el.getAttribute('data-confirm'))) ev.preventDefault();
});
