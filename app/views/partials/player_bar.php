<div id="player-bar" class="player-bar" style="display:none">
    <div class="player-info" id="player-info" style="cursor:pointer">
        <span id="player-art" class="player-art"></span>
        <div class="player-meta">
            <span id="player-title" class="player-title"></span>
            <span id="player-artist" class="player-artist"></span>
        </div>
    </div>
    <div class="player-center">
        <div class="player-controls">
            <button id="btn-shuffle" class="player-btn" title="Shuffle">🔀</button>
            <button id="btn-prev" class="player-btn" title="Previous">⏮</button>
            <button id="btn-play" class="player-btn player-btn-play" title="Play/Pause">▶</button>
            <button id="btn-next" class="player-btn" title="Next">⏭</button>
            <button id="btn-repeat" class="player-btn" title="Repeat">🔁</button>
            <button id="btn-radio" class="player-btn" title="Radio mode (auto-play similar songs)">📻</button>
        </div>
        <div class="player-progress-wrap">
            <span id="player-current" class="player-time">0:00</span>
            <div id="player-progress" class="player-progress">
                <div id="player-progress-filled" class="player-progress-filled"></div>
            </div>
            <span id="player-duration" class="player-time">0:00</span>
        </div>
    </div>
    <div class="player-right">
        <button id="btn-speed" class="player-btn" title="Playback speed">1x</button>
        <button id="btn-queue" class="player-btn" title="Queue">☰</button>
        <div class="player-volume-wrap">
            <button id="btn-volume" class="player-btn" title="Volume">🔊</button>
            <div id="player-volume-slider" class="player-volume-slider">
                <div id="player-volume-filled" class="player-volume-filled"></div>
            </div>
        </div>
    </div>
    <audio id="player-audio" preload="none"></audio>
</div>

<div id="queue-panel" class="queue-panel" style="display:none">
    <div class="queue-header">
        <span>Queue</span>
        <button id="btn-queue-close" class="player-btn">✕</button>
    </div>
    <div id="queue-list" class="queue-list"></div>
</div>

<template id="queue-item-template">
    <div class="queue-item">
        <span class="queue-item-title"></span>
        <span class="queue-item-artist"></span>
        <button class="queue-item-remove player-btn">✕</button>
    </div>
</template>

<div id="now-playing" class="now-playing-overlay" style="display:none">
    <div class="np-backdrop" id="np-backdrop"></div>
    <div class="np-content">
        <div class="np-top">
            <button id="np-close" class="player-btn np-close-btn">✕</button>
            <span class="np-now-label">Now Playing</span>
        </div>

        <div class="np-body">
            <div class="np-art-section">
                <div class="np-art-wrap" id="np-art-wrap">
                    <span id="np-art" class="np-art">?</span>
                </div>
            </div>

            <div class="np-info-section">
                <div class="np-title" id="np-title">—</div>
                <div class="np-artist" id="np-artist">—</div>

                <div class="np-progress-wrap">
                    <span id="np-current" class="np-time">0:00</span>
                    <div id="np-progress" class="np-progress">
                        <div id="np-progress-filled" class="np-progress-filled"></div>
                    </div>
                    <span id="np-duration" class="np-time">0:00</span>
                </div>

                <div class="np-controls">
                    <button id="np-shuffle" class="player-btn" title="Shuffle">🔀</button>
                    <button id="np-prev" class="player-btn np-btn-lg" title="Previous">⏮</button>
                    <button id="np-play" class="player-btn np-play-btn" title="Play/Pause">▶</button>
                    <button id="np-next" class="player-btn np-btn-lg" title="Next">⏭</button>
                    <button id="np-repeat" class="player-btn" title="Repeat">🔁</button>
                    <button id="np-speed" class="player-btn" title="Playback speed">1x</button>
                    <button id="np-lyrics-btn" class="player-btn" title="Lyrics">📄</button>
                </div>

                <div id="np-lyrics-section" class="np-lyrics-section" style="display:none">
                    <div id="np-lyrics-content" class="np-lyrics-content">No lyrics available.</div>
                </div>

                <div class="np-volume-wrap">
                    <button id="np-volume" class="player-btn" title="Volume">🔊</button>
                    <div id="np-volume-slider" class="np-volume-slider">
                        <div id="np-volume-filled" class="np-volume-filled"></div>
                    </div>
                </div>
            </div>

            <div class="np-queue-section">
                <div class="np-queue-header">
                    <span>Queue</span>
                    <span id="np-queue-count" class="np-queue-count">0 songs</span>
                </div>
                <div id="np-queue-list" class="np-queue-list"></div>
            </div>
        </div>
    </div>
</div>

<!-- Confirm modal -->
<div class="modal fade" id="confirmModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-sm modal-dialog-centered">
        <div class="modal-content" style="background:var(--bg-card)">
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title" id="confirmTitle">Confirm</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="confirmBody" style="font-size:0.9rem;color:var(--text-muted)"></div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-secondary" style="background:#2d1f4e;border-color:#2d1f4e" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" id="confirmBtn">Confirm</button>
            </div>
        </div>
    </div>
</div>
