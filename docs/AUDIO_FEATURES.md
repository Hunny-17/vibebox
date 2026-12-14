# Vibebox 3.2: Audio Feature Intelligence

## Operation

3.2 adds **no database dependency**. The base catalog, player and ranking continue to work without measurements. Run the existing PHP CLI offline, with already available `ffmpeg` and `ffprobe` (or pass their absolute paths). Do not point it at a real library without approval. For one disposable file:

```powershell
php app/tools/analyze_audio.php --features --track=sample.wav --dir=PATH --manifest=PATH/fixture-manifest.json
```

`--limit=20` batches up to 20 changed WAV/MP3 files. In feature batches, when present pass the returned `continueAfter` as `--after=LAST_BASENAME`. A batch hashes at most `max(64, 4 * limit)` candidate files. `--force` repeats measurements; unchanged content and algorithm versions are otherwise reused. The CLI reads originals and decodes into disposable PCM; it does not re-encode or alter the originals. It retains the 2.3 quality manifest and puts versioned feature shards in `<manifest>.features/`, under the same CLI lock. Each publication is atomic; an interruption can leave a valid partial batch, which can be resumed. Corrupt data is ignored at runtime; the CLI refuses to overwrite an invalid manifest/shard. A deliberate offline rebuild may quarantine the damaged file and rerun the applicable batch.

In the existing server configuration only the app reads `storage/audio-quality.json` and its adjacent shard directory. Keep the files out of the public web root and version control. Entries use the media basename for lookup; routes resolve the catalog ID before reading them. SHA-256 is **content integrity**, not an acoustic fingerprint. The CLI checks bytes on analysis/reuse (and after extraction); web requests check the file's size/mtime and version, and the quality endpoint rejects a mismatch with the quality entry hash if available. A byte replacement with identical size and restored mtime cannot be detected by the runtime check alone; keep file metadata consistent and rerun the CLI after replacement or metadata-preserving deploys. No internal path, hash, feature vector or ranking score is sent through Discovery. Existing audio quality responses retain their media basename to prevent using measurements for the wrong player source.

## Measurements

- FFmpeg/FFprobe still produce codec, bitrate, sample rate, channels, LUFS, true peak and **loudness range (LU)** via 2.3. Loudness range is not crest factor.
- New measurements use mono PCM at 12 kHz. Inspect up to three 18-second windows at start/middle/end on longer tracks; shorter tracks use at most three adjacent windows. RMS energy is dBFS over the sampled signal. Spectral centroid and bandwidth use power-weighted 1,024-point Hann FFTs; rolloff is the 85% power point. Bass/mid/treble fractions use the bands below 250 Hz, 250 Hz to 2 kHz, and 2 to 6 kHz. Mono folding and the 6 kHz limit make this a comparable signature, not a full-resolution analyzer.
- Tempo finds strong recurrences in a smoothed energy-onset envelope and interpolates the lag; a check for stronger double-lag recurrence reduces octave errors. Range is approximately 44–210 BPM. The reported rhythmic strength is the minimum accepted normalized recurrence across sampled windows, not danceability or a calibrated probability.
- Musical key correlates chroma from interpolated tonal spectral peaks with rotated major/minor pitch-class profiles. Weak tonal evidence, ambiguous margins or conflicting estimates across sampled windows omit the key. Confidence values are support indicators, not probabilities. Silence, noise and single tones need not have a key; changes outside the windows can be missed. No waveform, mood, lossless/Hi-Res claim or other feature is synthesized.

## Discovery And Player

Only explicit **Similar Tracks** blends audio evidence. VibeIntelligence first generates the established artist/genre/album pool and enforces hidden-track exclusions. At most 32 of its candidates get a feature comparison; require at least two comparable candidates and paired spectral/band measurements. Log-frequency distances and band-energy distance dominate. Tempo is optional, with a penalty for octave-related tempo ratios; musical key is optional and uses circle-of-fifths distance, treating relative major/minor as related. Missing measurements are neutral and insufficient coverage falls back to 3.1. A modest boost preserves metadata relevance and diversity. Existing account affinity and feedback only contribute when personalization is enabled; masking a track still works with personalization off. Explanations distinguish the shared metadata from measured spectral balance. No new recommendation engine, cross-catalog feature scan, automatic playback, Queue mutation or signal extraction happens in the request.

Now Playing > Settings > Audio extends the existing metadata request. Opening the panel requests details if needed; the playback-normalization request uses its existing cadence. No request is added to playback ticks or VibeMotion frames. No FFmpeg, worker, cron or Python server is required on hosting. Static asset versions are bumped; the service worker already leaves JSON alone and needs no change.

## Tests And Optional Index

Use `tests/audio-features-fixture.py` to generate named test WAVs in a new empty `vibebox-audio-fixtures-*` directory. Run the CLI above (one file at a time or `--limit=25`) into `fixture-manifest.json`, expecting a nonzero exit for corrupt `bad.wav`. Then run `php tests/audio-features-model.php PATH`. This fixture checks known tempos, major/minor keys, changing sections, spectral grouping, invalid confidence, stale metadata and failure fallback. `tests/audio-features-browser.cjs` uses the usual loopback app and a disposable fixture with measurements for tracks 1–3. `QA_DISCOVERY_AUDIO=1` expands `tests/discovery-benchmark.php` to measure feature reads/comparison and a reversible index trial on its disposable schema.

Genre grouping and exact `BINARY TRIM` filters can scan the legacy table. A trial used `INDEX (genre)` plus `(s.genre=? OR s.genre LIKE ' %') AND BINARY TRIM(s.genre)=BINARY ?` so leading-space records still match without merging spellings. The prefilter alone did not improve performance on the legacy schema; the index reduced the representative scan. No unapproved index or query change is shipped. Evaluate name distributions, write costs and DDL locking before opting in; the trial does not cover every genre aggregate.

## Source Inventory

- Extraction and storage: `app/tools/analyze_audio.php`, `app/tools/AudioDsp.php`, `core/AudioFeatures.php`, `core/AudioQuality.php`, `.gitignore`.
- Ranking, endpoint and UI: `app/models/VibeIntelligence.php`, `core/VibeRanking.php`, `app/controllers/SongController.php`, `public/assets/js/player-engine.js`, `public/assets/js/player.js`, `app/views/partials/head.php`.
- Verification: `tests/audio-features-fixture.py`, `tests/audio-features-model.php`, `tests/audio-features-browser.cjs`, `tests/discovery-benchmark.php`.
