<?php
declare(strict_types=1);

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex,nofollow,noarchive">
    <meta name="description" content="Create or join public and private friend tables in NN Chess Arena.">
    <title>Play With Friend · NN Chess Arena</title>
    <link rel="stylesheet" href="assets/css/play-friend.css?v=20260803-1">
</head>
<body class="friend-arena-body">
<div class="friend-app" id="friendApp">
    <header class="friend-topbar">
        <a class="friend-back" href="index.php" aria-label="Back to chess lobby">←</a>
        <div class="friend-brand">
            <span class="friend-brand-mark">♞</span>
            <div><strong>NN Chess Arena</strong><small>Play With Friend</small></div>
        </div>
        <div class="friend-wallet" aria-label="Coin balance">
            <span>🪙</span><strong id="friendCoinBalance">0</strong>
        </div>
    </header>

    <main class="friend-main">
        <section class="friend-card friend-builder" id="friendBuilder">
            <div class="friend-tabs" role="tablist" aria-label="Friend table actions">
                <button class="friend-tab active" id="createTab" type="button" role="tab" aria-selected="true" data-tab="create">Create table</button>
                <button class="friend-tab" id="enterTab" type="button" role="tab" aria-selected="false" data-tab="enter">Enter table</button>
            </div>

            <div class="friend-panel" id="createPanel" role="tabpanel" aria-labelledby="createTab">
                <div class="table-type-switch" aria-label="Table visibility">
                    <button class="table-type active" type="button" data-visibility="public">
                        <span>🌐</span><strong>Public</strong><small>No code · anyone can join</small>
                    </button>
                    <button class="table-type" type="button" data-visibility="private">
                        <span>🔒</span><strong>Private</strong><small>Visible · 6-digit code required</small>
                    </button>
                </div>

                <div class="settings-list">
                    <div class="setting-row">
                        <div class="setting-icon">🪙</div>
                        <div class="setting-copy"><strong>Bet</strong><small>Coins from each player</small></div>
                        <div class="stepper" data-setting="entryCoins">
                            <button type="button" data-direction="-1" aria-label="Decrease bet">−</button>
                            <output id="entryCoinsValue">250</output>
                            <button type="button" data-direction="1" aria-label="Increase bet">＋</button>
                        </div>
                    </div>

                    <div class="setting-row">
                        <div class="setting-icon">⏱</div>
                        <div class="setting-copy"><strong>Duration</strong><small>Clock for each player</small></div>
                        <div class="stepper" data-setting="baseMinutes">
                            <button type="button" data-direction="-1" aria-label="Decrease duration">−</button>
                            <output id="baseMinutesValue">10 min</output>
                            <button type="button" data-direction="1" aria-label="Increase duration">＋</button>
                        </div>
                    </div>

                    <div class="setting-row">
                        <div class="setting-icon">⌛</div>
                        <div class="setting-copy"><strong>Move time</strong><small>Maximum time for one move</small></div>
                        <div class="stepper" data-setting="moveTimeSeconds">
                            <button type="button" data-direction="-1" aria-label="Decrease move time">−</button>
                            <output id="moveTimeSecondsValue">90 sec</output>
                            <button type="button" data-direction="1" aria-label="Increase move time">＋</button>
                        </div>
                    </div>

                    <div class="setting-row">
                        <div class="setting-icon">⏳</div>
                        <div class="setting-copy"><strong>Progressive</strong><small>Increment after every move</small></div>
                        <div class="stepper" data-setting="incrementSeconds">
                            <button type="button" data-direction="-1" aria-label="Decrease progressive time">−</button>
                            <output id="incrementSecondsValue">0 sec</output>
                            <button type="button" data-direction="1" aria-label="Increase progressive time">＋</button>
                        </div>
                    </div>
                </div>

                <div class="default-options" aria-label="Table permissions">
                    <label class="permission-toggle">
                        <span><b>💬 Allow chat</b><small>Players can chat during the match</small></span>
                        <input id="allowChat" type="checkbox" checked>
                        <i aria-hidden="true"></i>
                    </label>
                    <label class="permission-toggle">
                        <span><b>👁 Allow visitors</b><small>Spectators can watch the match</small></span>
                        <input id="allowVisitors" type="checkbox" checked>
                        <i aria-hidden="true"></i>
                    </label>
                </div>

                <button class="primary-action" id="chooseLobbyButton" type="button">Choose lobby</button>
            </div>

            <div class="friend-panel" id="enterPanel" role="tabpanel" aria-labelledby="enterTab" hidden>
                <div class="enter-table-hero">
                    <span>🔐</span>
                    <h1>Enter private table</h1>
                    <p>Type the 6-digit code shared by your friend.</p>
                </div>
                <label class="code-label" for="globalTableCode">Table code</label>
                <input class="table-code-input" id="globalTableCode" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}" placeholder="000000">
                <button class="primary-action" id="enterTableButton" type="button">Enter table</button>
                <p class="panel-note">Public tables do not use a code. Open a lobby and tap Join.</p>
            </div>
        </section>

        <section class="friend-card lobby-picker" id="lobbyPicker" hidden>
            <div class="section-heading">
                <button class="mini-back" id="backToSettings" type="button">←</button>
                <div><h1>Choose lobby</h1><p>Your table will appear publicly inside this lobby.</p></div>
            </div>
            <div class="lobby-grid" id="lobbyGrid" aria-live="polite"></div>
        </section>

        <section class="friend-card active-lobby" id="activeLobby" hidden>
            <div class="section-heading lobby-heading">
                <button class="mini-back" id="leaveLobbyView" type="button">←</button>
                <div><h1 id="activeLobbyName">Lobby</h1><p id="activeLobbyMeta">Waiting tables</p></div>
                <button class="refresh-button" id="refreshLobbyButton" type="button" aria-label="Refresh lobby">↻</button>
            </div>

            <article class="owner-table" id="ownerTableCard" hidden>
                <div class="owner-table-head">
                    <span class="visibility-badge" id="ownerVisibilityBadge">PUBLIC</span>
                    <span class="waiting-pulse"><i></i> Waiting for opponent</span>
                </div>
                <div class="owner-table-main">
                    <div>
                        <h2 id="ownerTableTitle">Your table</h2>
                        <p id="ownerTableSettings"></p>
                    </div>
                    <div class="private-code-box" id="privateCodeBox" hidden>
                        <small>Table code</small><strong id="ownerTableCode">000000</strong>
                    </div>
                </div>
                <div class="owner-table-actions">
                    <button id="copyTableCode" type="button" hidden>Copy code</button>
                    <button id="inviteFriendButton" type="button">Invite friend</button>
                    <button class="danger-button" id="closeTableButton" type="button">Close table</button>
                </div>
            </article>

            <div class="tables-toolbar">
                <div><strong>Open tables</strong><small id="openTableCount">0 waiting</small></div>
                <label>Show
                    <select id="tableFilter">
                        <option value="all">All</option>
                        <option value="public">Public</option>
                        <option value="private">Private</option>
                    </select>
                </label>
            </div>
            <div class="table-list" id="tableList" aria-live="polite"></div>
        </section>
    </main>
