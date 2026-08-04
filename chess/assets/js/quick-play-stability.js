(() => {
    'use strict';

    if (window.NNQuickPlayStability?.version === '20260804-2') return;

    const NativeMutationObserver = window.MutationObserver;
    const managedAssetPaths = new Set([
        '/chess/assets/js/pull-to-refresh.js',
        '/chess/assets/js/quick-play-stability.js',
        '/chess/assets/js/board-preferences.js',
        '/chess/assets/js/piece-theme-bridge.js',
        '/chess/assets/js/piece-assets.js',
        '/chess/assets/js/player-session.js',
        '/chess/assets/js/quick-play.js',
        '/chess/assets/js/online-game.js'
    ]);
    const registeredAssets = new Map();
    let removedDuplicateAssets = 0;
    let activeThemeObserver = null;
    let lifecycleConnected = false;

    function scriptPath(script) {
        if (!(script instanceof HTMLScriptElement) || !script.src) return '';
        try {
            return new URL(script.src, document.baseURI).pathname;
        } catch (error) {
            return '';
        }
    }

    function registerAsset(script) {
        const pathname = scriptPath(script);
        if (!managedAssetPaths.has(pathname)) return true;

        const existing = registeredAssets.get(pathname);
        if (existing && existing !== script && existing.isConnected) {
            script.dataset.nnDuplicateAsset = '1';
            script.remove();
            removedDuplicateAssets += 1;
            return false;
        }

        script.dataset.nnManagedAsset = '1';
        registeredAssets.set(pathname, script);
        return true;
    }

    function inspectNode(node) {
        if (!(node instanceof Element)) return;
        if (node.matches('script[src]')) registerAsset(node);
        node.querySelectorAll?.('script[src]').forEach(registerAsset);
    }

    function scanManagedAssets() {
        document.querySelectorAll('script[src]').forEach(registerAsset);
    }

    const assetObserver = new NativeMutationObserver(records => {
        records.forEach(record => record.addedNodes.forEach(inspectNode));
    });

    class StabilizedMutationObserver {
        constructor(callback) {
            this.observer = new NativeMutationObserver(callback);
            this.quickPlayThemeObserver = false;
            this.target = null;
            this.options = null;
            this.paused = false;
        }

        observe(target, options = {}) {
            const isQuickPlayThemeObserver = target === document.body
                && options.attributes === true
                && Array.isArray(options.attributeFilter)
                && options.attributeFilter.includes('data-board-theme');

            this.target = target;
            this.options = options;
            this.paused = false;
            if (isQuickPlayThemeObserver) {
                if (activeThemeObserver && activeThemeObserver !== this) {
                    activeThemeObserver.disconnect();
                }
                activeThemeObserver = this;
                this.quickPlayThemeObserver = true;
            }
            return this.observer.observe(target, options);
        }

        pause() {
            this.observer.disconnect();
            this.paused = true;
        }

        resume() {
            if (!this.paused || !this.target || !this.options) return;
            this.paused = false;
            this.observer.observe(this.target, this.options);
        }

        disconnect() {
            this.observer.disconnect();
            if (activeThemeObserver === this) activeThemeObserver = null;
            this.quickPlayThemeObserver = false;
            this.target = null;
            this.options = null;
            this.paused = false;
        }

        takeRecords() {
            return this.observer.takeRecords();
        }
    }

    Object.defineProperty(window, 'MutationObserver', {
        configurable:true,
        writable:true,
        value:StabilizedMutationObserver
    });

    function releaseHiddenQuickPlayObserver() {
        if (!document.body?.classList.contains('quick-play-open')) {
            activeThemeObserver?.disconnect();
        }
    }

    const lifecycleObserver = new NativeMutationObserver(releaseHiddenQuickPlayObserver);

    function connectLifecycleObservers() {
        if (lifecycleConnected || !document.documentElement) return;
        scanManagedAssets();
        assetObserver.observe(document.documentElement, { childList:true, subtree:true });
        if (document.body) {
            lifecycleObserver.observe(document.body, { attributes:true, attributeFilter:['class'] });
        }
        lifecycleConnected = true;
    }

    function disconnectLifecycleObservers() {
        assetObserver.disconnect();
        lifecycleObserver.disconnect();
        lifecycleConnected = false;
    }

    connectLifecycleObservers();

    window.addEventListener('pagehide', () => {
        activeThemeObserver?.pause();
        disconnectLifecycleObservers();
    });

    window.addEventListener('pageshow', event => {
        connectLifecycleObservers();
        if (event.persisted && document.body?.classList.contains('quick-play-open')) {
            activeThemeObserver?.resume();
        } else {
            releaseHiddenQuickPlayObserver();
        }
    });

    window.NNQuickPlayStability = Object.freeze({
        version:'20260804-2',
        managedAssetPaths:Object.freeze([...managedAssetPaths]),
        registeredAssetCount:() => registeredAssets.size,
        removedDuplicateAssetCount:() => removedDuplicateAssets,
        lifecycleConnected:() => lifecycleConnected,
        releaseHiddenQuickPlayObserver,
        connectLifecycleObservers,
        disconnectLifecycleObservers
    });
})();
