(() => {
    'use strict';

    if (window.NNQuickPlayStability?.version === '20260804-1') return;

    const NativeMutationObserver = window.MutationObserver;
    const managedAssetPaths = new Set([
        '/chess/assets/js/pull-to-refresh.js',
        '/chess/assets/js/quick-play-stability.js',
        '/chess/assets/js/piece-assets.js',
        '/chess/assets/js/quick-play.js'
    ]);
    const registeredAssets = new Map();
    let removedDuplicateAssets = 0;
    let activeThemeObserver = null;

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

    document.querySelectorAll('script[src]').forEach(registerAsset);

    const assetObserver = new NativeMutationObserver(records => {
        records.forEach(record => record.addedNodes.forEach(inspectNode));
    });
    assetObserver.observe(document.documentElement, { childList:true, subtree:true });

    class StabilizedMutationObserver {
        constructor(callback) {
            this.observer = new NativeMutationObserver(callback);
            this.quickPlayThemeObserver = false;
        }

        observe(target, options = {}) {
            const isQuickPlayThemeObserver = target === document.body
                && options.attributes === true
                && Array.isArray(options.attributeFilter)
                && options.attributeFilter.includes('data-board-theme');

            if (isQuickPlayThemeObserver) {
                if (activeThemeObserver && activeThemeObserver !== this) {
                    activeThemeObserver.disconnect();
                }
                activeThemeObserver = this;
                this.quickPlayThemeObserver = true;
            }
            return this.observer.observe(target, options);
        }

        disconnect() {
            this.observer.disconnect();
            if (activeThemeObserver === this) activeThemeObserver = null;
            this.quickPlayThemeObserver = false;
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
    if (document.body) {
        lifecycleObserver.observe(document.body, { attributes:true, attributeFilter:['class'] });
    }

    window.addEventListener('pagehide', () => {
        activeThemeObserver?.disconnect();
        assetObserver.disconnect();
        lifecycleObserver.disconnect();
    }, { once:true });

    window.NNQuickPlayStability = Object.freeze({
        version:'20260804-1',
        managedAssetPaths:Object.freeze([...managedAssetPaths]),
        registeredAssetCount:() => registeredAssets.size,
        removedDuplicateAssetCount:() => removedDuplicateAssets,
        releaseHiddenQuickPlayObserver
    });
})();
