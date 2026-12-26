const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const source = file => fs.readFileSync(path.join(__dirname, '..', file), 'utf8');

test('Songs provides the actual artist separately from the displayed play count', () => {
  const view = source('app/views/songs/index.php');
  const play = view.split('class="play-btn"')[1].split('</button>')[0];
  assert.match(play, /data-artist="<\?= htmlspecialchars\(\$song\['artist'\]/);
  const js = source('public/assets/js/player.js');
  const parseRow = vm.runInNewContext('(' + js.slice(js.indexOf('function getSongData('), js.indexOf('function addToQueue(', js.indexOf('function getSongData('))) + ')');
  for (const artist of ['Phương Ly', 'U2', 'AC & DC', 'L’artiste "A"']) {
    const elements = {
      '.play-btn': {dataset: {artist}, getAttribute: () => ''},
      '.song-artist': {textContent: artist + ' 6'}
    };
    const song = parseRow({getAttribute: () => '28', querySelector: key => elements[key]});
    assert.equal(song.artist, artist);
  }
});

test('artist card and back link preserve the persistent player', () => {
  const js = source('public/assets/js/navigation.js');
  const code = js.slice(js.indexOf('var allowedSections'), js.indexOf('function shouldHandleClick'));
  for (const [view, cls, route] of [['index','artist-card','/artists/view?name=Ph%C6%B0%C6%A1ng+Ly'], ['view','artist-back-link','/artists']]) {
    const template = source('app/views/artists/' + view + '.php');
    const link = template.split('<a ').find(segment => segment.split('</a>')[0].includes('class="' + cls + '"'));
    assert.ok(link);
    assert.doesNotMatch(link.split('</a>')[0], /data-no-pjax/);
    for (const base of ['', '/vibebox']) {
      const location = new URL('https://fixture.invalid' + base + '/artists');
      const soft = vm.runInNewContext(code + '\nisSoftNavigable', {URL,location,BASE_URL:base});
      assert.equal(soft(new URL(base + route, location)), true);
      assert.equal(soft(new URL('https://other.invalid/artists')), false);
    }
  }
});
