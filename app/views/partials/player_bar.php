<div id="player-bar" class="player-bar" style="display:none">
    <div class="player-left" id="player-info" role="button" tabindex="0" aria-haspopup="dialog" aria-label="Open now playing" style="cursor:pointer">
        <span id="player-art" class="player-art"></span>
        <div class="player-meta">
            <span id="player-title" class="player-title"></span>
            <span id="player-artist" class="player-artist"></span>
        </div>
    </div>
    <div class="player-center">
        <div class="player-controls">
            <button id="btn-shuffle" class="player-btn" title="Shuffle">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="16 3 21 3 21 8"/><line x1="4" y1="20" x2="21" y2="3"/><polyline points="21 16 21 21 16 21"/><line x1="15" y1="15" x2="21" y2="21"/><line x1="4" y1="4" x2="9" y2="9"/></svg>
            </button>
            <button id="btn-prev" class="player-btn" title="Previous">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M19 5v14l-11-7z"/><rect x="4" y="5" width="2.5" height="14" rx="1"/></svg>
            </button>
            <button id="btn-play" class="player-btn-play" title="Play/Pause">
                <svg id="play-icon" width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><polygon points="6,3 20,12 6,21"/></svg>
                <svg id="pause-icon" width="22" height="22" viewBox="0 0 24 24" fill="currentColor" style="display:none"><rect x="5" y="3" width="5" height="18" rx="1"/><rect x="14" y="3" width="5" height="18" rx="1"/></svg>
            </button>
            <button id="btn-next" class="player-btn" title="Next">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M5 5v14l11-7z"/><rect x="17.5" y="5" width="2.5" height="14" rx="1"/></svg>
            </button>
            <button id="btn-repeat" class="player-btn" title="Repeat">
                <svg class="repeat-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.15" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 2.5 21 6l-4 3.5"/><path d="M3 11V9a3 3 0 0 1 3-3h15"/><path d="m7 21.5-4-3.5 4-3.5"/><path d="M21 13v2a3 3 0 0 1-3 3H3"/></svg>
                <span class="repeat-one-badge" aria-hidden="true">1</span>
            </button>
            <button id="btn-radio" class="player-btn" title="Radio mode">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="3"/><path d="M12 3v3m0 12v3M3 12h3m12 0h3"/></svg>
            </button>
        </div>
        <div class="player-progress-wrap">
            <span id="player-current" class="player-time">0:00</span>
            <div id="player-progress" class="player-progress" role="slider" tabindex="0" aria-label="Playback position" aria-valuemin="0" aria-valuemax="0" aria-valuenow="0">
                <span class="player-buffered" data-buffered aria-hidden="true"></span>
                <div id="player-progress-filled" class="player-progress-filled"></div>
                <span class="player-buffer-rail" aria-hidden="true"></span>
                <div id="player-progress-thumb" class="player-progress-thumb"></div>
            </div>
            <span id="player-duration" class="player-time">0:00</span>
        </div>
    </div>
    <div class="player-right">
        <button id="btn-speed" class="player-btn player-speed-btn" title="Speed">1x</button>
        <button id="btn-queue" class="player-btn" title="Queue" aria-label="Queue" aria-expanded="false" aria-controls="queue-panel">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>
        </button>
        <div class="player-volume-wrap">
            <button id="btn-volume" class="player-btn" title="Volume">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/><path d="M19.07 4.93a10 10 0 0 1 0 14.14M15.54 8.46a5 5 0 0 1 0 7.07"/></svg>
            </button>
            <div id="player-volume-slider" class="player-volume-slider" role="slider" tabindex="0" aria-label="Volume" aria-valuemin="0" aria-valuemax="100" aria-valuenow="100">
                <div id="player-volume-filled" class="player-volume-filled"></div>
            </div>
        </div>
    </div>
    <span class="player-mini-progress" aria-hidden="true">
        <span class="player-buffered" data-buffered></span>
        <span class="player-mini-played" id="player-mini-played"></span>
        <span class="player-buffer-rail player-buffer-mobile"></span>
    </span>
    <span id="player-buffer-status" class="player-buffer-status" role="status"></span>
    <?php // Soft navigation keeps the live deck. A second media element retains the parsed document.
    if (($_SERVER['HTTP_X_VIBEBOX_NAVIGATION'] ?? '') !== '1'): ?>
    <audio id="player-audio" preload="none" data-player-scope="<?= (int) ($_SESSION['user_id'] ?? 0) ?: '' ?>"></audio>
    <?php endif; ?>
</div>

