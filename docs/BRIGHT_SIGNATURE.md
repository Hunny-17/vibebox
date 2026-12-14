# Bright Signature 1.0

`Vibebox_Bright_Signature_SVG_Reference.html` is the geometry source. `tests/signature-regression.php` compares the complete 12 SVG strings and captions with the supplied reference. The PNG is the visual companion, not the source of vector paths. Do not update the production registry from request input or from uploaded SVG.

Profile / Settings > Appearance > Icon Studio. The Bright preset preserves original fills, outlines and white layers; Medium is 2, Rounded Square is 21 in the 80-unit viewBox, caption is 500, and motion defaults to Expressive. The preview is independent from the surrounding page theme. Restore Defaults resets the draft; Apply saves, Cancel discards. Preferences are browser-local and scoped by authenticated account ID; no schema, network request or audio engine setting is added.

Functional headings and labels remain readable without the SVG. Navigation, context menus and player transport retain their existing icons. White-on-fill ratios for Hidden Gems, Discovery, Smart Library and Top Tracks are approximately 1.57, 1.74, 1.96 and 2.23:1. Their decorative SVGs are hidden from assistive technology. Preview text and focus use separate theme colors, not the glyph colors. This is not a site-wide WCAG conformance claim.

Motion previews activate on click or keyboard activation; the Audio Features glyph also responds to opening the existing Audio panel. Effects finish without a background loop. Reduced Motion wins over all motion presets, and an in-progress animation is cancelled when the preference changes. The waveform icon is decorative, not live analysis.

`tests/signature-browser.cjs` verifies five viewport widths, both preview themes, all twelve motion triggers, opt-out, persistence, scope and live player/queue continuity. The loopback fixture needs two seeded users and the analyzed synthetic `click123.wav` from the existing audio feature fixture. Set `QA_OUTPUT` to collect PNG files. Representative screenshots and the original approved PNG are kept in `vibebox-bright-signature-previews`.

The local Home comparison removes Signature assets and inline SVGs from the comparison response, keeping the rest of the app the same. Eight navigations per variant measure DOMContentLoaded, early layout shifts, long tasks and idle animation count. This is a fixture smoke measurement, not proof of production performance or FPS under every playback workload.
