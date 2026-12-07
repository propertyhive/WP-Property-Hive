(function ($) {
    'use strict';
    if (window.PHBDLoaded) return;
    window.PHBDLoaded = true;
    // Delegation works for elements inserted/replaced by Breakdance SSR and loops.
    document.addEventListener('click', function (event) {
        var arrow = event.target.closest('[data-phbd-slide]');
        if (arrow) {
            changeSlide(arrow.closest('.phbd-slideshow'), Number(arrow.dataset.phbdSlide));
        }
        var tab = event.target.closest('.phbd-tabs [role="tab"]');
        if (tab) activateTab(tab);
    });
    document.addEventListener('keydown', function (event) {
        var tab = event.target.closest('.phbd-tabs [role="tab"]');
        if (tab && ['ArrowLeft', 'ArrowRight', 'Home', 'End'].indexOf(event.key) !== -1) {
            event.preventDefault();
            var tabs = Array.from(tab.parentElement.querySelectorAll('[role="tab"]'));
            var index = tabs.indexOf(tab);
            index = event.key === 'Home' ? 0 : event.key === 'End' ? tabs.length - 1 : (index + (event.key === 'ArrowLeft' ? -1 : 1) + tabs.length) % tabs.length;
            activateTab(tabs[index]);
            tabs[index].focus();
        }
        var slider = event.target.closest('.phbd-slideshow');
        if (slider && ['ArrowLeft', 'ArrowRight'].indexOf(event.key) !== -1) {
            event.preventDefault();
            changeSlide(slider, event.key === 'ArrowLeft' ? -1 : 1);
        }
    });
    function changeSlide(slider, direction) {
        var slides = Array.from(slider.querySelectorAll('.phbd-photo'));
        if (!slides.length) return;
        var current = slides.findIndex(function (slide) { return !slide.hidden; });
        var next = (current + direction + slides.length) % slides.length;
        slides.forEach(function (slide, i) { slide.hidden = i !== next; });
        var counter = slider.querySelector('.phbd-slide-count');
        if (counter) counter.textContent = (next + 1) + ' / ' + slides.length;
    }
    function activateTab(tab) {
        var container = tab.closest('.phbd-tabs');
        container.querySelectorAll('[role="tab"]').forEach(function (item) {
            item.setAttribute('aria-selected', item === tab ? 'true' : 'false');
            item.tabIndex = item === tab ? 0 : -1;
        });
        container.querySelectorAll('[role="tabpanel"]').forEach(function (panel) {
            panel.hidden = panel.id !== tab.getAttribute('aria-controls');
        });
        window.dispatchEvent(new Event('resize'));
    }
    var queued = false;
    var observedMaps = new WeakSet();
    var mapResizeObserver = typeof ResizeObserver === 'function' ? new ResizeObserver(queue) : null;
    function initialise() {
        queued = false;
        var forms = document.querySelectorAll('[data-phbd-element="property-search-form"] form:not([data-phbd-ready])');
        if (forms.length && typeof window.toggleDepartmentFields === 'function') {
            forms.forEach(function (form) { form.dataset.phbdReady = 'true'; });
            window.toggleDepartmentFields();
        }
        // PH maps expose initialisers named after their unique canvas IDs.
        document.querySelectorAll('[data-phbd-element] [id^="property_map_canvas"], [data-phbd-element] [id^="property_street_view_canvas"]').forEach(function (canvas) {
            if (mapResizeObserver && !observedMaps.has(canvas)) {
                mapResizeObserver.observe(canvas);
                observedMaps.add(canvas);
            }
            var rect = canvas.getBoundingClientRect();
            if (rect.width <= 0 || rect.height <= 0) return;
            var prefix = canvas.id.indexOf('property_map_canvas') === 0 ? 'property_map_canvas' : 'property_street_view_canvas';
            var suffix = canvas.id.slice(prefix.length);
            var fn = (prefix === 'property_map_canvas' ? 'initialize_property_map' : 'initialize_property_street_view') + suffix;
            var hasProvider = window.mapboxgl || window.L || (window.google && window.google.maps);
            if (!canvas.dataset.phbdReady && typeof window[fn] === 'function' && hasProvider && !canvas.children.length) {
                canvas.dataset.phbdReady = 'true';
                window[fn]();
            }
            var size = rect.width + 'x' + rect.height;
            var map = window['property_map' + suffix];
            if (map && canvas.dataset.phbdSize !== size) {
                canvas.dataset.phbdSize = size;
                if (typeof map.invalidateSize === 'function') map.invalidateSize();
                else if (typeof map.resize === 'function') map.resize();
                else if (window.google && window.google.maps) window.google.maps.event.trigger(map, 'resize');
            }
        });
    }
    function queue() {
        if (queued) return;
        queued = true;
        window.requestAnimationFrame(initialise);
    }
    $(function () {
        initialise();
        new MutationObserver(queue).observe(document.body, {childList: true, subtree: true});
    });
    window.addEventListener('load', initialise);
    window.addEventListener('resize', queue);
    document.addEventListener('load', function (event) {
        if (event.target.tagName === 'SCRIPT') queue();
    }, true);
    // Reinitialise maps when opened in a lightbox.
    $(document).on('afterShow.fb', initialise);
})(jQuery);
