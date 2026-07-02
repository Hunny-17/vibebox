<?php require __DIR__ . '/../partials/head.php'; ?>
<body>
<div class="app-layout">
    <?php $active = 'songs'; require __DIR__ . '/../partials/sidebar.php'; ?>
    <main class="main-content">
        <div id="toast-container">
            <?php if (!empty($error)): ?>
                <div class="toast-msg toast-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
        </div>

        <a href="<?= BASE_URL ?>/songs" class="back">&larr; Back to Songs</a>
        <h1 class="mb-3">Upload Songs</h1>

        <div class="row g-4">
            <div class="col-md-7">
                <div class="card h-100">
                    <div class="card-body">
                        <div id="drop-zone" class="drop-zone">
                            <div class="drop-zone-content">
                                <div class="drop-zone-icon">
                                    <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                                </div>
                                <div class="drop-zone-text">Drop audio files here or click to select</div>
                                <div class="drop-zone-hint">MP3, WAV &bull; Max 50MB per file</div>
                                <input type="file" id="file-input" accept=".mp3,.wav,audio/mpeg,audio/wav" multiple style="display:none">
                                <button type="button" id="select-btn" class="btn btn-primary mt-3">Select Files</button>
                            </div>
                        </div>

                        <div id="file-list" class="mt-3" style="display:none">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span id="file-count" class="fw-semibold" style="font-size:0.875rem">0 files</span>
                                <div class="d-flex gap-2">
                                    <label for="batch-cover" class="btn btn-outline-primary" style="font-size:0.8rem;cursor:pointer;margin-bottom:0">Cover</label>
                                    <input type="file" id="batch-cover" accept="image/jpeg,image/png,image/webp,image/gif" style="display:none">
                                    <select id="batch-album" class="form-select" style="width:auto;font-size:0.8rem">
                                        <option value="">No album</option>
                                        <?php foreach ($albums as $album): ?>
                                            <option value="<?= (int) $album['id'] ?>"><?= htmlspecialchars($album['title']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button id="upload-all-btn" class="btn btn-primary" style="font-size:0.8rem">Upload All</button>
                                </div>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-dark table-hover align-middle mb-0" style="font-size:0.8125rem">
                                    <thead><tr><th>#</th><th>File</th><th style="width:30%">Title</th><th style="width:25%">Artist</th><th>Status</th></tr></thead>
                                    <tbody id="file-table-body"></tbody>
                                </table>
                            </div>
                            <div id="progress-bar" class="mt-2" style="display:none">
                                <div style="height:4px;background:var(--border);border-radius:2px">
                                    <div id="progress-fill" style="height:100%;width:0%;background:var(--gradient);border-radius:2px;transition:width 0.3s"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-5">
                <div class="card h-100">
                    <div class="card-body">
                        <h2 class="mb-3" style="font-size:1rem;font-weight:600">Single Upload</h2>
                        <form method="POST" action="<?= BASE_URL ?>/songs/upload" enctype="multipart/form-data" id="single-upload-form">
                            <input type="hidden" name="_token" value="<?= $_csrf_token ?>">
                            <label for="title" class="form-label">Title</label>
                            <input type="text" id="title" name="title" class="form-control" required>
                            <label for="artist" class="form-label mt-2">Artist</label>
                            <input type="text" id="artist" name="artist" class="form-control" required>
                            <label for="s-album_id" class="form-label mt-2">Album</label>
                            <select id="s-album_id" name="album_id" class="form-select">
                                <option value="">— No album —</option>
                                <?php foreach ($albums as $album): ?>
                                    <option value="<?= (int) $album['id'] ?>"><?= htmlspecialchars($album['title']) ?> — <?= htmlspecialchars($album['artist']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <label for="s-cover" class="form-label mt-2">Cover Art (optional)</label>
                            <input type="file" id="s-cover" name="cover" class="form-control" accept="image/jpeg,image/png,image/webp,image/gif">
                            <label for="song_file" class="form-label mt-2">File</label>
                            <input type="file" id="song_file" name="song_file" class="form-control" accept="audio/mpeg,audio/wav,.mp3,.wav" required>
                            <button type="submit" class="btn btn-primary mt-3" id="single-upload-btn">
                                <span id="single-upload-spinner" class="spinner-border spinner-border-sm" role="status" style="display:none;margin-right:4px"></span>
                                Upload
                            </button>
                            <div id="single-progress" style="display:none;margin-top:8px">
                                <div style="height:4px;background:var(--border);border-radius:2px">
                                    <div id="single-progress-fill" style="height:100%;width:0%;background:var(--gradient);border-radius:2px;transition:width 0.3s"></div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>
<?php require __DIR__ . '/../partials/player_bar.php'; ?>
<script>
(function() {
    var input = document.getElementById('file-input');
    var dropZone = document.getElementById('drop-zone');
    var fileList = document.getElementById('file-list');
    var fileTableBody = document.getElementById('file-table-body');
    var fileCount = document.getElementById('file-count');
    var uploadBtn = document.getElementById('upload-all-btn');
    var progressBar = document.getElementById('progress-bar');
    var progressFill = document.getElementById('progress-fill');
    var batchAlbum = document.getElementById('batch-album');
    var batchCoverInput = document.getElementById('batch-cover');
    var batchCoverFile = null;
    var token = '<?= $_csrf_token ?>';
    var files = [];

    batchCoverInput.addEventListener('change', function() {
        batchCoverFile = this.files && this.files[0] ? this.files[0] : null;
    });

    document.getElementById('select-btn').addEventListener('click', function() { input.click(); });

    input.addEventListener('change', function() { addFiles(input.files); input.value = ''; });

    dropZone.addEventListener('dragover', function(e) { e.preventDefault(); dropZone.classList.add('drag-over'); });
    dropZone.addEventListener('dragleave', function() { dropZone.classList.remove('drag-over'); });
    dropZone.addEventListener('drop', function(e) {
        e.preventDefault();
        dropZone.classList.remove('drag-over');
        addFiles(e.dataTransfer.files);
    });

    function addFiles(fileList) {
        for (var i = 0; i < fileList.length; i++) {
            var f = fileList[i];
            var ext = f.name.split('.').pop().toLowerCase();
            if (ext !== 'mp3' && ext !== 'wav') continue;
            if (f.size > 52428800) continue;
            files.push({
                file: f,
                name: f.name,
                title: f.name.replace(/\.[^.]+$/, '').replace(/[_-]/g, ' '),
                artist: '',
                status: 'pending',
            });
        }
        renderFiles();
    }

    function renderFiles() {
        if (files.length === 0) { fileList.style.display = 'none'; return; }
        fileList.style.display = 'block';
        fileCount.textContent = files.length + ' file' + (files.length !== 1 ? 's' : '');
        fileTableBody.innerHTML = '';
        files.forEach(function(f, i) {
            var tr = document.createElement('tr');
            var statusText = f.status === 'uploading' ? 'Uploading...' : f.status === 'done' ? 'Done' : f.status === 'error' ? f.errorMsg || 'Error' : '';
            var statusStyle = f.status === 'done' ? 'color:#22c55e' : f.status === 'error' ? 'color:#ef4444' : '';
            tr.innerHTML =
                '<td>' + (i + 1) + '</td>' +
                '<td style="max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">' + escapeHtml(f.name) + '</td>' +
                '<td><input class="form-control batch-title" data-idx="' + i + '" value="' + escapeAttr(f.title) + '" style="font-size:0.8rem;padding:4px 8px"></td>' +
                '<td><input class="form-control batch-artist" data-idx="' + i + '" value="' + escapeAttr(f.artist) + '" style="font-size:0.8rem;padding:4px 8px"></td>' +
                '<td><span style="' + statusStyle + ';font-size:0.75rem">' + statusText + '</span></td>';
            fileTableBody.appendChild(tr);
        });
    }

    uploadBtn.addEventListener('click', function() {
        if (files.length === 0) return;
        if (files.some(function(f) { return f.status === 'uploading'; })) return;

        // Read title/artist from inputs
        document.querySelectorAll('.batch-title').forEach(function(inp) {
            var idx = parseInt(inp.getAttribute('data-idx'));
            if (!isNaN(idx) && files[idx]) files[idx].title = inp.value.trim();
        });
        document.querySelectorAll('.batch-artist').forEach(function(inp) {
            var idx = parseInt(inp.getAttribute('data-idx'));
            if (!isNaN(idx) && files[idx]) files[idx].artist = inp.value.trim();
        });

        var albumId = batchAlbum.value;
        var pending = files.filter(function(f) { return f.status === 'pending'; });
        if (pending.length === 0) return;
        progressBar.style.display = 'block';
        uploadBtn.disabled = true;
        var total = pending.length;
        var done = 0;

        function uploadNext(idx) {
            if (idx >= pending.length) {
                uploadBtn.disabled = false;
                progressFill.style.width = '100%';
                setTimeout(function() { progressBar.style.display = 'none'; progressFill.style.width = '0%'; }, 1500);
                return;
            }
            var f = pending[idx];
            f.status = 'uploading';
            renderFiles();
            var fd = new FormData();
            fd.append('_token', token);
            fd.append('title', f.title || f.name.replace(/\.[^.]+$/, ''));
            fd.append('artist', f.artist || 'Unknown');
            fd.append('album_id', albumId);
            if (batchCoverFile) fd.append('cover', batchCoverFile);
            fd.append('song_file', f.file);
            fetch(BASE_URL + '/songs/upload-ajax', { method: 'POST', body: fd })
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    if (data.error) {
                        f.status = 'error';
                        f.errorMsg = data.error;
                    } else {
                        f.status = 'done';
                    }
                    done++;
                    progressFill.style.width = Math.round((done / total) * 100) + '%';
                    renderFiles();
                    uploadNext(idx + 1);
                })
                .catch(function() {
                    f.status = 'error';
                    f.errorMsg = 'Network error';
                    done++;
                    progressFill.style.width = Math.round((done / total) * 100) + '%';
                    renderFiles();
                    uploadNext(idx + 1);
                });
        }
        uploadNext(0);
    });

    function escapeHtml(s) { var d = document.createElement('div'); d.appendChild(document.createTextNode(s || '')); return d.innerHTML; }
    function escapeAttr(s) { return (s || '').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;'); }

    // Single upload spinner + fake progress
    (function() {
        var form = document.getElementById('single-upload-form');
        var btn = document.getElementById('single-upload-btn');
        var spinner = document.getElementById('single-upload-spinner');
        var prog = document.getElementById('single-progress');
        var fill = document.getElementById('single-progress-fill');
        if (form) {
            form.addEventListener('submit', function() {
                btn.disabled = true;
                spinner.style.display = 'inline-block';
                prog.style.display = 'block';
                var p = 0;
                var interval = setInterval(function() {
                    p = Math.min(p + Math.random() * 15, 85);
                    fill.style.width = p + '%';
                }, 400);
                // Store interval ref to clear on page unload
                window._singleProgressInterval = interval;
            });
        }
    })();
</script>
</body>
</html>
