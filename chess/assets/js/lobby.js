(() => {
    'use strict';

    const modals = [...document.querySelectorAll('.arena-modal')];

    function openModal(id) {
        const modal = document.getElementById(id);
        if (!modal) return;
        modal.hidden = false;
        document.body.style.overflow = 'hidden';
        const close = modal.querySelector('.dialog-close');
        if (close) close.focus();
    }

    function closeModal(modal) {
        modal.hidden = true;
        if (!modals.some(item => !item.hidden)) document.body.style.overflow = '';
    }

    document.querySelectorAll('[data-modal]').forEach(button => {
        button.addEventListener('click', () => openModal(button.dataset.modal));
    });

    document.querySelectorAll('[data-close]').forEach(button => {
        button.addEventListener('click', () => {
            const modal = button.closest('.arena-modal');
            if (modal?.id === 'adRewardModal') cancelRewardedAdPlayback();
            if (modal) closeModal(modal);
        });
    });

    document.addEventListener('keydown', event => {
        if (event.key !== 'Escape') return;
        const modal = modals.find(item => !item.hidden);
        if (modal) closeModal(modal);
    });

    document.querySelectorAll('[data-feature-label]').forEach(button => {
        button.addEventListener('click', () => {
            const label = button.dataset.featureLabel || 'Feature';
            const title = document.getElementById('featureModalTitle');
            const message = document.getElementById('featureModalMessage');
            if (title) title.textContent = label + ' Coming Soon';
            if (message) message.textContent = label
                + ' will unlock with player accounts and the online backend. Your current chess game remains fully playable.';
        });
    });

    document.querySelector('[data-back-main]')?.addEventListener('click', () => {
        window.location.href = '../';
    });

    let bet = 250;
    let time = 10;
    let increment = 0;
    let tableLaunchMode = 'local';

    function renderSettings() {
        document.getElementById('betValue').textContent = String(bet);
        document.getElementById('winValue').textContent = String(bet * 2);
        document.getElementById('timeValue').textContent = String(time);
        document.getElementById('incrementValue').textContent = String(increment);
        const params = new URLSearchParams({
            bet:String(bet),
            time:String(time),
            increment:String(increment)
        });
        const tableUrl = 'play-local.php?' + params.toString();
        const createLink = document.getElementById('createLocalTable');
        const createTitle = document.getElementById('createTitle');
        if (createLink) {
            createLink.href = tableLaunchMode === 'friend' ? '#' : tableUrl;
            createLink.textContent = tableLaunchMode === 'quick'
                ? 'Start Quick Match'
                : tableLaunchMode === 'friend'
                    ? 'Continue to Invite'
                    : 'Create Local Table';
        }
        if (createTitle) {
            createTitle.textContent = tableLaunchMode === 'quick'
                ? 'Quick Play Settings'
                : tableLaunchMode === 'friend'
                    ? 'Friend Match Settings'
                    : 'Create Table';
        }

        const friendBet = document.getElementById('friendBetValue');
        const friendTime = document.getElementById('friendTimeValue');
        const friendIncrement = document.getElementById('friendIncrementValue');
        const friendLocalTable = document.getElementById('friendLocalTable');
        if (friendBet) friendBet.textContent = bet.toLocaleString('en-IN');
        if (friendTime) friendTime.textContent = String(time);
        if (friendIncrement) friendIncrement.textContent = String(increment);
        if (friendLocalTable) friendLocalTable.href = tableUrl;
    }

    document.querySelectorAll('[data-table-mode]').forEach(button => {
        button.addEventListener('click', () => {
            tableLaunchMode = ['quick','friend','local'].includes(button.dataset.tableMode)
                ? button.dataset.tableMode
                : 'local';
            renderSettings();
        });
    });

    document.getElementById('createLocalTable')?.addEventListener('click', event => {
        if (tableLaunchMode !== 'friend') return;
        event.preventDefault();
        renderSettings();
        closeModal(document.getElementById('createModal'));
        openModal('friendModal');
    });

    document.querySelectorAll('[data-step]').forEach(button => {
        button.addEventListener('click', () => {
            bet = Math.max(0, Math.min(10000, bet + Number(button.dataset.step)));
            renderSettings();
        });
    });
    document.querySelectorAll('[data-time]').forEach(button => {
        button.addEventListener('click', () => {
            time = Math.max(1, Math.min(60, time + Number(button.dataset.time)));
            renderSettings();
        });
    });
    document.querySelectorAll('[data-increment]').forEach(button => {
        button.addEventListener('click', () => {
            increment = Math.max(0, Math.min(60, increment + Number(button.dataset.increment)));
            renderSettings();
        });
    });

    document.querySelector('.invite-link button')?.addEventListener('click', event => {
        event.currentTarget.textContent = 'Login required';
        window.setTimeout(() => { event.currentTarget.textContent = 'Copy'; }, 1300);
    });

    document.querySelectorAll('.room-card').forEach(card => {
        card.addEventListener('click', () => {
            document.querySelectorAll('.room-card').forEach(item => item.classList.remove('selected'));
            card.classList.add('selected');
            window.setTimeout(() => { window.location.href = 'play-local.php'; }, 250);
        });
    });

    const rewardValues = [50, 100, 200, 500, 1000, 2500, 500, 100];
    const rewardStorage = {
        get(key, fallback = null) {
            try {
                const value = window.localStorage.getItem(key);
                return value === null ? fallback : value;
            } catch (error) {
                return fallback;
            }
        },
        set(key, value) {
            try { window.localStorage.setItem(key, String(value)); } catch (error) {}
        }
    };

    const coinBalance = document.getElementById('coinBalance');
    const rewardWheel = document.getElementById('rewardWheel');
    const spinButton = document.getElementById('spinWheel');
    const spinNote = document.getElementById('spinNote');
    const spinTickets = document.getElementById('spinTickets');
    const spinResult = document.getElementById('spinResult');
    const inviteButton = document.getElementById('facebookInvite');
    const inviteStatus = document.getElementById('inviteRewardStatus');
    const adRewardModal = document.getElementById('adRewardModal');
    const watchRewardedAd = document.getElementById('watchRewardedAd');
    const adRewardStatus = document.getElementById('adRewardStatus');
    const adProgressBar = document.getElementById('adProgressBar');
    const adPreviewStage = document.getElementById('adPreviewStage');
    const coinShopStatus = document.getElementById('coinShopStatus');
    const coinPackageButtons = [...document.querySelectorAll('[data-coin-package]')];
    let wheelRotation = 0;
    let spinLocked = false;
    let coins = Number(rewardStorage.get('nn_chess_coins', '2500')) || 2500;

    function renderCoinBalance() {
        if (coinBalance) coinBalance.textContent = coins.toLocaleString('en-IN');
    }

    function randomRewardIndex() {
        if (window.crypto && window.crypto.getRandomValues) {
            const value = new Uint32Array(1);
            window.crypto.getRandomValues(value);
            return value[0] % rewardValues.length;
        }
        return Math.floor(Math.random() * rewardValues.length);
    }

    function localDayKey() {
        const date = new Date();
        return date.getFullYear() + '-'
            + String(date.getMonth() + 1).padStart(2, '0') + '-'
            + String(date.getDate()).padStart(2, '0');
    }

    function spinsUsedToday() {
        const today = localDayKey();
        if (rewardStorage.get('nn_reward_spin_date') !== today) {
            rewardStorage.set('nn_reward_spin_date', today);
            rewardStorage.set('nn_reward_spins_used', '0');
            return 0;
        }
        return Math.max(0, Math.min(3, Number(rewardStorage.get('nn_reward_spins_used', '0')) || 0));
    }

    function renderSpinAvailability() {
        if (!spinButton || !spinNote) return;
        const used = spinsUsedToday();
        const remaining = Math.max(0, 3 - used);

        spinButton.disabled = spinLocked || remaining === 0;
        spinButton.textContent = spinLocked
            ? 'Spinning…'
            : (remaining === 0 ? 'Come Back Tomorrow' : (used ? 'Spin Again' : 'Spin Now'));
        spinNote.textContent = remaining
            ? remaining + ' of 3 free spins remaining today'
            : '3 spins used · Resets at midnight';

        spinTickets?.querySelectorAll('span').forEach((ticket, index) => {
            ticket.classList.toggle('used', index < used);
            ticket.setAttribute('aria-label', index < used ? 'Spin used' : 'Spin available');
        });
    }

    function showWalletRewardMessage(reward) {
        document.querySelector('.wallet-reward-message')?.remove();
        const message = document.createElement('div');
        message.className = 'wallet-reward-message';
        message.setAttribute('role', 'status');
        message.setAttribute('aria-live', 'polite');

        const title = document.createElement('strong');
        title.textContent = 'Congratulations!';
        const amount = document.createElement('b');
        amount.textContent = '+₹' + reward.toLocaleString('en-IN');
        const detail = document.createElement('span');
        detail.textContent = 'coins added to your wallet';

        message.append(title, amount, detail);
        document.body.appendChild(message);
        window.setTimeout(() => message.classList.add('show'), 20);
        window.setTimeout(() => {
            message.classList.remove('show');
            window.setTimeout(() => message.remove(), 280);
        }, 2100);
    }

    function animateCoinRain(reward, onComplete) {
        const wallet = document.querySelector('.coin-balance');
        showWalletRewardMessage(reward);
        window.NNSound?.play('coins');
        const reduceMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
        if (!wallet || reduceMotion || !Element.prototype.animate) {
            window.NNSound?.play('reward');
            onComplete();
            return;
        }

        const walletRect = wallet.getBoundingClientRect();
        const targetX = walletRect.left + (walletRect.width / 2);
        const targetY = walletRect.top + (walletRect.height / 2);
        const layer = document.createElement('div');
        layer.className = 'coin-rain-layer';
        layer.setAttribute('aria-hidden', 'true');
        document.body.appendChild(layer);

        let finishAt = 0;
        const particleCount = window.innerWidth < 380 ? 14 : 18;
        for (let index = 0; index < particleCount; index += 1) {
            const particle = document.createElement('span');
            particle.className = 'coin-rain-particle';
            particle.textContent = '₹';
            layer.appendChild(particle);

            const startX = 12 + Math.random() * Math.max(40, window.innerWidth - 44);
            const fallY = Math.min(window.innerHeight * (.42 + Math.random() * .25), window.innerHeight - 110);
            const curveX = startX + (Math.random() - .5) * 65;
            const delay = index * 34;
            const duration = 1180 + Math.random() * 260;
            finishAt = Math.max(finishAt, delay + duration);

            particle.animate([
                { transform:'translate3d(' + startX + 'px,-34px,0) rotate(0deg) scale(.72)', opacity:0 },
                { transform:'translate3d(' + curveX + 'px,' + fallY + 'px,0) rotate(' + (300 + Math.random() * 280) + 'deg) scale(1)', opacity:1, offset:.56 },
                { transform:'translate3d(' + targetX + 'px,' + targetY + 'px,0) rotate(760deg) scale(.34)', opacity:.95 }
            ], {
                duration,
                delay,
                easing:'cubic-bezier(.22,.62,.18,1)',
                fill:'forwards'
            });
        }

        window.setTimeout(() => {
            layer.remove();
            wallet.classList.remove('reward-credit');
            void wallet.offsetWidth;
            wallet.classList.add('reward-credit');
            window.NNSound?.play('reward');
            onComplete();
            window.setTimeout(() => wallet.classList.remove('reward-credit'), 900);
        }, finishAt + 80);
    }

    spinButton?.addEventListener('click', () => {
        if (spinLocked || spinsUsedToday() >= 3) return;
        spinLocked = true;
        spinResult.textContent = '';
        const index = randomRewardIndex();
        const reward = rewardValues[index];
        const targetRotation = (337.5 - (index * 45) + 360) % 360;
        const currentRotation = ((wheelRotation % 360) + 360) % 360;
        const rotationDelta = (targetRotation - currentRotation + 360) % 360;
        wheelRotation += 1440 + rotationDelta;
        rewardWheel.style.transform = 'rotate(' + wheelRotation + 'deg)';
        window.NNSound?.wheelSpin(4100);
        renderSpinAvailability();

        window.setTimeout(() => {
            rewardStorage.set('nn_reward_spin_date', localDayKey());
            rewardStorage.set('nn_reward_spins_used', spinsUsedToday() + 1);
            spinResult.textContent = 'You won ' + reward.toLocaleString('en-IN') + ' coins!';
            renderSpinAvailability();

            animateCoinRain(reward, () => {
                coins += reward;
                rewardStorage.set('nn_chess_coins', coins);
                renderCoinBalance();
                spinLocked = false;
                renderSpinAvailability();
            });
        }, 4200);
    });

    function referralCode() {
        let code = rewardStorage.get('nn_referral_code');
        if (code) return code;
        const random = window.crypto?.getRandomValues
            ? window.crypto.getRandomValues(new Uint32Array(2)).join('')
            : String(Date.now()) + String(Math.floor(Math.random() * 100000));
        code = 'NN' + random.slice(0, 12);
        rewardStorage.set('nn_referral_code', code);
        return code;
    }

    const COIN_PACKAGES = Object.freeze({
        coins_5000: { priceInr: 10, coins: 5000 },
        coins_15000: { priceInr: 20, coins: 15000 },
        coins_25000: { priceInr: 30, coins: 25000 },
        coins_50000: { priceInr: 50, coins: 50000 },
        coins_100000: { priceInr: 100, coins: 100000 }
    });
    let purchasePending = false;

    function setCoinPackageButtonsDisabled(disabled) {
        coinPackageButtons.forEach(button => { button.disabled = disabled; });
    }

    async function purchaseCoinPackage(packageId) {
        const selectedPackage = COIN_PACKAGES[packageId];
        if (!selectedPackage || purchasePending) return;

        /*
         * Production hook: window.NNPaymentProvider.checkout() must call a
         * server-side verified order flow. Never trust price or coin values
         * supplied by the browser when the real gateway is connected.
         */
        const provider = window.NNPaymentProvider;
        if (!provider || typeof provider.checkout !== 'function') {
            if (coinShopStatus) {
                coinShopStatus.textContent = 'Payment gateway is not connected yet. No payment was taken.';
            }
            return;
        }

        purchasePending = true;
        setCoinPackageButtonsDisabled(true);
        if (coinShopStatus) coinShopStatus.textContent = 'Opening secure payment…';

        try {
            const result = await provider.checkout({
                packageId,
                amountInr: selectedPackage.priceInr,
                displayCoins: selectedPackage.coins
            });
            const verified = result?.verified === true
                && result?.packageId === packageId
                && Number(result?.coins) === selectedPackage.coins;

            if (!verified) {
                if (coinShopStatus) coinShopStatus.textContent = 'Payment was not verified. No coins were added.';
                return;
            }

            if (coinShopStatus) coinShopStatus.textContent = 'Payment verified! Sending coins to your wallet…';
            window.NNSound?.play('purchase');
            animateCoinRain(selectedPackage.coins, () => {
                coins += selectedPackage.coins;
                rewardStorage.set('nn_chess_coins', coins);
                renderCoinBalance();
                if (coinShopStatus) {
                    coinShopStatus.textContent = selectedPackage.coins.toLocaleString('en-IN') + ' coins added successfully.';
                }
            });
        } catch (error) {
            if (coinShopStatus) coinShopStatus.textContent = 'Payment was cancelled or unavailable. No coins were added.';
        } finally {
            purchasePending = false;
            setCoinPackageButtonsDisabled(false);
        }
    }

    coinPackageButtons.forEach(button => {
        button.addEventListener('click', () => purchaseCoinPackage(button.dataset.coinPackage));
    });

    const MYSTERY_AD_REWARD = 5000;
    const DEVELOPMENT_AD_SECONDS = 10;
    let adPlaybackTimer = null;
    let adPlaying = false;

    function setAdProgress(percent) {
        if (adProgressBar) adProgressBar.style.width = Math.max(0, Math.min(100, percent)) + '%';
    }

    function cancelRewardedAdPlayback() {
        if (adPlaybackTimer) window.clearInterval(adPlaybackTimer);
        adPlaybackTimer = null;
        adPlaying = false;
        adPreviewStage?.classList.remove('playing');
        setAdProgress(0);
        if (watchRewardedAd) {
            watchRewardedAd.disabled = false;
            watchRewardedAd.textContent = 'Watch Test Ad';
        }
        if (adRewardStatus) adRewardStatus.textContent = 'Unlimited test rewards during development.';
    }

    function grantMysteryAdReward() {
        adPlaying = false;
        adPreviewStage?.classList.remove('playing');
        setAdProgress(100);
        if (adRewardStatus) adRewardStatus.textContent = 'Ad completed! Sending coins to your wallet…';

        animateCoinRain(MYSTERY_AD_REWARD, () => {
            coins += MYSTERY_AD_REWARD;
            rewardStorage.set('nn_chess_coins', coins);
            renderCoinBalance();
            if (adRewardStatus) adRewardStatus.textContent = 'Reward received! You can watch another ad.';
            if (watchRewardedAd) {
                watchRewardedAd.disabled = false;
                watchRewardedAd.textContent = 'Watch Another Test Ad';
            }
        });
    }

    function runDevelopmentRewardedAd() {
        let remaining = DEVELOPMENT_AD_SECONDS;
        setAdProgress(0);
        if (adRewardStatus) adRewardStatus.textContent = 'Test ad playing · ' + remaining + ' seconds remaining';
        adPreviewStage?.classList.add('playing');

        adPlaybackTimer = window.setInterval(() => {
            remaining -= 1;
            setAdProgress(((DEVELOPMENT_AD_SECONDS - remaining) / DEVELOPMENT_AD_SECONDS) * 100);
            if (remaining > 0) {
                if (adRewardStatus) adRewardStatus.textContent = 'Test ad playing · ' + remaining + ' seconds remaining';
                return;
            }

            window.clearInterval(adPlaybackTimer);
            adPlaybackTimer = null;
            grantMysteryAdReward();
        }, 1000);
    }

    function startRewardedAd() {
        if (adPlaying) return;
        adPlaying = true;
        window.NNSound?.play('mystery');
        if (watchRewardedAd) {
            watchRewardedAd.disabled = true;
            watchRewardedAd.textContent = 'Ad Playing…';
        }

        /*
         * Production hook: provide window.NNRewardedAdProvider.show().
         * It must resolve with { rewarded: true } only after verified completion.
         */
        const provider = window.NNRewardedAdProvider;
        if (provider && typeof provider.show === 'function') {
            if (adRewardStatus) adRewardStatus.textContent = 'Loading rewarded ad…';
            Promise.resolve(provider.show({
                placement: 'landing_mystery_box',
                reward: MYSTERY_AD_REWARD
            })).then(result => {
                if (result?.rewarded === true) {
                    grantMysteryAdReward();
                    return;
                }
                cancelRewardedAdPlayback();
                if (adRewardStatus) adRewardStatus.textContent = 'Ad was not completed. No coins were added.';
            }).catch(() => {
                cancelRewardedAdPlayback();
                if (adRewardStatus) adRewardStatus.textContent = 'Ad is unavailable. Please try again.';
            });
            return;
        }

        runDevelopmentRewardedAd();
    }

    watchRewardedAd?.addEventListener('click', startRewardedAd);

    inviteButton?.addEventListener('click', () => {
        const inviteUrl = new URL(window.location.href);
        inviteUrl.search = '';
        inviteUrl.hash = '';
        inviteUrl.searchParams.set('ref', referralCode());
        const shareUrl = 'https://www.facebook.com/sharer/sharer.php?u=' + encodeURIComponent(inviteUrl.toString());
        window.open(shareUrl, 'nnFacebookInvite', 'width=720,height=620,noopener,noreferrer');
        rewardStorage.set('nn_referral_pending', '1');
        inviteStatus.textContent = 'Invite created. Reward unlocks after your friend completes their first match.';
    });

    const today = new Date().toISOString().slice(0, 10);
    if (rewardStorage.get('nn_rewards_auto_open_date') !== today) {
        window.setTimeout(() => {
            openModal('rewardsModal');
            rewardStorage.set('nn_rewards_auto_open_date', today);
            renderSpinAvailability();
        }, 500);
    }

    window.setInterval(renderSpinAvailability, 1000);
    renderCoinBalance();
    renderSpinAvailability();

    renderSettings();

    async function loadRoyalEntrance() {
        if (window.matchMedia?.('(prefers-reduced-motion: reduce)').matches) return;

        const stylesheet = document.createElement('link');
        stylesheet.rel = 'stylesheet';
        stylesheet.href = 'assets/css/royal-entrance.css?v=20260801-6';
        document.head.appendChild(stylesheet);

        try {
            const response = await fetch('includes/royal-entrance.php?v=20260801-5', {
                credentials: 'same-origin'
            });
            if (!response.ok) return;
            document.body.insertAdjacentHTML('beforeend', await response.text());

            const script = document.createElement('script');
            script.src = 'assets/js/royal-entrance.js?v=20260801-8';
            script.defer = true;
            document.body.appendChild(script);
        } catch (error) {
            // The lobby stays fully usable if the decorative animation cannot load.
        }
    }

    loadRoyalEntrance();
})();
