<div id="player-bar" class="player-bar" style="display:none">
    <div class="player-info">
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
