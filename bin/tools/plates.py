"""Generates the architectural plates (line engravings) used where no licensed photograph is supplied.
Run: python3 bin/tools/plates.py  (outputs to public/assets/img/plates)."""
import os, math
OUT = os.path.join(os.path.dirname(__file__), '..', '..', 'public', 'assets', 'img', 'plates')
INK = '#14263D'; BG = '#E7E0D0'; BRZ = '#A98752'

def svg(w, h, body, title):
    hatch = (f'<pattern id="h" width="6" height="6" patternUnits="userSpaceOnUse" patternTransform="rotate(45)">'
             f'<line x1="0" y1="0" x2="0" y2="6" stroke="{INK}" stroke-width=".5" opacity=".35"/></pattern>'
             f'<pattern id="h2" width="4" height="4" patternUnits="userSpaceOnUse"><line x1="0" y1="0" x2="4" y2="0" stroke="{INK}" stroke-width=".45" opacity=".3"/></pattern>')
    return (f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {w} {h}" preserveAspectRatio="xMidYMid slice"><title>{title}</title>'
            f'<defs>{hatch}</defs><rect width="{w}" height="{h}" fill="{BG}"/>'
            f'<g fill="none" stroke="{INK}" stroke-width="1.1" stroke-linecap="square">{body}</g>'
            f'<rect x="14" y="14" width="{w-28}" height="{h-28}" fill="none" stroke="{BRZ}" stroke-width="1"/></svg>')

def facade():
    w, h = 1000, 1200
    b = []
    # sky hatching
    b.append(f'<rect x="0" y="0" width="{w}" height="430" fill="url(#h2)" stroke="none" opacity=".6"/>')
    # dome
    b.append('<path d="M380 300 Q500 150 620 300" stroke-width="1.6"/><path d="M400 300 Q500 180 600 300"/>')
    for i in range(9):
        x = 400 + i * 25
        b.append(f'<path d="M{x} 300 Q{500 + (x-500)*0.4} {200 + abs(x-500)*0.3} 500 186" opacity=".5"/>')
    b.append('<rect x="470" y="150" width="60" height="36"/><path d="M500 110 V150"/><rect x="360" y="300" width="280" height="40"/>')
    # pediment
    b.append('<path d="M150 470 L500 340 L850 470 Z" stroke-width="1.8"/><path d="M190 462 L500 352 L810 462"/>')
    b.append('<path d="M500 380 L516 400 L500 420 L484 400 Z" fill="#A98752" stroke="none"/>')
    b.append('<rect x="140" y="470" width="720" height="34" stroke-width="1.5"/><rect x="150" y="504" width="700" height="18"/>')
    for i in range(30):
        b.append(f'<path d="M{160+i*23.3} 504 v18" opacity=".6"/>')
    # columns
    for i in range(8):
        x = 175 + i * 92
        b.append(f'<rect x="{x}" y="522" width="52" height="14"/><rect x="{x+6}" y="536" width="40" height="400" fill="url(#h)" />')
        for f in range(4):
            b.append(f'<path d="M{x+12+f*9} 540 V932" opacity=".55"/>')
        b.append(f'<rect x="{x}" y="936" width="52" height="16"/>')
    # door shadows between central columns
    b.append('<rect x="458" y="640" width="84" height="296" fill="url(#h)" stroke-width="1.4"/>')
    # steps
    for i in range(7):
        y = 952 + i * 22
        b.append(f'<path d="M{120-i*14} {y} H{880+i*14}" stroke-width="1.2"/>')
    # flagpoles without national colours
    for x in (70, 930):
        b.append(f'<path d="M{x} 1110 V420" stroke-width="1.6"/><circle cx="{x}" cy="414" r="5"/>')
    b.append('<path d="M70 430 q40 18 80 0 v60 q-40 18 -80 0 z" fill="url(#h)"/><path d="M930 430 q-40 18 -80 0 v60 q40 18 80 0 z" fill="url(#h)"/>')
    return svg(w, h, ''.join(b), 'Façade néoclassique, planche gravée')

