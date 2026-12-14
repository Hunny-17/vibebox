# Vibebox 3.1: Music Discovery

Home keeps personalized recommendations and resume. Discover browses the catalog; Library manages saved and personal collections. `/discover` and `/discover/results` work on the legacy schema. No migration is required for catalog browsing, including album details for guests. Guests get metadata only from Discovery; existing playback routes and upload serving are unchanged.

| View | Definition |
| --- | --- |
| Explore by Genre | Explicit nonempty genre metadata; trims surrounding spaces and compares exact case. Popular tracks use the catalog play count; Recently added uses the date added. Artists and albums come from matching catalog records. |
| Similar Tracks | Uses bounded artist, exact genre and album candidate lanes in VibeIntelligence 3.0. Deduplicates and filters missing audio, future entries, the seed and hidden recommendations. Applies the existing metadata weights and artist/album diversity penalties. The reason identifies a real shared field; it is not an acoustic similarity claim. |
| Related Artists | Ranks other artists by the count of distinct shared genres plus twice the count of shared albums. No collaboration or audience claims. |
| New to Vibebox | Catalog `created_at`, not release date; 7-, 30- and 90-day windows. |
| Hidden Gems | Reuses Smart Library's Deep Cuts catalog rule: album track with at most five recorded global plays. The counter is an aggregate including any older catalog counts; the model cannot reconstruct historical qualified plays. With personalization enabled, excludes tracks with a play in the account's retained history; breadth is enforced by the existing diversity pass. This does not imply the user has never heard the song, or that it is higher quality. |
| Explore Albums | Real album metadata connected to catalog tracks. Guests can open read-only album details; signed-in listeners can open the existing Album page. |
| Beyond Your Favorites | Uses 3.0 ranking to find related, novel tracks from outside artists represented in the account's recent favorites (bounded 3.0 taste inputs). Novel means no play in the available history lookup, not objectively unheard. Hidden for guests, opt-out and accounts without qualifying results. |

Feedback reuses the 3.0 endpoint and only appears when its tables exist. More/Less can nudge Similar rankings while personalization is on; Hide still applies when it is off. Undo lives in Recommendation preferences. Similar does not read other accounts' interactions or playlist membership and does not require the listener's history. No cached recommendation rows or background processing are introduced.

Player controls take a bounded snapshot on explicit action. Single-track actions use their displayed page window; bulk catalog actions use up to 60 tracks; Similar uses up to 24 and Beyond up to 6. The snapshot and existing explicit Queue remain separate. Opening Discover from the drawer, context menu or Now Playing does not start a new track. Song Radio still uses the existing action.

## Fixtures and Measurements

- `tests/discovery-browser.cjs`: run on a loopback fixture initialized with `vibebox.sql`, the existing regression users and WAVs, `tests/vibe-fixture.sql` and `tests/discovery-fixture.sql`. Run with and without the feedback migration (`QA_VIBE_MIGRATED=1` when present), and again against an empty catalog with `QA_DISCOVERY_EMPTY=1`. Uses the same `QA_URL`, `QA_PASSWORD`, `QA_CHROME`, `QA_PLAYWRIGHT` and `QA_WAV` inputs as other browser suites.
- `tests/discovery-model.php`: evaluates fixture ranking at T minus one hour and compares the later held-out listen against popularity on the same candidate pool and the unmodified 3.0 Song Radio mode (broader pool). This single deterministic example cannot measure user satisfaction.
- `tests/discovery-benchmark.php`: use a separate clean fixture with four seeded tracks plus a generated 20,000-track/100,000-listen corpus. Both PHP scripts refuse any schema other than `vb_player31_fixture` and use the loopback port in `QA_FIXTURE_DB_PORT`; also set `QA_FIXTURE_SCHEMA=vb_player31_fixture` and ensure WAV fixture paths exist. Only the benchmark adds the existing test migrations. It prints first run and warm p50/p95, model query count, projected JSON bytes, peak process memory, Similar candidate/ranking time and SQL plans. It does not measure HTML render, network, image transfer or browser paint time.

Track lists verify local files after a bounded SQL scan. Metadata-only summaries can still reflect a catalog row with a missing file; a page can be short if files were removed independently of the database. The exact genre filter and date sort may scan and sort catalog rows on the legacy schema; the optional Listening Foundation index benefits the Hidden Gems history lookup. A structured genre/index migration at larger scale is outside this release.

## Source Inventory

- Routing and auth: `public/index.php`, `core/Middleware.php`.
- Catalog, ranking and definitions: `app/controllers/DiscoverController.php`, `app/controllers/ArtistController.php`, `app/models/DiscoveryCatalog.php`, `app/models/VibeIntelligence.php`, `app/models/SmartLibrary.php`, `core/VibeRanking.php`.
- Views: `app/views/discover/index.php`, `app/views/artists/view.php`, `app/views/home/index.php`, `app/views/landing/index.php`, and `app/views/partials/{head,sidebar,mobile_drawer,bottom_nav,player_bar}.php`.
- Assets: `public/assets/css/discovery.css`, `public/assets/js/{discovery,navigation,context-menu,player,vibe-intelligence}.js`.
- Regression: `tests/discovery-{browser.cjs,model.php,benchmark.php,fixture.sql}`, `tests/mobile_drawer_regression.php`.
