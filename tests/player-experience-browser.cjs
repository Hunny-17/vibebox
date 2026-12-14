const assert = require('node:assert/strict');

module.exports = async function ({session, play, ready, check, active, scene}) {
  const [p, ctx] = await session(1440);
  const errors = [];
  p.on('pageerror', e => errors.push(e.name));
  const song = id => ({id, src: '/public/uploads/songs/' + id + '.wav', title: 'QA ' + id, artist: 'Fixture'});
  const add = (id, next) => p.evaluate(([track, next]) => VibeboxPlayer.addToQueue(track, next), [song(id), next]);
  const ids = () => p.evaluate(() => VibeboxPlayer.getQueue().map(s => s.queueId));
  const current = (page = p) => page.evaluate(() => Number(VibeboxPlayer.getCurrentSong()?.id));
  const show = page => page.locator('#player-info').press('Enter');
  const fs = p.locator('#np-motion-fullscreen'), mode = p.locator('#np-focus-mode');
  try {
    await check('Focus switching keeps the same media and one visualizer', async () => {
      await play(p, 1); await ready(p); await show(p);
      await p.evaluate(() => { window.savedAudio = document.getElementById('player-audio'); });
      await mode.selectOption('lyrics');
      await p.locator('#np-lyrics-content').getByText('Fixture 1').waitFor();
      await mode.selectOption('visualizer');
      await scene(p).waitFor();
      const start = p.locator('#np-motion-start');
      if (await start.evaluate(el => !el.hidden)) {
        await p.locator('#np-settings-toggle').click();
        await p.locator('details:has(#np-motion-preset) summary').click();
        await start.click();
        await p.locator('#np-settings-toggle').click();
      }
      await mode.selectOption('artwork');
      assert.deepEqual(await p.evaluate(() => [
        savedAudio === document.getElementById('player-audio'), !savedAudio.paused,
        qa.contexts, qa.analyzers, document.querySelectorAll('#np-motion-stage canvas').length
      ]), [true, true, 1, 1, 1]);
    });
    await check('Fullscreen fallback, idle chrome and focus restoration', async () => {
      await p.evaluate(() => Object.defineProperty(document, 'fullscreenEnabled', {value:false, configurable:true}));
      await fs.press('Enter');
      await p.waitForFunction(() => document.querySelector('#now-playing').hasAttribute('data-immersive'));
      await p.waitForTimeout(3800);
      assert.equal(await fs.evaluate(el => el.closest('#now-playing').hasAttribute('data-chrome-idle')), false);
      await p.locator('.np-art-wrap').click();
      await p.waitForFunction(() => document.querySelector('#now-playing').hasAttribute('data-chrome-idle'));
      await p.mouse.move(110, 140);
      await p.waitForFunction(() => !document.querySelector('#now-playing').hasAttribute('data-chrome-idle'));
      await p.keyboard.press('Escape');
      assert.equal(await fs.getAttribute('aria-pressed'), 'false');
      await p.keyboard.press('Escape');
      assert.equal(await p.locator('#player-info').evaluate(el => el === document.activeElement), true);
    });
    await check('Duplicate entries, Play Next, reorder, search and nested removal', async () => {
      await add(2); await add(2); await add(3, true);
      const [third, first, second] = await ids();
      assert.equal(new Set([third, first, second]).size, 3);
      await p.locator('#btn-queue').click();
      const host = p.locator('#queue-list');
      const row = id => host.locator('[data-queue-id="' + id + '"]');
      await row(second).locator('select').selectOption('top');
      assert.deepEqual(await ids(), [second, third, first]);
      await row(first).dragTo(row(second), {targetPosition: {x: 8, y: 5}});
      assert.deepEqual(await ids(), [first, second, third]);
      const search = host.getByRole('searchbox');
      await search.fill('QA 2');
      assert.equal(await host.getByRole('listitem').count(), 2);
      assert.equal(await row(first).locator('select').isDisabled(), true);
      assert.deepEqual(await ids(), [first, second, third]);
      await row(first).locator('.queue-item-remove path').click();
      assert.deepEqual(await ids(), [second, third]); assert.equal(await current(), 1);
      await search.fill('');
      await host.getByRole('button', {name:'Clear queue'}).click();
      await host.getByRole('button', {name:'Cancel', exact:true}).press('Enter');
      assert.equal((await ids()).length, 2);
      await host.getByRole('button', {name:'Clear queue'}).click();
      await host.getByRole('button', {name:'Clear', exact:true}).click();
      assert.equal((await ids()).length, 0); assert.equal(await current(), 1);
      await p.locator('#btn-queue-close').click();
    });
    await check('Queue entry IDs persist across reload and storage migration', async () => {
      await p.evaluate(track => localStorage.setItem('vibebox-queue:1', JSON.stringify([track, {...track, queueId:'existing'}, {...track, queueId:'existing'}])), song(2));
      await p.reload();
      const migrated = await ids();
      assert.equal(migrated.length, 3); assert.equal(new Set(migrated).size, 3);
      await p.reload(); assert.deepEqual(await ids(), migrated);
      await p.evaluate(() => VibeboxPlayer.clearQueue());
    });
    await check('Large queue limits DOM work and searches beyond the first batch', async () => {
      const profile = await p.evaluate(track => {
        const entries = Array.from({length: 5000}, (_, i) => ({...track, queueId: 'large-' + i, title: 'Fixture Track ' + i}));
        VibeboxPlayer.getQueue().push(...entries);
        const before = performance.now();
        VibeboxPlayer.renderQueue();
        return {ms: Number((performance.now() - before).toFixed(2)), rows: document.querySelectorAll('.vb-queue-row').length};
      }, song(2));
      console.log('QUEUE_PROFILE ' + JSON.stringify(profile));
      assert.equal(profile.rows, 80);
      await p.locator('#btn-queue').click();
      const host = p.locator('#queue-list');
      await host.getByRole('button', {name:'Show more'}).press('Enter');
      assert.equal(await host.getByRole('listitem').count(), 80);
      await host.getByRole('searchbox').fill('Fixture Track 4999');
      assert.equal(await host.getByRole('listitem').count(), 1);
      assert.equal((await ids()).length, 5000);
      await p.evaluate(() => VibeboxPlayer.clearQueue());
      await p.locator('#btn-queue-close').click();
    });
    await check('Reorder during crossfade invalidates the stale queued candidate', async () => {
      await play(p, 1); await ready(p); await show(p);
      await mode.selectOption('visualizer'); await scene(p).waitFor();
      await p.locator('#np-settings-toggle').click();
      await p.locator('details:has(#np-crossfade) summary').click();
      await p.locator('#np-crossfade').selectOption('8');
      await p.locator('#np-settings-toggle').click();
      await add(2); await add(3);
      if (await p.locator('#np-queue-list').isHidden()) await p.locator('#np-queue-toggle').click();
      await active(p).evaluate(a => {a.currentTime = 30;});
      await p.waitForFunction(() => qa.inputs === 2);
      await p.locator('#np-queue-list [data-queue-id]').last().locator('select').selectOption('top');
      assert.equal(await current(), 1);
      assert.equal(await p.evaluate(() => VibeboxPlayer.getQueue()[0].id), 3);
      await p.waitForFunction(() => Number(VibeboxPlayer.getCurrentSong()?.id) === 3);
      assert.equal(await p.evaluate(() => VibeboxPlayer.getQueue()[0].id), 2);
      await p.evaluate(() => VibeboxPlayer.clearQueue());
    });
    await check('Floating Player fallback shares seek, paused state, track and close lifecycle', async () => {
      await p.evaluate(() => Object.defineProperty(window,'documentPictureInPicture',{value:undefined,configurable:true}));
      await p.locator('#np-floating').evaluate(el => el.click());
      assert.equal(await p.locator('.vb-float').count(), 0, 'synthetic clicks do not open');
      await p.locator('#np-floating').click();
      const floating = p.getByRole('region', {name:'Floating player'});
      await floating.waitFor();
      assert.equal(await scene(p).count(), 0);
      await floating.getByRole('button', {name:'Pause'}).click();
      assert.equal(await active(p).evaluate(a => a.paused), true);
      await floating.getByRole('slider').fill('8');
      assert.ok(await active(p).evaluate(a => a.currentTime >= 7.9));
      await floating.getByRole('button', {name:'Previous'}).click();
      await floating.getByRole('button', {name:'Previous'}).click();
      await p.waitForFunction(() => Number(VibeboxPlayer.getCurrentSong()?.id) !== 3);
      if (await p.evaluate(() => 'mediaSession' in navigator)) {
        assert.equal(await p.evaluate(() => navigator.mediaSession.metadata.title), await floating.locator('[data-float-title]').textContent());
      }
      await floating.getByRole('button', {name:'Open Now Playing'}).click();
      assert.equal(await floating.count(), 0);
      await p.locator('#now-playing').waitFor();
      await p.locator('#np-floating').click();
      await p.locator('form[action="/logout"]').evaluate(form => {
        form.addEventListener('submit', e => e.preventDefault(), {once:true}); form.requestSubmit();
      });
      assert.equal(await floating.count(), 0);
    });
    assert.deepEqual(errors, []);
  } finally { await ctx.close(); }

  const [tablet, tabletContext] = await session(820);
  try {
    await check('Tablet focus layouts retain visible, non-overlapping playback controls', async () => {
      await play(tablet,1); await ready(tablet); await show(tablet);
      for (const focus of ['artwork', 'lyrics', 'visualizer']) {
        await tablet.locator('#np-focus-mode').selectOption(focus);
        assert.ok(await tablet.evaluate(() => {
          const r = id => document.getElementById(id).getBoundingClientRect();
          const a = r('np-prev'), b = r('np-play'), c = r('np-next');
          return a.left >= 0 && a.right <= b.left && b.right <= c.left && c.right <= innerWidth;
        }));
      }
    });
  } finally { await tabletContext.close(); }

  const [native, nativeContext] = await session(1440);
  try {
    await play(native,1); await ready(native); await show(native);
    if (!await native.evaluate(() => 'documentPictureInPicture' in window)) {
      console.log('BLOCKED Native Document PiP: API not exposed');
    } else {
      await native.locator('#np-floating').click();
      await native.waitForFunction(() => window.documentPictureInPicture.window?.document.querySelector('.vb-float') ||
        document.querySelector('.vb-float'));
      if (await native.locator('.vb-float').count()) {
        console.log('BLOCKED Native Document PiP: browser did not grant a window');
      } else {
        await check('Native Document PiP uses the same media, theme and lifecycle', async () => {
          const result = await native.evaluate(() => {
            const pip = documentPictureInPicture.window;
            document.documentElement.dataset.theme = 'light';
            return [pip.document.querySelector('[data-float-title]').textContent,
              pip.document.querySelectorAll('audio, video, canvas').length,
              !document.getElementById('player-audio').paused];
          });
          assert.deepEqual(result, ['QA 1', 0, true]);
          await native.waitForFunction(() => documentPictureInPicture.window.document.documentElement.dataset.theme === 'light');
          await native.waitForFunction(() => {
            const pip = documentPictureInPicture.window;
            return pip.getComputedStyle(pip.document.querySelector('.vb-float')).display === 'grid';
          }, undefined, {polling:100});
          await native.evaluate(() => documentPictureInPicture.window.close());
          await native.waitForFunction(() => !documentPictureInPicture.window);
          assert.equal(await active(native).evaluate(a => a.paused), false);
        });
      }
    }
  } finally { await nativeContext.close(); }

  for (const width of [320, 390]) {
    const [m, c] = await session(width, width === 320 ? 'reduce' : 'no-preference');
    try {
      const cd = await c.newCDPSession(m);
      async function touch(selector, dx, dy, cancel = false) {
        const point = await m.locator(selector).boundingBox();
        const x = point.x + point.width / 2, y = point.y + point.height / 2;
        await cd.send('Input.dispatchTouchEvent',{type:'touchStart', touchPoints:[{x,y}]});
        await cd.send('Input.dispatchTouchEvent',{type:'touchMove', touchPoints:[{x:x + dx/3,y:y + dy/3}]});
        await cd.send('Input.dispatchTouchEvent',{type:'touchMove', touchPoints:[{x:x + dx,y:y + dy}]});
        await cd.send('Input.dispatchTouchEvent',{type:cancel ? 'touchCancel' : 'touchEnd', touchPoints:[]});
      }
      await check('Touch gesture direction, cancellation and opt-out at ' + width + 'px', async () => {
        await play(m,1); await ready(m);
        await touch('#player-info',0,-70);
        await m.locator('#now-playing').waitFor();
        await touch('#np-art-wrap',-70,0,true);
        assert.equal(await current(m),1);
        await touch('#np-art-wrap',-65,4);
        assert.equal(await current(m),2);
        await touch('#np-art-wrap',65,3);
        assert.equal(await current(m),1);
        await touch('#np-drag-handle',0,70);
        await m.locator('#now-playing').waitFor({state:'hidden'});
        await show(m);
        await m.locator('#np-settings-toggle').click();
        await m.locator('#np-gestures').uncheck();
        await m.locator('#np-settings-toggle').click();
        await touch('#np-art-wrap',-65,4);
        assert.equal(await current(m),1);
        assert.equal(await m.locator('#np-art-wrap').evaluate(el => getComputedStyle(el).touchAction),'auto');
        await m.locator('#np-focus-mode').selectOption('lyrics');
        await m.locator('#np-lyrics-content').getByText('Fixture 1').waitFor();
        await m.locator('#np-queue-toggle').click();
        assert.ok(await m.locator('#np-queue-list').isVisible());
        await m.evaluate(() => {document.documentElement.dataset.theme='light';});
        assert.ok(await m.evaluate(() => document.documentElement.scrollWidth <= innerWidth));
      });
    } finally { await c.close(); }
  }
};
