// ADD to assets/js/main.js ONLY if your existing code does not already handle data-confirm on buttons
document.addEventListener('click', function (ev) {
    var el = ev.target.closest('[data-confirm]');
    if (el && !window.confirm(el.getAttribute('data-confirm'))) ev.preventDefault();
});

var themeToggle = document.getElementById('theme-toggle');
function syncThemeToggle() {
    if (!themeToggle) return;
    themeToggle.textContent = document.documentElement.dataset.theme === 'dark' ? 'Use light theme' : 'Use dark theme';
}
if (themeToggle) {
    syncThemeToggle();
    themeToggle.addEventListener('click', function () {
        var theme = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
        document.documentElement.dataset.theme = theme;
        try {
            localStorage.setItem('lostfound-theme', theme);
        } catch (error) {}
        syncThemeToggle();
    });
}

document.querySelectorAll('select[data-searchable]').forEach(function (select, index) {
    var originalId = select.id || 'searchable-select-' + index;
    var datalist = document.createElement('datalist');
    datalist.id = originalId + '-options';
    Array.prototype.forEach.call(select.options, function (option) {
        var choice = document.createElement('option');
        choice.value = option.textContent.trim();
        datalist.appendChild(choice);
    });

    var input = document.createElement('input');
    input.type = 'search';
    input.id = originalId;
    input.setAttribute('list', datalist.id);
    var linkedLabel = select.labels && select.labels[0] ? select.labels[0].textContent : '';
    input.setAttribute('aria-label', select.getAttribute('aria-label') || linkedLabel || 'Search options');
    input.placeholder = 'Type to search';
    input.className = 'searchable-select-input';
    input.required = select.required;
    input.value = select.value && select.options[select.selectedIndex] ? select.options[select.selectedIndex].textContent.trim() : '';

    select.id = originalId + '-select';
    select.required = false;
    select.hidden = true;
    select.parentNode.insertBefore(input, select);
    select.parentNode.insertBefore(datalist, select);

    function syncSelection() {
        var value = '';
        var matched = false;
        Array.prototype.some.call(select.options, function (option) {
            if (option.textContent.trim().toLowerCase() === input.value.trim().toLowerCase()) {
                value = option.value;
                matched = true;
                return true;
            }
            return false;
        });
        select.value = value;
        var valid = input.required ? value !== '' : (input.value.trim() === '' || matched);
        input.setCustomValidity(valid ? '' : 'Choose an available option from the list.');
        var targetId = select.getAttribute('data-other-target');
        if (targetId) {
            var otherField = document.getElementById(targetId);
            if (otherField) {
                otherField.hidden = value !== 'other';
                var otherInput = otherField.querySelector('input');
                if (otherInput) otherInput.required = value === 'other';
            }
        }
    }

    input.addEventListener('input', syncSelection);
    input.addEventListener('change', syncSelection);
    select.addEventListener('change', function () {
        var selected = select.options[select.selectedIndex];
        input.value = selected && selected.value ? selected.textContent.trim() : '';
        syncSelection();
    });
    if (select.form) {
        select.form.addEventListener('reset', function () {
            window.setTimeout(function () {
                var selected = select.options[select.selectedIndex];
                input.value = selected ? selected.textContent.trim() : '';
                syncSelection();
            }, 0);
        });
    }
    syncSelection();
});

document.querySelectorAll('select[data-other-target]').forEach(function (select) {
    var otherField = document.getElementById(select.getAttribute('data-other-target'));
    if (!otherField) return;
    function updateOtherField() {
        otherField.hidden = select.value !== 'other';
        var input = otherField.querySelector('input');
        if (input) input.required = select.value === 'other';
    }
    select.addEventListener('change', updateOtherField);
    updateOtherField();
});
