(function () {
    'use strict';

    function loadYouTubeAPI(callback) {
        if (window.YT && window.YT.Player) {
            callback();
            return;
        }
        if (!window.pcWebTVApiCallbacks) window.pcWebTVApiCallbacks = [];
        window.pcWebTVApiCallbacks.push(callback);
        if (window.pcWebTVApiLoading) return;
        window.pcWebTVApiLoading = true;
        var previous = window.onYouTubeIframeAPIReady;
        window.onYouTubeIframeAPIReady = function () {
            if (typeof previous === 'function') previous();
            window.pcWebTVApiCallbacks.forEach(function (fn) { fn(); });
            window.pcWebTVApiCallbacks = [];
        };
        var script = document.createElement('script');
        script.src = 'https://www.youtube.com/iframe_api';
        document.head.appendChild(script);
    }

    function setupPlayer(root) {
        var iframe = root.querySelector('.pc-webtv__player iframe');
        if (!iframe || !iframe.id) return;
        loadYouTubeAPI(function () {
            if (!window.YT || !window.YT.Player) return;
            new window.YT.Player(iframe.id, {
                events: {
                    onReady: function () {},
                    onStateChange: function (event) {
                        root.classList.toggle('is-playing', event.data === window.YT.PlayerState.PLAYING);
                    }
                }
            });
        });
    }

    function init(root) {
        setupPlayer(root);

        var search = root.querySelector('.pc-webtv__search-input');
        var countSelect = root.querySelector('.pc-webtv__count-select');
        var sortSelect = root.querySelector('.pc-webtv__sort-select');
        var categoryButtons = Array.prototype.slice.call(root.querySelectorAll('.pc-webtv__categories button'));
        var videoButtons = Array.prototype.slice.call(root.querySelectorAll('.pc-webtv__video'));
        var activeCategory = 'all';
        var displayLimit = 3;

        function normalize(value) {
            value = String(value || '').toLocaleLowerCase();
            if (typeof value.normalize === 'function') {
                value = value.normalize('NFD').replace(/[\u0300-\u036f]/g, '');
            }
            return value.trim();
        }

        function filterVideos() {
            var term = normalize(search ? search.value : '');
            var visible = 0;
            videoButtons.forEach(function (button) {
                var title = normalize(button.getAttribute('data-video-title'));
                var category = button.getAttribute('data-category') || '';
                var meta = normalize(button.textContent);
                var matchesFilter = (!term || title.indexOf(term) !== -1 || meta.indexOf(term) !== -1)
                    && (activeCategory === 'all' || category === activeCategory);
                var match = matchesFilter && visible < displayLimit;
                button.hidden = !match;
                if (match) visible++;
            });
            var empty = root.querySelector('.pc-webtv__no-results');
            if (empty) empty.hidden = visible > 0;
        }

        function sortVideos() {
            var list = root.querySelector('.pc-webtv__video-list');
            if (!list) return;
            var direction = sortSelect ? sortSelect.value : 'newest';
            videoButtons.sort(function (a, b) {
                var dateA = parseInt(a.getAttribute('data-published'), 10) || 0;
                var dateB = parseInt(b.getAttribute('data-published'), 10) || 0;
                return direction === 'oldest' ? dateA - dateB : dateB - dateA;
            });
            videoButtons.forEach(function (button) { list.appendChild(button); });
            list.scrollTop = 0;
            filterVideos();
        }

        if (search) search.addEventListener('input', filterVideos);
        if (sortSelect) sortSelect.addEventListener('change', sortVideos);
        if (countSelect) countSelect.addEventListener('change', function () {
            displayLimit = parseInt(countSelect.value, 10) || 3;
            var list = root.querySelector('.pc-webtv__video-list');
            if (list) list.scrollTop = 0;
            filterVideos();
        });
        categoryButtons.forEach(function (button) {
            button.addEventListener('click', function () {
                activeCategory = button.getAttribute('data-category') || 'all';
                categoryButtons.forEach(function (item) { item.classList.toggle('is-active', item === button); });
                filterVideos();
            });
        });

        videoButtons.forEach(function (button) {
            button.addEventListener('click', function () {
                var id = button.getAttribute('data-video-id');
                if (!id) return;
                var iframe = root.querySelector('.pc-webtv__player iframe');
                if (!iframe) return;

                if (window.YT && window.YT.get && window.YT.get(iframe.id)) {
                    var player = window.YT.get(iframe.id);
                    player.loadVideoById(id);
                } else {
                    var url = new URL('https://www.youtube-nocookie.com/embed/' + encodeURIComponent(id));
                    url.searchParams.set('autoplay', '1');
                    url.searchParams.set('controls', '1');
                    url.searchParams.set('rel', '0');
                    url.searchParams.set('playsinline', '1');
                    url.searchParams.set('enablejsapi', '1');
                    url.searchParams.set('modestbranding', '1');
                    url.searchParams.set('showinfo', '0');
                    url.searchParams.set('iv_load_policy', '3');
                    url.searchParams.set('origin', window.location.origin);
                    iframe.src = url.toString();
                    setupPlayer(root);
                }

                videoButtons.forEach(function (item) {
                    var selected = item === button;
                    item.classList.toggle('is-active', selected);
                    item.setAttribute('aria-pressed', selected ? 'true' : 'false');
                });
                var title = root.querySelector('.pc-webtv__current-title');
                if (title) title.textContent = button.getAttribute('data-video-title') || '';
            });
        });
        filterVideos();
    }

    function boot() {
        document.querySelectorAll('.pc-webtv').forEach(function (root) {
            if (root.getAttribute('data-pc-webtv-initialized') === '1') return;
            root.setAttribute('data-pc-webtv-initialized', '1');
            init(root);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
