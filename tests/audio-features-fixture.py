"""Generate only synthetic WAV files in an explicitly empty disposable directory."""

import math
import pathlib
import random
import struct
import sys
import wave


directory = pathlib.Path(sys.argv[1]).resolve(strict=True)
if not directory.name.startswith('vibebox-audio-fixtures-') or any(directory.iterdir()):
    raise SystemExit('Use a new empty fixture directory')


def create(name, rate, seconds, func):
    with wave.open(str(directory / (name + '.wav')), 'wb') as out:
        out.setparams((1, 2, rate, 0, 'NONE', 'not compressed'))
        out.writeframes(b''.join(struct.pack('<h', round(max(-1, min(1, func(i / rate))) * 28000))
                                 for i in range(rate * seconds)))


def pulse(time, bpm, alternating=False):
    beat = time * bpm / 60
    offset = (beat % 1) * 60 / bpm
    return ((1 if not alternating or int(beat) % 2 == 0 else .32)
            * math.exp(-offset * 410) * math.sin(2 * math.pi * 770 * offset) if offset < .035 else 0)


def chords(time, root, minor):
    # Eight two-second chords. Tonic appears twice; dominant is major in both modes.
    third = 3 if minor else 4
    progression = [(0, third, 7), (0, third, 7), (5, 5+third, 12), (7, 11, 14),
                   (0, third, 7), (0, third, 7), (7, 11, 14), (0, third, 7)]
    return .19 * sum(math.sin(2 * math.pi * 440 * 2 ** ((root + step - 69) / 12) * time)
                     for step in progression[int(time / 2) % len(progression)])


for bpm, rate in [(52, 16000), (90, 22050), (123, 44100), (186, 48000)]:
    create('click' + str(bpm), rate, 16, lambda t: pulse(t, bpm))
create('accent', 24000, 18, lambda t: pulse(t, 120, True))
create('tempochange', 16000, 36, lambda t: pulse(t, 75) if t < 18 else pulse(t-18, 160))
for note, root, minor, rate in [('cmajor', 60, False, 44100), ('aminor', 57, True, 48000),
                                ('dmajor', 62, False, 22050), ('dminor', 62, True, 32000)]:
    create(note, rate, 16, lambda t: chords(t, root, minor))
create('keychange', 22050, 36, lambda t: chords(t, 60, False) if t < 18 else chords(t-18, 63, True))
create('silence', 16000, 6, lambda _t: 0)
random.seed(2244)
create('noise', 16000, 12, lambda _t: random.uniform(-.32, .32))
for name, hz, rate in [('bass', 180, 44100), ('bassclose', 195, 22050), ('treble', 3600, 48000)]:
    create(name, rate, 5, lambda t: .32 * math.sin(2 * math.pi * hz * t))
(directory / 'bad.wav').write_bytes(b'Not a WAV file')
