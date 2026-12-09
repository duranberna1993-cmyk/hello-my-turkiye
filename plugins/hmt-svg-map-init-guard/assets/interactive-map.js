(function ($) {
    'use strict';

    $(function () {
        var containers = document.querySelectorAll('#vmap');
        if (containers.length !== 1 || typeof $.fn.vectorMap !== 'function') {
            return;
        }

        var container = containers[0];
        var $container = $(container);
        var guardKey = 'hmtSvgMapInitGuard';
        if ($container.data('mapObject') || $container.data(guardKey)) {
            return;
        }

        var config = window.interactivemap;
        if (!config || typeof config.map !== 'string' || !config.map) {
            return;
        }
        var mapName = config.map + '_en';
        var maps = window.JQVMap && window.JQVMap.maps;
        var mapData = maps && Object.prototype.hasOwnProperty.call(maps, mapName) && maps[mapName];
        if (!mapData || !positive(mapData.width) || !positive(mapData.height)
            || !mapData.paths || !Object.keys(mapData.paths).length) {
            return;
        }

        var resizeObserver;
        var visibilityObserver;
        $container.data(guardKey, true);
        if (initializeWhenReady()) {
            return;
        }

        // Wait for layout or visibility changes. There is no interval or retry loop.
        if (typeof window.ResizeObserver === 'function') {
            resizeObserver = new window.ResizeObserver(initializeWhenReady);
            resizeObserver.observe(container);
        }
        if (typeof window.MutationObserver === 'function') {
            visibilityObserver = new window.MutationObserver(initializeWhenReady);
            for (var ancestor = container; ancestor; ancestor = ancestor.parentElement) {
                visibilityObserver.observe(ancestor, {
                    attributes: true,
                    attributeFilter: ['class', 'style', 'hidden', 'open'],
                    childList: true
                });
            }
        }
        window.addEventListener('resize', initializeWhenReady);

        function positive(value) {
            return Number.isFinite(value) && value > 0;
        }

        function stopWaiting() {
            if (resizeObserver) {
                resizeObserver.disconnect();
            }
            if (visibilityObserver) {
                visibilityObserver.disconnect();
            }
            window.removeEventListener('resize', initializeWhenReady);
        }

        function initializeWhenReady() {
            if (!container.isConnected || $container.data('mapObject')) {
                stopWaiting();
                $container.removeData(guardKey);
                return true;
            }
            var visibility = window.getComputedStyle(container).visibility;
            if (visibility === 'hidden' || visibility === 'collapse'
                || !container.getClientRects().length
                || !positive($container.width()) || !positive($container.height())) {
                return false;
            }

            stopWaiting();
            // Match the original Interactive SVG Map 3.0.0 initializer options.
            $container.vectorMap({
                map: mapName,
                backgroundColor: config.map_background_color,
                borderColor: config.map_border_color,
                borderOpacity: config.map_border_opacity,
                borderWidth: config.map_border_width,
                color: config.map_color,
                enableZoom: config.map_zoom === 'true',
                hoverColor: config.map_region_hover_color,
                hoverOpacity: null,
                normalizeFunction: 'linear',
                scaleColors: ['#b6d6ff', '#005ace'],
                selectedColor: config.map_selected_color,
                selectedRegions: null,
                showTooltip: config.map_tooltip === 'true',
                multiSelectRegion: config.map_multiselect === 'true'
            });
            $container.removeData(guardKey);
            return true;
        }
    });
}(jQuery));