def conference():
    w, h = 1400, 900
    b = []
    vx, vy = 700, 330
    # room perspective
    b.append(f'<path d="M0 0 L{vx-260} {vy-170} M1400 0 L{vx+260} {vy-170} M0 900 L{vx-260} {vy+170} M1400 900 L{vx+260} {vy+170}"/>')
    b.append(f'<rect x="{vx-260}" y="{vy-170}" width="520" height="340" stroke-width="1.4"/>')
    # windows back wall
    for i in range(4):
        x = vx - 230 + i * 125
        b.append(f'<rect x="{x}" y="{vy-140}" width="85" height="220" fill="url(#h2)"/><path d="M{x+42} {vy-140} V{vy+80} M{x} {vy-30} H{x+85}"/>')
        b.append(f'<path d="M{x} {vy-140} q42 -30 85 0"/>')
    # side windows in perspective
    for i in range(3):
        t = 0.2 + i * 0.25
        x1 = t * (vx - 260); y1 = t * (vy - 170); x2 = x1; 
        b.append(f'<path d="M{x1:.0f} {y1+60:.0f} L{x1:.0f} {900 - t*(900-vy-170) - 120:.0f}" opacity=".6"/>')
        xr = 1400 - x1
        b.append(f'<path d="M{xr:.0f} {y1+60:.0f} L{xr:.0f} {900 - t*(900-vy-170) - 120:.0f}" opacity=".6"/>')
    # chandeliers
    for x in (480, 700, 920):
        b.append(f'<path d="M{x} 0 V90"/><ellipse cx="{x}" cy="105" rx="44" ry="10"/><path d="M{x-44} 105 q44 40 88 0"/>')
    # long table
    b.append(f'<path d="M560 520 L840 520 L1080 860 L320 860 Z" stroke-width="1.8" fill="url(#h2)"/>')
    b.append('<path d="M700 520 V860" opacity=".5"/>')
    # chairs both sides
    for i in range(7):
        t = i / 6
        yl = 540 + t * 300
        xl = 560 - t * 240 - 30
        xr = 840 + t * 240 + 30
        s = 14 + t * 22
        b.append(f'<rect x="{xl - s:.0f}" y="{yl - s*1.6:.0f}" width="{s*1.3:.0f}" height="{s*2.2:.0f}"/>')
        b.append(f'<rect x="{xr - s*0.3:.0f}" y="{yl - s*1.6:.0f}" width="{s*1.3:.0f}" height="{s*2.2:.0f}"/>')
        # place cards / documents
        b.append(f'<rect x="{560 - t*240 + 18:.0f}" y="{yl:.0f}" width="{10+t*16:.0f}" height="{6+t*8:.0f}" fill="#A98752" stroke="none" opacity=".8"/>')
        b.append(f'<rect x="{840 + t*240 - 28 - t*16:.0f}" y="{yl:.0f}" width="{10+t*16:.0f}" height="{6+t*8:.0f}" fill="#A98752" stroke="none" opacity=".8"/>')
    # floor lines
    for i in range(9):
        x = -200 + i * 225
        b.append(f'<path d="M{vx} {vy+170} L{x} 900" opacity=".25"/>')
    return svg(w, h, ''.join(b), 'Salle de conférence institutionnelle, planche gravée')

def ceremony():
    w, h = 1400, 900
    b = []
    # arcade of arches
    for i in range(5):
        x = 120 + i * 240
        b.append(f'<path d="M{x} 760 V330 A120 120 0 0 1 {x+240} 330 V760" stroke-width="1.4"/>')
        b.append(f'<path d="M{x+20} 760 V340 A100 100 0 0 1 {x+220} 340 V760" opacity=".5"/>')
        b.append(f'<rect x="{x-14}" y="320" width="28" height="440" fill="url(#h)"/>')
    b.append('<rect x="1066" y="320" width="28" height="440" fill="url(#h)"/>')
    b.append('<rect x="80" y="180" width="1240" height="40" stroke-width="1.5"/><path d="M80 230 H1320"/>')
    for i in range(41):
        b.append(f'<path d="M{90+i*30} 180 v40" opacity=".5"/>')
    # carpet in perspective
    b.append('<path d="M640 760 L760 760 L900 900 L500 900 Z" fill="url(#h)" stroke-width="1.5"/>')
    # lectern at end
    b.append('<path d="M672 690 L728 690 L720 760 L680 760 Z" stroke-width="1.5"/><path d="M664 690 H736"/>')
    # floor tiles
    for i in range(12):
        b.append(f'<path d="M0 {770+i*12} H1400" opacity="{0.35-i*0.02:.2f}"/>')
    # blank banners
    for x in (300, 1100):
        b.append(f'<path d="M{x-40} 250 H{x+40} V420 L{x} 450 L{x-40} 420 Z" fill="url(#h2)"/>')
        b.append(f'<path d="M{x} 300 l10 12 l-10 12 l-10 -12 z" fill="#A98752" stroke="none"/>')
    return svg(w, h, ''.join(b), 'Galerie de cérémonie, planche gravée')

