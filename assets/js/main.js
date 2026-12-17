// ADD to assets/js/main.js ONLY if your existing code does not already handle data-confirm on buttons
document.addEventListener('click', function (ev) {
    var el = ev.target.closest('[data-confirm]');
    if (el && !window.confirm(el.getAttribute('data-confirm'))) ev.preventDefault();
});

var themeToggle = document.getElementById('theme-toggle');
function syncThemeToggle() {
    if (!themeToggle) return;
    var isDark = document.documentElement.dataset.theme === 'dark';
    var label = themeToggle.querySelector('span');
    var icon = themeToggle.querySelector('img');
    if (label) label.textContent = isDark ? 'Light theme' : 'Dark theme';
    if (icon) icon.src = icon.src.replace(/(?:dark|light)ThemeIcon\.png(?:\?.*)?$/i, isDark ? 'lightThemeIcon.png' : 'darkThemeIcon.png');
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

var imageViewer = document.createElement('dialog');
imageViewer.className = 'image-viewer';
imageViewer.setAttribute('aria-label', 'Image viewer');
var viewerImage = document.createElement('img');
var viewerControls = document.createElement('div');
viewerControls.className = 'image-viewer-controls';
var zoomOutButton = document.createElement('button');
zoomOutButton.type = 'button';
zoomOutButton.textContent = '−';
zoomOutButton.setAttribute('aria-label', 'Zoom out');
var zoomInButton = document.createElement('button');
zoomInButton.type = 'button';
zoomInButton.textContent = '+';
zoomInButton.setAttribute('aria-label', 'Zoom in');
var closeViewerButton = document.createElement('button');
closeViewerButton.type = 'button';
closeViewerButton.textContent = 'Close';
viewerControls.append(zoomOutButton, zoomInButton, closeViewerButton);
imageViewer.append(viewerImage, viewerControls);
document.body.appendChild(imageViewer);

var imageZoom = 1;
// Reuse one dialog and keep zoom changes within a usable range.
function updateImageZoom() {
    viewerImage.style.transform = 'scale(' + imageZoom + ')';
}
zoomOutButton.addEventListener('click', function () {
    imageZoom = Math.max(.5, imageZoom - .25);
    updateImageZoom();
});
zoomInButton.addEventListener('click', function () {
    imageZoom = Math.min(3, imageZoom + .25);
    updateImageZoom();
});
closeViewerButton.addEventListener('click', function () {
    imageViewer.close();
});
imageViewer.addEventListener('click', function (event) {
    if (event.target === imageViewer) imageViewer.close();
});
document.addEventListener('click', function (event) {
    if (!(event.target instanceof Element)) return;
    var clickedImage = event.target.closest('.zoomable-image, .detail-img, .item-card img');
    if (!clickedImage) return;
    event.preventDefault();
    viewerImage.src = clickedImage.currentSrc || clickedImage.src;
    viewerImage.alt = clickedImage.alt || 'Expanded image';
    imageZoom = 1;
    updateImageZoom();
    imageViewer.showModal();
});
