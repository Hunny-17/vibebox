<?php require __DIR__ . '/../partials/head.php'; ?>
<body>
<div class="app-layout">
    <?php $active = 'songs'; require __DIR__ . '/../partials/sidebar.php'; ?>
    <main class="main-content">
        <div id="toast-container" aria-live="polite">
            <?php if (!empty($error)): ?>
                <div class="toast-msg toast-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
        </div>

        <section class="upload-page" aria-labelledby="upload-page-title">
            <header class="upload-page-header">
                <div>
                    <a href="<?= BASE_URL ?>/songs" class="back upload-back">&larr; Back to Songs</a>
                    <h1 id="upload-page-title">Upload Songs</h1>
                    <p>Prepare song details before publishing them to the library.</p>
                </div>
                <span class="upload-admin-badge">Admin workspace</span>
            </header>

            <div class="upload-mode-tabs" role="tablist" aria-label="Upload mode">
                <button type="button" class="upload-mode-tab active" id="batch-tab" role="tab" aria-selected="true" aria-controls="batch-panel" data-upload-mode="batch">
                    Multiple songs
                </button>
                <button type="button" class="upload-mode-tab" id="single-tab" role="tab" aria-selected="false" aria-controls="single-panel" data-upload-mode="single" tabindex="-1">
                    Single song
                </button>
            </div>

            <div id="batch-panel" class="upload-mode-panel" role="tabpanel" aria-labelledby="batch-tab">
                <div id="drop-zone" class="drop-zone upload-drop-zone" role="button" tabindex="0" aria-controls="file-list">
                    <div class="drop-zone-content">
                        <div class="drop-zone-icon" aria-hidden="true">
                            <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                        </div>
                        <strong class="drop-zone-text">Drop audio files here</strong>
                        <span class="drop-zone-hint">MP3 or WAV, up to <?= htmlspecialchars($uploadMaxLabel ?? '50 MB') ?> per file</span>
                        <input type="file" id="file-input" accept=".mp3,.wav,audio/mpeg,audio/wav" multiple class="file-input-hidden">
                        <label for="file-input" class="btn btn-primary upload-select-button">Select files</label>
                    </div>
                </div>

                <section id="file-list" class="upload-queue" hidden aria-labelledby="queue-title">
                    <div class="upload-batch-settings">
                        <div class="upload-settings-copy">
                            <h2>Apply to all</h2>
                            <p>Album and cover are shared by every song in this batch.</p>
                        </div>
                        <div class="upload-setting-field">
                            <label for="batch-album" class="form-label">Album</label>
                            <select id="batch-album" class="form-select">
                                <option value="">No album</option>
                                <?php foreach ($albums as $album): ?>
                                    <option value="<?= (int) $album['id'] ?>"><?= htmlspecialchars($album['title']) ?> - <?= htmlspecialchars($album['artist']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="upload-setting-field">
                            <label for="batch-mood" class="form-label">Mood</label>
                            <select id="batch-mood" class="form-select"><option value="">No mood</option><?php foreach (['happy', 'sad', 'chill', 'energetic', 'focus'] as $mood): ?><option value="<?= $mood ?>"><?= ucfirst($mood) ?></option><?php endforeach; ?></select>
                        </div>
                        <div class="upload-setting-field">
                            <label for="batch-genre" class="form-label">Genre</label>
                            <input id="batch-genre" type="text" class="form-control" placeholder="e.g. Pop">
                        </div>
                        <div class="upload-cover-setting">
                            <div id="batch-cover-preview" class="upload-cover-preview" aria-hidden="true">
                                <span>Cover</span>
                            </div>
                            <div class="upload-cover-copy">
                                <span class="form-label">Cover art</span>
                                <span id="batch-cover-name" class="upload-cover-name">No image selected</span>
                                <div class="upload-cover-actions">
                                    <label for="batch-cover" class="btn btn-outline-primary upload-cover-button">Choose</label>
                                    <button type="button" id="clear-batch-cover" class="upload-text-button" hidden>Remove</button>
                                </div>
                                <input type="file" id="batch-cover" accept="image/jpeg,image/png,image/webp,image/gif" class="file-input-hidden">
                            </div>
                        </div>
                    </div>

                    <div class="upload-queue-heading">
                        <div>
                            <h2 id="queue-title">Upload queue</h2>
                            <p id="queue-summary" aria-live="polite">0 songs</p>
                        </div>
                        <div class="upload-queue-tools">
                            <button type="button" id="retry-failed-btn" class="upload-text-button" disabled>Retry failed</button>
                            <button type="button" id="clear-completed-btn" class="upload-text-button" disabled>Clear completed</button>
                        </div>
                    </div>

                    <div class="upload-file-columns" aria-hidden="true">
                        <span>File</span><span>Title</span><span>Artist</span><span>Status</span><span>Actions</span>
                    </div>
                    <div id="file-queue-body" class="upload-file-list"></div>

                    <div id="batch-progress" class="upload-overall-progress" hidden aria-live="polite">
                        <div class="upload-progress-copy">
                            <span id="batch-progress-label">Uploading batch</span>
                            <span id="batch-progress-value">0%</span>
                        </div>
                        <div class="upload-progress-track" role="progressbar" aria-label="Batch upload progress" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0">
                            <span id="batch-progress-fill"></span>
                        </div>
                    </div>

                    <div class="upload-queue-footer">
                        <span id="upload-validation-message" class="upload-validation-message" role="alert"></span>
                        <button type="button" id="cancel-batch-btn" class="btn btn-outline-danger upload-cancel-action" hidden>Cancel upload</button>
                        <button type="button" id="upload-all-btn" class="btn btn-primary upload-primary-action">Upload songs</button>
                    </div>
                </section>
                <section id="batch-result" class="upload-result-panel" hidden aria-live="polite">
                    <div><span class="upload-result-mark" aria-hidden="true">&#10003;</span><div><h2>Batch finished</h2><p id="batch-result-copy"></p></div></div>
                    <div class="upload-result-actions"><a href="<?= BASE_URL ?>/admin/songs" class="btn btn-primary">Open catalog manager</a><button type="button" id="upload-more-btn" class="btn btn-outline-primary">Upload more</button></div>
                </section>
            </div>

            <div id="single-panel" class="upload-mode-panel" role="tabpanel" aria-labelledby="single-tab" hidden>
                <div class="upload-single-workspace">
                <form method="POST" action="<?= BASE_URL ?>/songs/upload-ajax" enctype="multipart/form-data" id="single-upload-form" class="upload-single-form">
                    <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                    <input type="hidden" name="duration" id="single-duration" value="">
                    <div class="upload-single-heading">
                        <h2>Song details</h2>
                        <p>Fields marked required must be completed.</p>
                    </div>
                    <div class="upload-form-grid">
                        <div class="upload-field">
                            <label for="title" class="form-label">Title</label>
                            <input type="text" id="title" name="title" class="form-control" autocomplete="off" required>
                        </div>
                        <div class="upload-field">
                            <label for="artist" class="form-label">Artist</label>
                            <input type="text" id="artist" name="artist" class="form-control" autocomplete="off" required>
                        </div>
                        <div class="upload-field upload-field-wide">
                            <label for="s-album_id" class="form-label">Album</label>
                            <select id="s-album_id" name="album_id" class="form-select">
                                <option value="">No album</option>
                                <?php foreach ($albums as $album): ?>
                                    <option value="<?= (int) $album['id'] ?>"><?= htmlspecialchars($album['title']) ?> - <?= htmlspecialchars($album['artist']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="upload-field">
                            <label for="s-mood" class="form-label">Mood <span>(optional)</span></label>
                            <select id="s-mood" name="mood" class="form-select"><option value="">No mood</option><?php foreach (['happy', 'sad', 'chill', 'energetic', 'focus'] as $mood): ?><option value="<?= $mood ?>"><?= ucfirst($mood) ?></option><?php endforeach; ?></select>
                        </div>
                        <div class="upload-field">
                            <label for="s-genre" class="form-label">Genre <span>(optional)</span></label>
                            <input id="s-genre" name="genre" type="text" class="form-control" placeholder="e.g. Pop, Rock, Jazz">
                        </div>
                        <div class="upload-field">
                            <label for="song_file" class="form-label">Audio file</label>
                            <input type="file" id="song_file" name="song_file" class="form-control" accept="audio/mpeg,audio/wav,.mp3,.wav" required>
                            <span class="upload-field-hint">MP3 or WAV, maximum <?= htmlspecialchars($uploadMaxLabel ?? '50 MB') ?></span>
                        </div>
                        <div class="upload-field">
                            <label for="s-cover" class="form-label">Cover art <span>(optional)</span></label>
                            <input type="file" id="s-cover" name="cover" class="form-control" accept="image/jpeg,image/png,image/webp,image/gif">
                            <span class="upload-field-hint">JPG, PNG, WebP or GIF</span>
                        </div>
                    </div>
                    <div id="single-progress" class="upload-single-progress" hidden aria-live="polite">
                        <span>Uploading song&hellip;</span>
                        <div class="upload-progress-track upload-progress-indeterminate"><span></span></div>
                    </div>
                    <div class="upload-single-actions">
                        <button type="button" class="btn btn-outline-danger upload-cancel-action" id="single-cancel-btn" hidden>Cancel upload</button>
                        <button type="submit" class="btn btn-primary upload-primary-action" id="single-upload-btn">
                            <span id="single-upload-spinner" class="spinner-border spinner-border-sm" role="status" hidden></span>
                            <span>Upload song</span>
                        </button>
                    </div>
                </form>
                <aside class="upload-live-preview" aria-labelledby="single-preview-title">
                    <div class="upload-single-heading"><h2 id="single-preview-title">Library preview</h2><p>How this song will read in the catalog.</p></div>
                    <div class="upload-preview-art" id="single-preview-art"><span id="single-preview-initials">VB</span></div>
                    <div class="upload-preview-copy"><strong id="single-preview-song">Untitled song</strong><span id="single-preview-artist">Artist name</span><small id="single-preview-meta">No album &middot; Duration pending</small></div>
                </aside>
                </div>
                <section id="single-result" class="upload-result-panel" hidden aria-live="polite">
                    <div><span class="upload-result-mark" aria-hidden="true">&#10003;</span><div><h2>Song published</h2><p id="single-result-copy"></p></div></div>
                    <div class="upload-result-actions"><a id="single-result-edit" href="<?= BASE_URL ?>/admin/songs" class="btn btn-primary">Edit metadata</a><a href="<?= BASE_URL ?>/admin/songs" class="btn btn-outline-primary">Open catalog</a></div>
                </section>
            </div>
        </section>
    </main>
</div>
<?php require __DIR__ . '/../partials/player_bar.php'; ?>
<script>
(function() {
    var token = <?= json_encode($_csrf_token, JSON_UNESCAPED_SLASHES) ?>;
    var uploadMaxBytes = <?= (int) ($uploadMaxBytes ?? 52428800) ?>;
    var uploadMaxLabel = <?= json_encode($uploadMaxLabel ?? '50 MB', JSON_UNESCAPED_SLASHES) ?>;
    var postMaxBytes = <?= (int) ($postMaxBytes ?? 0) ?>;
    var input = document.getElementById('file-input');
    var dropZone = document.getElementById('drop-zone');
    var fileListEl = document.getElementById('file-list');
    var queueBody = document.getElementById('file-queue-body');
    var queueSummary = document.getElementById('queue-summary');
    var uploadBtn = document.getElementById('upload-all-btn');
    var clearCompletedBtn = document.getElementById('clear-completed-btn');
    var retryFailedBtn = document.getElementById('retry-failed-btn');
    var cancelBatchBtn = document.getElementById('cancel-batch-btn');
    var validationMessage = document.getElementById('upload-validation-message');
    var batchAlbum = document.getElementById('batch-album');
    var batchMood = document.getElementById('batch-mood');
    var batchGenre = document.getElementById('batch-genre');
    var batchCoverInput = document.getElementById('batch-cover');
    var batchCoverPreview = document.getElementById('batch-cover-preview');
    var batchCoverName = document.getElementById('batch-cover-name');
    var clearBatchCover = document.getElementById('clear-batch-cover');
    var batchProgress = document.getElementById('batch-progress');
    var batchProgressFill = document.getElementById('batch-progress-fill');
    var batchProgressValue = document.getElementById('batch-progress-value');
    var batchProgressTrack = batchProgress.querySelector('[role="progressbar"]');
    var batchResult = document.getElementById('batch-result');
    var batchResultCopy = document.getElementById('batch-result-copy');
    var uploadMoreBtn = document.getElementById('upload-more-btn');
    var files = [];
    var nextFileId = 1;
    var batchCoverFile = null;
    var batchCoverUrl = '';
    var batchUploading = false;
    var batchRunId = 0;
    var activeRequests = new Set();
    var batchRequests = new Set();
    var singleUploading = false;

    document.querySelectorAll('[data-upload-mode]').forEach(function(tab) {
        tab.addEventListener('click', function() { setUploadMode(tab.getAttribute('data-upload-mode')); });
        tab.addEventListener('keydown', function(event) {
            if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;
            event.preventDefault();
            setUploadMode(tab.getAttribute('data-upload-mode') === 'batch' ? 'single' : 'batch', true);
        });
    });

    function setUploadMode(mode, focusTab) {
        document.querySelectorAll('[data-upload-mode]').forEach(function(tab) {
            var active = tab.getAttribute('data-upload-mode') === mode;
            tab.classList.toggle('active', active);
            tab.setAttribute('aria-selected', active ? 'true' : 'false');
            tab.tabIndex = active ? 0 : -1;
            if (active && focusTab) tab.focus();
        });
        document.getElementById('batch-panel').hidden = mode !== 'batch';
        document.getElementById('single-panel').hidden = mode !== 'single';
    }

    batchCoverInput.addEventListener('change', function() {
        setBatchCover(this.files && this.files[0] ? this.files[0] : null);
    });
    clearBatchCover.addEventListener('click', function() { setBatchCover(null); });

    function setBatchCover(file) {
        if (batchCoverUrl) URL.revokeObjectURL(batchCoverUrl);
        batchCoverFile = file;
        batchCoverUrl = file ? URL.createObjectURL(file) : '';
        batchCoverName.textContent = file ? file.name : 'No image selected';
        clearBatchCover.hidden = !file;
        batchCoverPreview.classList.toggle('has-image', !!file);
        batchCoverPreview.style.backgroundImage = file ? 'url("' + batchCoverUrl.replace(/"/g, '%22') + '")' : '';
        batchCoverPreview.innerHTML = file ? '' : '<span>Cover</span>';
        if (!file) batchCoverInput.value = '';
    }

    dropZone.addEventListener('click', function(event) {
        if (event.target.closest('label, button, input')) return;
        input.click();
    });
    dropZone.addEventListener('keydown', function(event) {
        if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            input.click();
        }
    });
    input.addEventListener('change', function() {
        if (input.files && input.files.length) addFiles(input.files);
        input.value = '';
    });
    dropZone.addEventListener('dragover', function(event) { event.preventDefault(); dropZone.classList.add('drag-over'); });
    dropZone.addEventListener('dragleave', function(event) { if (!dropZone.contains(event.relatedTarget)) dropZone.classList.remove('drag-over'); });
    dropZone.addEventListener('drop', function(event) {
        event.preventDefault();
        dropZone.classList.remove('drag-over');
        if (event.dataTransfer.files && event.dataTransfer.files.length) addFiles(event.dataTransfer.files);
    });

    function addFiles(incomingFiles) {
        Array.prototype.forEach.call(incomingFiles, function(file) {
            var ext = file.name.split('.').pop().toLowerCase();
            var duplicate = files.some(function(item) {
                return item.file.name === file.name && item.file.size === file.size && item.file.lastModified === file.lastModified;
            });
            if (duplicate) {
                showToast('Already in queue: ' + file.name, 'error');
                return;
            }
            if (ext !== 'mp3' && ext !== 'wav') {
                showToast('Skipped ' + file.name + ': only MP3 and WAV are allowed.', 'error');
                return;
            }
            if (file.size > uploadMaxBytes) {
                showToast('Skipped ' + file.name + ': file exceeds ' + uploadMaxLabel + '.', 'error');
                return;
            }
            var item = {
                id: nextFileId++,
                file: file,
                name: file.name,
                title: file.name.replace(/\.[^.]+$/, '').replace(/[_-]+/g, ' ').trim(),
                artist: '',
                duration: 0,
                progress: 0,
                status: 'pending',
                errorMsg: ''
            };
            files.push(item);
            hydrateDuration(item);
        });
        renderFiles();
    }

    function hydrateDuration(item) {
        readAudioDuration(item.file).then(function(seconds) {
            if (seconds > 0 && files.indexOf(item) !== -1) {
                item.duration = seconds;
                updateFileDetail(item);
            }
        });
    }

    queueBody.addEventListener('input', function(event) {
        var field = event.target.getAttribute('data-field');
        var item = findItem(Number(event.target.getAttribute('data-id')));
        if (!item || (field !== 'title' && field !== 'artist')) return;
        item[field] = event.target.value;
        event.target.classList.remove('is-invalid');
        validationMessage.textContent = '';
    });
    queueBody.addEventListener('click', function(event) {
        var button = event.target.closest('[data-queue-action]');
        if (!button) return;
        var item = findItem(Number(button.getAttribute('data-id')));
        if (!item) return;
        var action = button.getAttribute('data-queue-action');
        if (action === 'remove' && item.status !== 'uploading') {
            files = files.filter(function(file) { return file.id !== item.id; });
        }
        if (action === 'retry' && item.status === 'error') {
            item.status = 'pending';
            item.progress = 0;
            item.errorMsg = '';
        }
        renderFiles();
    });
    clearCompletedBtn.addEventListener('click', function() {
        if (batchUploading) return;
        files = files.filter(function(item) { return item.status !== 'done'; });
        renderFiles();
    });
    retryFailedBtn.addEventListener('click', function() {
        if (batchUploading) return;
        files.forEach(function(item) {
            if (item.status === 'error') { item.status = 'pending'; item.progress = 0; item.errorMsg = ''; }
        });
        renderFiles();
        var firstPending = queueBody.querySelector('.status-pending input');
        if (firstPending) firstPending.focus();
    });
    cancelBatchBtn.addEventListener('click', function() {
        if (!batchUploading) return;
        batchRunId++;
        batchUploading = false;
        batchRequests.forEach(function(request) { request.abort(); });
        files.forEach(function(item) {
            if (item.status === 'uploading') { item.status = 'pending'; item.progress = 0; item.errorMsg = ''; }
        });
        batchProgress.hidden = true;
        setOverallProgress(0);
        renderFiles();
        showToast('Upload cancelled. Your queue is still available.', 'error');
    });
    uploadMoreBtn.addEventListener('click', function() {
        files = files.filter(function(item) { return item.status !== 'done'; });
        batchResult.hidden = true;
        renderFiles();
        dropZone.focus();
    });

    function findItem(id) {
        return files.find(function(item) { return item.id === id; });
    }

    function renderFiles() {
        fileListEl.hidden = files.length === 0;
        if (files.length === 0) {
            batchProgress.hidden = true;
            setOverallProgress(0);
        }
        queueBody.innerHTML = '';
        files.forEach(function(item) {
            var disabled = item.status === 'uploading' || item.status === 'done';
            var statusLabel = item.status === 'uploading' ? 'Uploading' : item.status === 'done' ? 'Complete' : item.status === 'error' ? 'Failed' : 'Ready';
            var detail = item.status === 'error' ? item.errorMsg : (item.duration ? formatDuration(item.duration) : formatFileSize(item.file.size));
            var row = document.createElement('article');
            row.className = 'upload-file-item status-' + item.status;
            row.setAttribute('data-file-id', item.id);
            row.innerHTML =
                '<div class="upload-file-identity" data-label="File"><span class="upload-file-type">' + escapeHtml(item.name.split('.').pop().toUpperCase()) + '</span><span><strong title="' + escapeAttr(item.name) + '">' + escapeHtml(item.name) + '</strong><small>' + escapeHtml(formatFileSize(item.file.size)) + '</small></span></div>' +
                '<div class="upload-file-field" data-label="Title"><label class="upload-mobile-label" for="queue-title-' + item.id + '">Title</label><input id="queue-title-' + item.id + '" class="form-control" data-id="' + item.id + '" data-field="title" value="' + escapeAttr(item.title) + '" ' + (disabled ? 'disabled' : '') + '></div>' +
                '<div class="upload-file-field" data-label="Artist"><label class="upload-mobile-label" for="queue-artist-' + item.id + '">Artist</label><input id="queue-artist-' + item.id + '" class="form-control" data-id="' + item.id + '" data-field="artist" value="' + escapeAttr(item.artist) + '" placeholder="Required" ' + (disabled ? 'disabled' : '') + '></div>' +
                '<div class="upload-file-status" data-label="Status"><span class="upload-status-chip">' + statusLabel + '</span><small title="' + escapeAttr(detail) + '">' + escapeHtml(detail) + '</small><div class="upload-file-progress" aria-hidden="true"><span style="width:' + Math.round(item.progress) + '%"></span></div></div>' +
                '<div class="upload-file-actions" data-label="Actions">' +
                    (item.status === 'done' && item.result ? '<a class="upload-icon-button" href="' + BASE_URL + '/admin/songs/edit?id=' + encodeURIComponent(item.result.id) + '" aria-label="Edit ' + escapeAttr(item.title) + '" title="Edit">Edit</a>' : '') +
                    (item.status === 'error' ? '<button type="button" class="upload-icon-button" data-queue-action="retry" data-id="' + item.id + '" aria-label="Retry ' + escapeAttr(item.name) + '" title="Retry">&#8635;</button>' : '') +
                    '<button type="button" class="upload-icon-button upload-remove-button" data-queue-action="remove" data-id="' + item.id + '" aria-label="Remove ' + escapeAttr(item.name) + '" title="Remove" ' + (item.status === 'uploading' ? 'disabled' : '') + '>&times;</button>' +
                '</div>';
            queueBody.appendChild(row);
        });
        updateQueueSummary();
    }

    function updateQueueSummary() {
        var done = files.filter(function(item) { return item.status === 'done'; }).length;
        var failed = files.filter(function(item) { return item.status === 'error'; }).length;
        var ready = files.filter(function(item) { return item.status === 'pending'; }).length;
        var parts = [files.length + (files.length === 1 ? ' song' : ' songs')];
        if (done) parts.push(done + ' complete');
        if (failed) parts.push(failed + ' failed');
        queueSummary.textContent = parts.join(' \u00b7 ');
        clearCompletedBtn.disabled = batchUploading || done === 0;
        retryFailedBtn.disabled = batchUploading || failed === 0;
        cancelBatchBtn.hidden = !batchUploading;
        uploadBtn.disabled = batchUploading || ready === 0;
        uploadBtn.textContent = batchUploading ? 'Uploading...' : (ready ? 'Upload ' + ready + (ready === 1 ? ' song' : ' songs') : 'Nothing to upload');
    }

    uploadBtn.addEventListener('click', function() {
        if (batchUploading) return;
        var pending = files.filter(function(item) { return item.status === 'pending'; });
        if (!pending.length) return;
        var firstInvalid = null;
        pending.forEach(function(item) {
            item.title = item.title.trim();
            item.artist = item.artist.trim();
            if (!item.title && !firstInvalid) firstInvalid = { id: item.id, field: 'title' };
            if (!item.artist && !firstInvalid) firstInvalid = { id: item.id, field: 'artist' };
        });
        if (firstInvalid) {
            validationMessage.textContent = 'Add a title and artist for every song before uploading.';
            var field = queueBody.querySelector('[data-id="' + firstInvalid.id + '"][data-field="' + firstInvalid.field + '"]');
            if (field) { field.classList.add('is-invalid'); field.focus(); }
            return;
        }
        validationMessage.textContent = '';
        uploadBatch(pending);
    });

    function uploadBatch(pending) {
        batchUploading = true;
        var runId = ++batchRunId;
        batchProgress.hidden = false;
        setOverallProgress(0);
        updateQueueSummary();
        var completed = 0;

        function next(index) {
            if (runId !== batchRunId) return;
            if (index >= pending.length) {
                batchUploading = false;
                setOverallProgress(100);
                updateQueueSummary();
                var doneCount = pending.filter(function(item) { return item.status === 'done'; }).length;
                var failedCount = pending.length - doneCount;
                batchResultCopy.textContent = doneCount + (doneCount === 1 ? ' song was' : ' songs were') + ' published' + (failedCount ? '; ' + failedCount + (failedCount === 1 ? ' needs' : ' need') + ' attention.' : '.');
                batchResult.hidden = false;
                showToast('Batch upload finished.', files.some(function(item) { return item.status === 'error'; }) ? 'error' : 'success');
                return;
            }
            var item = pending[index];
            item.status = 'uploading';
            item.progress = 0;
            renderFiles();
            uploadOne(item, function() {
                completed++;
                setOverallProgress(Math.round((completed / pending.length) * 100));
                renderFiles();
                next(index + 1);
            });
        }
        next(0);
    }

    function uploadOne(item, complete) {
        if (!validatePayloadSize(item.file, batchCoverFile)) {
            item.status = 'error';
            item.progress = 0;
            item.errorMsg = 'Audio and cover exceed the server request limit.';
            complete();
            return;
        }

        var formData = new FormData();
        formData.append('_token', token);
        formData.append('title', item.title);
        formData.append('artist', item.artist);
        formData.append('album_id', batchAlbum.value);
        formData.append('mood', batchMood.value);
        formData.append('genre', batchGenre.value.trim());
        formData.append('duration', item.duration || 0);
        if (batchCoverFile) formData.append('cover', batchCoverFile);
        formData.append('song_file', item.file);

        var request = new XMLHttpRequest();
        activeRequests.add(request);
        batchRequests.add(request);
        request.open('POST', BASE_URL + '/songs/upload-ajax');
        request.timeout = 120000;
        request.addEventListener('timeout', function () {
            activeRequests.delete(request);
            batchRequests.delete(request);
            item.status = 'error';
            item.progress = 0;
            item.errorMsg = 'Upload timed out. Check the catalog before retrying.';
            complete();
        });
        request.upload.addEventListener('progress', function(event) {
            if (!event.lengthComputable) return;
            item.progress = Math.min(99, (event.loaded / event.total) * 100);
            updateFileProgress(item);
        });
        request.addEventListener('load', function() {
            activeRequests.delete(request);
            batchRequests.delete(request);
            var data = {};
            try { data = JSON.parse(request.responseText || '{}'); } catch (error) { data = {}; }
            if (request.status >= 200 && request.status < 300 && data.ok === true) {
                item.status = 'done';
                item.progress = 100;
                item.errorMsg = '';
                item.result = data;
            } else {
                item.status = 'error';
                item.progress = 0;
                item.errorMsg = data.error || 'The server returned an unexpected response. Please retry.';
            }
            complete();
        });
        request.addEventListener('error', function() {
            activeRequests.delete(request);
            batchRequests.delete(request);
            item.status = 'error';
            item.progress = 0;
            item.errorMsg = 'Network error. Check your connection and retry.';
            complete();
        });
        request.addEventListener('abort', function() { activeRequests.delete(request); batchRequests.delete(request); complete(); });
        request.send(formData);
    }

    function updateFileProgress(item) {
        var row = queueBody.querySelector('[data-file-id="' + item.id + '"]');
        if (!row) return;
        var fill = row.querySelector('.upload-file-progress span');
        if (fill) fill.style.width = Math.round(item.progress) + '%';
    }

    function updateFileDetail(item) {
        var row = queueBody.querySelector('[data-file-id="' + item.id + '"]');
        if (!row) return;
        var detail = row.querySelector('.upload-file-status small');
        if (detail) {
            detail.textContent = formatDuration(item.duration);
            detail.setAttribute('title', formatDuration(item.duration));
        }
    }

    function setOverallProgress(value) {
        batchProgressFill.style.width = value + '%';
        batchProgressValue.textContent = value + '%';
        batchProgressTrack.setAttribute('aria-valuenow', value);
    }

    function showToast(message, type) {
        var container = document.getElementById('toast-container');
        if (!container) return;
        var toast = document.createElement('div');
        toast.className = 'toast-msg toast-' + (type || 'error');
        toast.textContent = message;
        container.appendChild(toast);
        toast.addEventListener('click', function() { toast.remove(); });
        setTimeout(function() { if (toast.parentNode) toast.remove(); }, 4500);
    }

    function escapeHtml(value) { var div = document.createElement('div'); div.textContent = value || ''; return div.innerHTML; }
    function escapeAttr(value) { return String(value || '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;'); }
    function formatFileSize(bytes) { return bytes >= 1048576 ? (bytes / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(bytes / 1024)) + ' KB'; }
    function formatDuration(seconds) { seconds = Math.max(0, Math.round(seconds || 0)); return Math.floor(seconds / 60) + ':' + String(seconds % 60).padStart(2, '0'); }
    function validatePayloadSize(audioFile, coverFile) {
        if (!audioFile) return false;
        if (audioFile.size > uploadMaxBytes) {
            showToast('Audio file exceeds the ' + uploadMaxLabel + ' server limit.', 'error');
            return false;
        }
        if (postMaxBytes > 0 && audioFile.size + (coverFile ? coverFile.size : 0) + 262144 > postMaxBytes) {
            showToast('Audio and cover together exceed the server request limit. Use a smaller file or remove the cover.', 'error');
            return false;
        }
        return true;
    }
    function readAudioDuration(file) {
        return new Promise(function(resolve) {
            if (!file) { resolve(0); return; }
            var audio = document.createElement('audio');
            var objectUrl = URL.createObjectURL(file);
            var settled = false;
            function finish(value) {
                if (settled) return;
                settled = true;
                audio.removeAttribute('src');
                audio.load();
                URL.revokeObjectURL(objectUrl);
                resolve(value);
            }
            audio.preload = 'metadata';
            audio.onloadedmetadata = function() { finish(Number.isFinite(audio.duration) ? Math.round(audio.duration) : 0); };
            audio.onerror = function() { finish(0); };
            audio.src = objectUrl;
            setTimeout(function() { finish(0); }, 5000);
        });
    }

    (function setupSingleUpload() {
        var form = document.getElementById('single-upload-form');
        var fileInput = document.getElementById('song_file');
        var coverInput = document.getElementById('s-cover');
        var titleInput = document.getElementById('title');
        var artistInput = document.getElementById('artist');
        var albumInput = document.getElementById('s-album_id');
        var moodInput = document.getElementById('s-mood');
        var genreInput = document.getElementById('s-genre');
        var durationInput = document.getElementById('single-duration');
        var button = document.getElementById('single-upload-btn');
        var spinner = document.getElementById('single-upload-spinner');
        var progress = document.getElementById('single-progress');
        var previewArt = document.getElementById('single-preview-art');
        var previewInitials = document.getElementById('single-preview-initials');
        var previewSong = document.getElementById('single-preview-song');
        var previewArtist = document.getElementById('single-preview-artist');
        var previewMeta = document.getElementById('single-preview-meta');
        var resultPanel = document.getElementById('single-result');
        var resultCopy = document.getElementById('single-result-copy');
        var resultEdit = document.getElementById('single-result-edit');
        var cancelButton = document.getElementById('single-cancel-btn');
        var coverUrl = '';
        var singleRequest = null;

        function finishSingleUpload() {
            singleUploading = false;
            form.removeAttribute('aria-busy');
            button.disabled = false;
            spinner.hidden = true;
            progress.hidden = true;
            cancelButton.hidden = true;
            if (singleRequest) activeRequests.delete(singleRequest);
            singleRequest = null;
        }

        function updatePreview() {
            var titleValue = titleInput.value.trim() || 'Untitled song';
            var artistValue = artistInput.value.trim() || 'Artist name';
            var albumLabel = albumInput.options[albumInput.selectedIndex] ? albumInput.options[albumInput.selectedIndex].text : 'No album';
            var moodLabel = moodInput.value ? moodInput.options[moodInput.selectedIndex].text : '';
            var genreLabel = genreInput.value.trim();
            var durationLabel = durationInput.value ? formatDuration(Number(durationInput.value)) : 'Duration pending';
            previewSong.textContent = titleValue;
            previewArtist.textContent = artistValue;
            previewMeta.textContent = [albumLabel, moodLabel, genreLabel, durationLabel].filter(Boolean).join(' \u00b7 ');
            previewInitials.textContent = (titleValue.charAt(0) + artistValue.charAt(0)).toUpperCase();
        }
        [titleInput, artistInput].forEach(function(field) { field.addEventListener('input', updatePreview); });
        albumInput.addEventListener('change', updatePreview);
        moodInput.addEventListener('change', updatePreview);
        genreInput.addEventListener('input', updatePreview);
        coverInput.addEventListener('change', function() {
            if (coverUrl) URL.revokeObjectURL(coverUrl);
            var cover = coverInput.files && coverInput.files[0] ? coverInput.files[0] : null;
            coverUrl = cover ? URL.createObjectURL(cover) : '';
            previewArt.classList.toggle('has-image', !!cover);
            previewArt.style.backgroundImage = cover ? 'url("' + coverUrl.replace(/"/g, '%22') + '")' : '';
        });
        fileInput.addEventListener('change', function() {
            durationInput.value = '';
            var file = fileInput.files && fileInput.files[0] ? fileInput.files[0] : null;
            readAudioDuration(file).then(function(seconds) { durationInput.value = seconds > 0 ? String(seconds) : ''; updatePreview(); });
        });
        form.addEventListener('submit', function(event) {
            event.preventDefault();
            if (singleUploading) return;
            if (!form.checkValidity()) { form.reportValidity(); return; }
            var selectedAudio = fileInput.files && fileInput.files[0] ? fileInput.files[0] : null;
            var selectedCover = coverInput.files && coverInput.files[0] ? coverInput.files[0] : null;
            if (!validatePayloadSize(selectedAudio, selectedCover)) return;
            form.setAttribute('aria-busy', 'true');
            singleUploading = true;
            button.disabled = true;
            spinner.hidden = false;
            progress.hidden = false;
            cancelButton.hidden = false;
            resultPanel.hidden = true;
            var request = new XMLHttpRequest();
            singleRequest = request;
            activeRequests.add(request);
            request.open('POST', form.action);
            request.timeout = 120000;
            request.addEventListener('timeout', function () {
                finishSingleUpload();
                showToast('Upload timed out. Check the catalog before retrying.', 'error');
            });
            request.addEventListener('load', function() {
                var data = {};
                try { data = JSON.parse(request.responseText || '{}'); } catch (error) { data = {}; }
                finishSingleUpload();
                if (request.status >= 200 && request.status < 300 && data.ok === true) {
                    resultCopy.textContent = data.title + ' by ' + data.artist + ' is now available in Vibebox.';
                    resultEdit.href = BASE_URL + '/admin/songs/edit?id=' + encodeURIComponent(data.id);
                    resultPanel.hidden = false;
                    showToast('Song published successfully.', 'success');
                } else {
                    showToast(data.error || 'Upload failed. Check the song details and retry.', 'error');
                }
            });
            request.addEventListener('error', function() {
                finishSingleUpload();
                showToast('Network error. Check your connection and retry.', 'error');
            });
            request.addEventListener('abort', function() {
                finishSingleUpload();
                showToast('Upload cancelled. Your song details were kept.', 'error');
            });
            request.send(new FormData(form));
        });
        cancelButton.addEventListener('click', function() { if (singleRequest) singleRequest.abort(); });
        updatePreview();
    })();

    var pageLifetime = new AbortController();
    window.addEventListener('vibebox:dispose-page', function() { pageLifetime.abort(); }, { once: true });
    window.addEventListener('beforeunload', function(event) {
        var unfinishedBatch = files.some(function(item) { return item.status === 'pending' || item.status === 'error' || item.status === 'uploading'; });
        var singleFile = document.getElementById('song_file');
        var unfinishedSingle = singleUploading || (singleFile && singleFile.files && singleFile.files.length > 0 && document.getElementById('single-result').hidden);
        if (!unfinishedBatch && !unfinishedSingle) return;
        event.preventDefault();
        event.returnValue = '';
    }, { signal: pageLifetime.signal });
})();
</script>
</body>
</html>