def amphitheatre():
    w, h = 1400, 900
    b = []
    b.append('<rect x="500" y="110" width="400" height="230" fill="url(#h2)" stroke-width="1.5"/><path d="M520 140 H760 M520 170 H700 M520 200 H820 M520 230 H660" opacity=".7"/>')
    b.append('<path d="M640 360 L700 360 L694 450 L646 450 Z" stroke-width="1.4"/>')
    for i in range(8):
        rx = 260 + i * 95
        ry = 70 + i * 26
        y = 470 + i * 50
        b.append(f'<path d="M{700-rx} {y} A{rx} {ry} 0 0 0 {700+rx} {y}" stroke-width="1.2"/>')
        # seats as small marks
        n = 10 + i * 4
        for k in range(n):
            a = math.pi * (k + 0.5) / n
            sx = 700 - rx * math.cos(a)
            sy = y + ry * math.sin(a) - 14
            b.append(f'<rect x="{sx-6:.0f}" y="{sy:.0f}" width="12" height="10" opacity=".7"/>')
    return svg(w, h, ''.join(b), 'Amphithéâtre de formation, planche gravée')

def briefing():
    w, h = 1400, 900
    b = []
    # top view table with exercise plan
    b.append('<rect x="330" y="230" width="740" height="440" stroke-width="2" fill="url(#h2)"/>')
    b.append('<rect x="430" y="300" width="540" height="300" fill="#E7E0D0" stroke-width="1.4"/>')
    for i in range(1, 9):
        b.append(f'<path d="M{430+i*60} 300 V600" opacity=".35"/>')
    for i in range(1, 5):
        b.append(f'<path d="M430 {300+i*60} H970" opacity=".35"/>')
    b.append('<path d="M470 560 C560 420 680 520 760 400 S900 340 940 330" stroke-width="2" stroke-dasharray="1 0"/>')
    b.append('<path d="M760 400 l12 12 l-12 12 l-12 -12 z" fill="#A98752" stroke="none"/>')
    b.append('<rect x="520" y="340" width="70" height="44" stroke-width="1.3"/><rect x="820" y="480" width="90" height="60" stroke-width="1.3"/>')
    # chairs
    for i in range(6):
        x = 380 + i * 120
        b.append(f'<rect x="{x}" y="170" width="70" height="42" rx="4"/><rect x="{x}" y="688" width="70" height="42" rx="4"/>')
    for i in range(3):
        y = 290 + i * 120
        b.append(f'<rect x="270" y="{y}" width="42" height="70" rx="4"/><rect x="1088" y="{y}" width="42" height="70" rx="4"/>')
    # documents scattered
    for (x, y, r) in ((360, 250, -8), (1000, 620, 6), (980, 250, 10), (380, 610, -4)):
        b.append(f'<rect x="{x}" y="{y}" width="46" height="60" transform="rotate({r} {x} {y})" fill="#E7E0D0"/>')
    return svg(w, h, ''.join(b), 'Exercice de coordination sur table, planche gravée')

def delegation():
    w, h = 1400, 900
    b = []
    b.append('<rect x="0" y="0" width="1400" height="300" fill="url(#h2)" stroke="none" opacity=".5"/>')
    # colonnade in perspective
    for i in range(10):
        t = i / 9
        x = 120 + t * 520
        top = 230 + t * 150
        bot = 760 - t * 160
        wcol = 46 - t * 30
        b.append(f'<rect x="{x:.0f}" y="{top:.0f}" width="{wcol:.0f}" height="{bot-top:.0f}" fill="url(#h)"/>')
    b.append('<path d="M100 220 L660 380 M100 200 L660 370 M100 770 L660 605"/>')
    # flagpoles row without colours
    for i in range(5):
        x = 820 + i * 110
        b.append(f'<path d="M{x} 800 V250" stroke-width="1.6"/><circle cx="{x}" cy="244" r="5"/>')
        b.append(f'<path d="M{x} 262 q36 14 72 0 v54 q-36 14 -72 0 z" fill="url(#h2)"/>')
    # pavement
    for i in range(10):
        b.append(f'<path d="M0 {800+i*10} H1400" opacity="{0.4-i*0.03:.2f}"/>')
    b.append('<path d="M700 900 L700 600" opacity=".4"/>')
    return svg(w, h, ''.join(b), 'Cour d\'honneur et mâts, planche gravée')

plates = {
    'hero': facade, 'conference': conference, 'ceremony': ceremony,
    'classroom': amphitheatre, 'briefing': briefing, 'delegation': delegation,
}
os.makedirs(OUT, exist_ok=True)
for name, fn in plates.items():
    with open(os.path.join(OUT, name + '.svg'), 'w') as f:
        f.write(fn())
print('ok', list(plates))