<div id="queue-panel" class="queue-panel" style="display:none">
    <div class="queue-header">
        <span>Queue</span>
        <button id="btn-queue-close" class="player-btn" aria-label="Close queue"><svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M18 6 6 18"/><path d="M6 6l12 12"/></svg></button>
    </div>
    <div id="queue-list" class="queue-list vb-queue" data-queue-surface></div>
</div>

<template id="vb-floating-template">
    <section class="vb-float" aria-label="Floating player">
        <header class="vb-float-heading">
            <span>Vibebox</span>
            <button type="button" data-float-action="open" aria-label="Open Now Playing" title="Open Now Playing"><svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 3H5a2 2 0 0 0-2 2v3m13-5h3a2 2 0 0 1 2 2v3M3 16v3a2 2 0 0 0 2 2h3m13-5v3a2 2 0 0 1-2 2h-3"/></svg></button>
            <button type="button" data-float-action="close" aria-label="Close floating player" title="Close floating player"><svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg></button>
        </header>
        <div class="vb-float-track"><span class="vb-float-art"><img alt="" hidden><span data-float-initial></span></span><div><strong data-float-title></strong><span data-float-artist></span></div></div>
        <div class="vb-float-progress">
            <span data-float-time>0:00 / 0:00</span>
            <div class="vb-float-rail"><span data-float-buffer aria-hidden="true"></span><input type="range" aria-label="Playback position" min="0" max="0" step="0.1" value="0"></div>
        </div>
        <div class="vb-float-controls">
            <button type="button" data-float-action="prev" aria-label="Previous" title="Previous"><svg class="ui-icon ui-icon-fill" viewBox="0 0 24 24" aria-hidden="true"><path d="M19 5v14l-11-7z"/><rect x="4" y="5" width="2.5" height="14" rx="1"/></svg></button>
            <button type="button" data-float-action="toggle" aria-label="Play" title="Play/Pause"><svg class="ui-icon ui-icon-fill" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg></button>
            <button type="button" data-float-action="next" aria-label="Next" title="Next"><svg class="ui-icon ui-icon-fill" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 5v14l11-7z"/><rect x="17.5" y="5" width="2.5" height="14" rx="1"/></svg></button>
        </div>
    </section>
</template>