</div>

<div class="friend-modal" id="privateJoinModal" hidden>
    <div class="modal-backdrop" data-dismiss="privateJoinModal"></div>
    <section class="friend-dialog" role="dialog" aria-modal="true" aria-labelledby="privateJoinTitle">
        <button class="dialog-close" type="button" data-dismiss="privateJoinModal">×</button>
        <div class="dialog-symbol">🔒</div>
        <h2 id="privateJoinTitle">Enter table code</h2>
        <p>This private table is visible to everyone, but only players with the code can join.</p>
        <input class="table-code-input" id="privateJoinCode" type="text" inputmode="numeric" maxlength="6" placeholder="000000">
        <button class="primary-action" id="privateJoinButton" type="button">Continue</button>
    </section>
</div>

<div class="friend-modal countdown-modal" id="countdownModal" hidden>
    <div class="modal-backdrop"></div>
    <section class="friend-dialog countdown-dialog" role="dialog" aria-modal="true" aria-labelledby="countdownTitle">
        <div class="versus-row">
            <div class="player-orb" id="countdownMeAvatar"><span>YOU</span></div>
            <div class="versus-mark">VS</div>
            <div class="player-orb" id="countdownOpponentAvatar"><span>OPP</span></div>
        </div>
        <h2 id="countdownTitle">Match starts in</h2>
        <div class="countdown-number" id="countdownNumber">5</div>
        <p id="countdownOpponent">Opponent</p>
        <small>Both players can go back before the timer finishes.</small>
        <div class="countdown-actions">
            <button id="countdownBackButton" type="button">← Back</button>
            <button class="danger-button" id="countdownRejectButton" type="button">Reject</button>
        </div>
    </section>
</div>

<div class="friend-modal" id="friendInviteModal" hidden>
    <div class="modal-backdrop" data-dismiss="friendInviteModal"></div>
    <section class="friend-dialog invite-dialog" role="dialog" aria-modal="true" aria-labelledby="friendInviteTitle">
        <button class="dialog-close" type="button" data-dismiss="friendInviteModal">×</button>
        <h2 id="friendInviteTitle">Invite in-game friend</h2>
        <p>Private table invitations automatically include the table code.</p>
        <div class="friend-list" id="friendList"></div>
    </section>
</div>

<div class="incoming-invites" id="incomingInvites" hidden aria-live="polite"></div>
<div class="friend-toast" id="friendToast" role="status" aria-live="polite"></div>

<script src="assets/js/visibility-presence.js?v=20260803-1"></script>
<script src="assets/js/player-session.js?v=20260803-3"></script>
<script src="assets/js/play-friend.js?v=20260803-3"></script>
</body>
</html>