<div id="now-playing" class="now-playing-overlay" role="dialog" aria-modal="true" aria-labelledby="np-heading" style="display:none">
    <div class="np-backdrop" id="np-backdrop"></div>
    <div id="np-motion-stage" class="np-motion-stage" aria-hidden="true" hidden></div>
    <div class="np-content">
        <button type="button" id="np-drag-handle" aria-label="Close Now Playing"><span aria-hidden="true"></span></button>
        <div class="np-top">
            <button id="np-close" class="player-btn np-close-btn" aria-label="Close now playing"><svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M18 6 6 18"/><path d="M6 6l12 12"/></svg></button>
            <span class="np-now-label" id="np-heading">Now Playing</span>
            <select id="np-focus-mode" aria-label="Now Playing focus">
                <option value="artwork">Artwork Focus</option><option value="lyrics">Lyrics Focus</option><option value="visualizer">Visualizer Focus</option>
            </select>
            <button type="button" id="np-floating" class="player-btn" title="Floating player" aria-label="Floating player">
                <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="2"/><rect x="12" y="11" width="7" height="5" rx="1"/></svg>
            </button>
            <button type="button" id="np-motion-fullscreen" class="player-btn" title="Immersive fullscreen" aria-label="Immersive fullscreen" aria-pressed="false">
                <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 3H5a2 2 0 0 0-2 2v3m13-5h3a2 2 0 0 1 2 2v3M3 16v3a2 2 0 0 0 2 2h3m13-5v3a2 2 0 0 1-2 2h-3"/></svg>
            </button>
            <button type="button" id="np-settings-toggle" class="player-btn" title="Playback settings" aria-label="Playback settings" aria-expanded="false" aria-controls="np-settings">
                <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h7m4 0h5M4 17h4m4 0h8"/><circle cx="13" cy="7" r="2"/><circle cx="10" cy="17" r="2"/></svg>
            </button>
            <div id="np-settings" class="np-settings" hidden>
                <label><input type="checkbox" data-player-setting="ambient"> Dynamic ambient color</label>
                <label><input type="checkbox" data-player-setting="lyricsFollow"> Auto-scroll lyrics</label>
                <label><input type="checkbox" data-player-setting="buffered"> Buffered progress</label>
                <label><input type="checkbox" id="np-gestures"> Touch gestures</label>
                <label><input type="checkbox" id="np-autoplay"> Autoplay recommendations</label>
                <label for="np-sleep">Sleep timer</label>
                <select id="np-sleep">
                    <option value="off">Off</option>
                    <option value="5">5 minutes</option><option value="10">10 minutes</option>
                    <option value="15">15 minutes</option><option value="30">30 minutes</option>
                    <option value="45">45 minutes</option><option value="60">60 minutes</option>
                    <option value="track">End of current track</option>
                </select>
                <div class="np-sleep-state" id="np-sleep-state" hidden>
                    <span id="np-sleep-remaining"></span>
                    <button type="button" id="np-sleep-cancel" class="player-btn" title="Cancel sleep timer" aria-label="Cancel sleep timer"><svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></button>
                </div>
                <details class="np-audio-settings">
                    <summary>Audio</summary>
                    <?php if (function_exists('signatureIcon')): ?><div class="signature-audio-label"><?= signatureIcon('audio-features') ?> Audio Features</div><?php endif; ?>
                    <label for="np-normalization">Loudness normalization</label>
                    <select id="np-normalization">
                        <option value="off">Off</option><option value="quiet">Quiet (-18 LUFS)</option>
                        <option value="normal">Normal (-14 LUFS)</option><option value="loud">Loud (-11 LUFS)</option>
                    </select>
                    <label for="np-normalization-scope">Normalization mode</label>
                    <select id="np-normalization-scope"><option>Track</option><option disabled>Album (unavailable)</option></select>
                    <div id="np-normalization-status" role="status"></div>
                    <dl class="np-quality-info" id="np-quality-info" hidden></dl>
                    <label><input type="checkbox" id="np-preload"> Smart preloading</label>
                    <label><input type="checkbox" id="np-gapless"> Gapless playback</label>
                    <label for="np-crossfade">Crossfade</label>
                    <select id="np-crossfade">
                        <option value="0">Off</option>
                        <?php for ($s = 1; $s <= 12; $s++): ?>
                            <option value="<?= $s ?>"><?= $s ?> s</option>
                        <?php endfor; ?>
                    </select>
                    <label><input type="checkbox" id="np-eq"> Equalizer</label>
                    <div id="np-eq-controls" hidden>
                        <label for="np-eq-preset">Preset</label>
                        <select id="np-eq-preset"></select>
                        <div id="np-eq-bands"></div>
                    </div>
                    <div id="np-eq-status" role="status"></div>
                </details>
                <details class="np-audio-settings">
                    <summary>VibeMotion</summary>
                    <label for="np-motion-preset">Visual preset</label>
                    <select id="np-motion-preset">
                        <option value="off">Off</option>
                        <option value="ambient">Ambient Flow</option>
                        <option value="liquid">Liquid Wave</option>
                        <option value="spectrum">Mirrored Spectrum</option>
                        <option value="orb">Orb Pulse</option>
                    </select>
                    <div id="np-motion-controls" class="np-motion-controls" hidden>
                        <button type="button" id="np-motion-start" class="player-btn" aria-label="Start visualizer" title="Start visualizer" hidden><svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12h4l3-7 4 14 3-7h4"/></svg></button>
                        <label for="np-motion-quality">Graphics quality</label>
                        <select id="np-motion-quality"><option value="auto">Auto</option><option value="high">High</option><option value="balanced">Balanced</option><option value="battery">Battery Saver</option></select>
                        <label for="np-motion-intensity">Effect intensity</label>
                        <input id="np-motion-intensity" type="range" min="20" max="100" step="5">
                        <label for="np-motion-smoothing">Motion smoothing</label>
                        <input id="np-motion-smoothing" type="range" min="0" max="100" step="5">
                        <label><input type="checkbox" id="np-motion-color"> Use album colors</label>
                        <label><input type="checkbox" id="np-motion-pause"> Pause with audio</label>
                    </div>
                    <div id="np-motion-status" class="np-motion-status" role="status"></div>
                </details>
            </div>
        </div>
        <div class="np-body">
            <div class="np-art-section">
                <div class="np-art-wrap" id="np-art-wrap">
                    <span id="np-motion-halo" class="np-motion-halo" aria-hidden="true" hidden></span>
                    <span id="np-art" class="np-art">?</span>
                </div>
            </div>
            <div class="np-info-section">
                <div class="np-title" id="np-title">—</div>
                <a class="np-artist" id="np-artist">—</a>
                <button type="button" id="np-discover-similar" class="discover-np-link" title="Similar Tracks">
                    <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="6" cy="12" r="2"/><circle cx="18" cy="6" r="2"/><circle cx="18" cy="18" r="2"/><path d="m8 11 8-4m-8 6 8 4"/></svg>
                    Similar Tracks
                </button>
                <div class="np-progress-wrap">
                    <span id="np-current" class="np-time">0:00</span>
                    <div id="np-progress" class="np-progress" role="slider" tabindex="0" aria-label="Playback position" aria-valuemin="0" aria-valuemax="0" aria-valuenow="0">
                        <span class="player-buffered" data-buffered aria-hidden="true"></span>
                        <div id="np-progress-filled" class="np-progress-filled"></div>
                        <span class="player-buffer-rail" aria-hidden="true"></span>
                    </div>
                    <span id="np-duration" class="np-time">0:00</span>
                    <span id="np-buffer-status" class="player-buffer-status" role="status"></span>
                </div>
                <div class="np-controls">
                    <button id="np-shuffle" class="player-btn" title="Shuffle">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="16 3 21 3 21 8"/><line x1="4" y1="20" x2="21" y2="3"/><polyline points="21 16 21 21 16 21"/><line x1="15" y1="15" x2="21" y2="21"/><line x1="4" y1="4" x2="9" y2="9"/></svg>
                    </button>
                    <button id="np-prev" class="player-btn np-btn-lg" title="Previous">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor"><path d="M19 5v14l-11-7z"/><rect x="4" y="5" width="2.5" height="14" rx="1"/></svg>
                    </button>
                    <button id="np-play" class="np-play-btn" title="Play/Pause"><svg class="ui-icon ui-icon-fill" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg></button>
                    <button id="np-next" class="player-btn np-btn-lg" title="Next">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor"><path d="M5 5v14l11-7z"/><rect x="17.5" y="5" width="2.5" height="14" rx="1"/></svg>
                    </button>
                    <button id="np-repeat" class="player-btn" title="Repeat">
                        <svg class="repeat-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.15" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 2.5 21 6l-4 3.5"/><path d="M3 11V9a3 3 0 0 1 3-3h15"/><path d="m7 21.5-4-3.5 4-3.5"/><path d="M21 13v2a3 3 0 0 1-3 3H3"/></svg>
                        <span class="repeat-one-badge" aria-hidden="true">1</span>
                    </button>
                    <button id="np-speed" class="player-btn player-speed-btn" title="Speed">1x</button>
                    <button id="np-lyrics-btn" class="player-btn" title="Lyrics" aria-label="Lyrics" aria-expanded="false" aria-controls="np-lyrics-section"><svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M8 13h8"/><path d="M8 17h6"/></svg></button>
                </div>
                <div id="np-lyrics-section" class="np-lyrics-section" hidden>
                    <button type="button" id="np-lyrics-follow" class="player-btn" title="Go to current line" aria-label="Go to current line" hidden><svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="7"/><circle cx="12" cy="12" r="2"/><path d="M12 2v3m0 14v3M2 12h3m14 0h3"/></svg></button>
                    <div id="np-lyrics-content" class="np-lyrics-content" tabindex="0" role="region" aria-label="Song lyrics">No lyrics available.</div>
                </div>
                <div class="np-volume-wrap">
                    <button id="np-volume" class="player-btn" title="Volume">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/><path d="M19.07 4.93a10 10 0 0 1 0 14.14M15.54 8.46a5 5 0 0 1 0 7.07"/></svg>
                    </button>
                    <div id="np-volume-slider" class="np-volume-slider" role="slider" tabindex="0" aria-label="Volume" aria-valuemin="0" aria-valuemax="100" aria-valuenow="100">
                        <div id="np-volume-filled" class="np-volume-filled"></div>
                    </div>
                </div>
            </div>
            <div class="np-queue-section">
                <button type="button" id="np-queue-toggle" class="np-queue-header" aria-expanded="true" aria-controls="np-queue-list">
                    <span>Queue</span>
                    <span id="np-queue-count" class="np-queue-count">0 songs</span>
                    <svg class="ui-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                </button>
                <div id="np-queue-list" class="np-queue-list vb-queue" data-queue-surface></div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="confirmModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-sm modal-dialog-centered">
        <div class="modal-content" style="background:var(--bg-card)">
            <div class="modal-header border-0 pb-0">
                <h6 class="modal-title" id="confirmTitle" style="color:var(--text)">Confirm</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="confirmBody" style="font-size:0.9rem;color:var(--text-muted)"></div>
            <div class="modal-footer border-0">
                <button type="button" class="btn-cancel" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" id="confirmBtn">Confirm</button>
            </div>
        </div>
    </div>
</div>
