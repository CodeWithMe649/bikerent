#!/usr/bin/env python3
"""Generates the 105 bike illustrations (assets/img/bikes/bike_001.svg ...) and database/bike_catalog.php.
Run:  python3 tools/make_bikes.py      (only needed if you want to change the catalog)"""
import os, random
ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
OUT = os.path.join(ROOT, 'assets', 'img', 'bikes')
os.makedirs(OUT, exist_ok=True)
random.seed(2026)

COLORS = [('Red','#D7263D'),('Blue','#2D6CDF'),('Teal','#0E9AA7'),('Green','#2E9E5B'),('Orange','#F26B21'),('Yellow','#F2B705'),
          ('Purple','#7A4FCF'),('White','#F1F1EE'),('Silver','#A6ADB5'),('Navy','#1F3A6E'),('Pink','#E95793'),('Black','#2A2B30')]
MODELS = {  # category: (brand, model, hourly rate, wheel radius)
 'Mountain': [('Trek','Marlin 5',180,36),('Cannondale','Trail 8',200,36),('Giant','Talon 3',190,36),('Specialized','Rockhopper',210,36)],
 'Hybrid':   [('Merida','Crossway',160,35),('Specialized','Sirrus',170,35),('Trek','FX 2',165,35)],
 'City':     [('Giant','Escape 3',130,34),('Dahon','Boardwalk',120,27),('Polygon','Heist',125,34)],
}
BG = ['#E7EEE6','#E6ECF3','#F1EBE2','#ECE6F1','#E3F0EE','#F3E8E6']
CATS = ['Mountain','Hybrid','City']

def shade(hx, f):
    r,g,b = int(hx[1:3],16), int(hx[3:5],16), int(hx[5:7],16)
    return '#%02x%02x%02x' % (min(255,int(r*f)), min(255,int(g*f)), min(255,int(b*f)))

def ln(x1,y1,x2,y2,w,col,cap='round'):
    return f'<line x1="{x1:.1f}" y1="{y1:.1f}" x2="{x2:.1f}" y2="{y2:.1f}" stroke="{col}" stroke-width="{w}" stroke-linecap="{cap}"/>'

def tube(x1,y1,x2,y2,w,col):
    return ln(x1,y1,x2,y2,w+2.2,shade(col,.55)) + ln(x1,y1,x2,y2,w,col)

def wheel(cx,cy,R,tw,tire,rim,knobby):
    s = f'<circle cx="{cx}" cy="{cy}" r="{R}" fill="none" stroke="{tire}" stroke-width="{tw}"/>'
    if knobby: s += f'<circle cx="{cx}" cy="{cy}" r="{R}" fill="none" stroke="#55565c" stroke-width="{tw-2}" stroke-dasharray="2.5 3.5"/>'
    s += f'<circle cx="{cx}" cy="{cy}" r="{R-tw/2-1.2}" fill="none" stroke="{rim}" stroke-width="1.8"/>'
    import math
    for k in range(16):
        a = k*math.pi/8
        s += f'<line x1="{cx+4*math.cos(a):.1f}" y1="{cy+4*math.sin(a):.1f}" x2="{cx+(R-tw/2-2)*math.cos(a):.1f}" y2="{cy+(R-tw/2-2)*math.sin(a):.1f}" stroke="#b8bdc4" stroke-width=".7"/>'
    return s + f'<circle cx="{cx}" cy="{cy}" r="4.2" fill="#8d939b" stroke="#4a4d54" stroke-width="1.2"/>'

def bike_svg(n, cat, brand, model, color_name, hexcol, plain=False):
    R = {'Mountain':36,'Hybrid':35,'City':34}[cat]
    if model == 'Boardwalk': R = 27
    Rx, Fx, hy = (96, 224, 128) if model == 'Boardwalk' else (80, 240, 128)
    WB = Fx - Rx
    BB = (Rx + .425*WB, 126); S = (Rx + .34*WB, 76); Ht = (Fx - .175*WB, 74); Hb = (Fx - .14*WB, 92)
    tire = '#1d1d21'; rim = '#c9ced6'
    tw = 7 if cat == 'Mountain' else 4.6
    gum = (n % 5 == 0 and cat != 'Mountain')
    if gum: tire = '#b79a6b'
    saddle = ['#26262a','#5a3d28','#8a6a3b'][n % 3] if cat == 'City' else '#26262a'
    bg = BG[n % 6]
    dark = '#26262a'; fc = hexcol
    gy = hy + R + 3
    out = [f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 200" width="320" height="200" role="img" aria-label="{brand} {model} #{n}, {color_name}">',
           f'<rect width="320" height="200" fill="{bg}"/>',
           f'<rect y="{gy+1}" width="320" height="{200-gy}" fill="{shade(bg,.94)}"/>',
           f'<ellipse cx="{(Rx+Fx)/2}" cy="{gy+2}" rx="{WB/2+34}" ry="5" fill="#000" opacity=".13"/>']
    # fenders behind frame (hybrid + city)
    fend = '#8f949c' if cat == 'Hybrid' else shade(fc, .85)
    if cat in ('Hybrid','City'):
        for cx in (Rx, Fx):
            r2 = R + 6
            out.append(f'<path d="M{cx-r2} {hy-4} A{r2} {r2} 0 0 1 {cx+r2} {hy-4}" fill="none" stroke="{fend}" stroke-width="2.8" stroke-linecap="round"/>')
    out.append(wheel(Rx, hy, R, tw, tire, rim, cat == 'Mountain'))
    out.append(wheel(Fx, hy, R, tw, tire, rim, cat == 'Mountain'))
    # drivetrain
    out.append(f'<circle cx="{Rx}" cy="{hy}" r="6" fill="none" stroke="#55565c" stroke-width="2"/>')
    out.append(ln(BB[0], BB[1]-11, Rx, hy-6, 1.6, '#44444a') + ln(BB[0], BB[1]+11, Rx, hy+6, 1.6, '#44444a'))
    if cat == 'City':
        out.append(f'<path d="M{BB[0]-16} {BB[1]-4} A16 16 0 0 1 {BB[0]+16} {BB[1]-4}" fill="none" stroke="{shade(fc,.8)}" stroke-width="3"/>')
    out.append(f'<circle cx="{BB[0]}" cy="{BB[1]}" r="11" fill="none" stroke="{dark}" stroke-width="2.6"/>')
    # frame
    out.append(tube(Rx, hy, S[0], S[1], 4.6, fc))             # seat stay
    out.append(tube(Rx, hy, BB[0], BB[1], 4.6, fc))           # chain stay
    out.append(tube(BB[0], BB[1], S[0], S[1], 5, fc))         # seat tube
    out.append(tube(BB[0], BB[1], Hb[0], Hb[1], 6.4 if cat != 'City' else 5.6, fc))   # down tube
    if cat == 'City':
        px, py = S[0] + 7, S[1] + 28
        out.append(f'<path d="M{Ht[0]+2} {Ht[1]+14} Q{(Ht[0]+px)/2} {py+16} {px} {py}" fill="none" stroke="{shade(fc,.55)}" stroke-width="7.2" stroke-linecap="round"/>')
        out.append(f'<path d="M{Ht[0]+2} {Ht[1]+14} Q{(Ht[0]+px)/2} {py+16} {px} {py}" fill="none" stroke="{fc}" stroke-width="5" stroke-linecap="round"/>')
    else:
        out.append(tube(S[0], S[1], Ht[0], Ht[1], 5, fc))     # top tube
    out.append(tube(Ht[0], Ht[1]-1, Hb[0], Hb[1], 7.5, shade(fc,.8)))   # head tube
    if model == 'Boardwalk':
        out.append(f'<circle cx="{(Ht[0]+S[0])/2+6:.1f}" cy="{(Ht[1]+S[1])/2+14:.1f}" r="4.2" fill="#c9ced6" stroke="{dark}" stroke-width="1.4"/>')
    # fork
    if cat == 'Mountain':
        mid = (Hb[0] + (Fx-Hb[0])*.45, Hb[1] + (hy-Hb[1])*.45)
        out.append(ln(Hb[0], Hb[1], mid[0], mid[1], 8, dark))
        out.append(ln(mid[0], mid[1], Fx, hy, 4.2, '#9aa0a8'))
        out.append(f'<circle cx="{Fx}" cy="{hy}" r="9.5" fill="none" stroke="#9aa0a8" stroke-width="1.6"/>')
        out.append(ln(Fx+3, hy-12, Fx+3, hy-5, 2.6, '#d8a21a'))
    else:
        out.append(tube(Hb[0], Hb[1], Fx, hy, 4.4, fc))
    # seatpost, saddle
    sx, sy = S[0], S[1]
    out.append(ln(sx, sy, sx-4, sy-17, 3.4, '#9aa0a8'))
    out.append(f'<path d="M{sx-22} {sy-17} Q{sx-4} {sy-25} {sx+14} {sy-19} L{sx+12} {sy-14} Q{sx-6} {sy-15} {sx-22} {sy-13}Z" fill="{saddle}" stroke="{shade(saddle,.6) if saddle!="#26262a" else "#000"}" stroke-width="1"/>')
    # cockpit
    hx, hyy = Ht[0], Ht[1]
    out.append(ln(hx, hyy, hx-4, hyy-19, 4.2, '#9aa0a8'))
    if cat == 'City':
        out.append(f'<path d="M{hx-4} {hyy-19} C{hx-12} {hyy-32} {hx-30} {hyy-30} {hx-36} {hyy-18}" fill="none" stroke="#9aa0a8" stroke-width="3.2" stroke-linecap="round"/>')
        out.append(ln(hx-36, hyy-18, hx-40, hyy-12, 5.5, dark))
        out.append(f'<circle cx="{hx-10}" cy="{hyy-31}" r="4" fill="#d8a21a" stroke="#6b5200" stroke-width="1"/>')
        bx = hx + 4
        out.append(f'<rect x="{bx}" y="{hyy-38}" width="36" height="24" rx="3" fill="#e9d9b4" fill-opacity=".55" stroke="#8a6a3b" stroke-width="2"/>')
        for k in range(1, 6): out.append(ln(bx+k*6, hyy-37, bx+k*6, hyy-15, 1, '#8a6a3b'))
        for k in range(1, 4): out.append(ln(bx+1, hyy-38+k*6, bx+35, hyy-38+k*6, 1, '#8a6a3b'))
    else:
        out.append(ln(hx-16, hyy-19, hx+10, hyy-17, 3.6, '#9aa0a8'))
        out.append(ln(hx-20, hyy-19, hx-14, hyy-19, 6, dark) + ln(hx+8, hyy-17, hx+14, hyy-16.6, 6, dark))
        out.append(ln(hx-4, hyy-21, hx-14, hyy-26, 2, dark))
        if cat == 'Hybrid': out.append(ln(hx+10, hyy-23, hx+10, hyy-15, 3, dark))
    # accessories
    if cat == 'Hybrid':
        rx = Rx - 14
        out.append(f'<path d="M{rx} {hy-R-2} L{S[0]+6} {S[1]+6}" stroke="#7d828a" stroke-width="2.2" fill="none"/>')
        out.append(f'<rect x="{rx-4}" y="{hy-R-6}" width="38" height="5" rx="2" fill="#6f747c"/>')
        out.append(ln(rx+4, hy-R-2, Rx, hy, 1.8, '#7d828a'))
    if cat != 'City' and n % 3 == 0:
        out.append(f'<rect x="{(BB[0]+Hb[0])/2-12:.1f}" y="{(BB[1]+Hb[1])/2-6:.1f}" width="7" height="14" rx="2" fill="{shade(fc,.55)}" stroke="#111" stroke-width=".8" transform="rotate(-8 {(BB[0]+Hb[0])/2:.1f} {(BB[1]+Hb[1])/2:.1f})"/>')
    if n % 4 == 0:
        out.append(f'<rect x="{Hb[0]+3:.1f}" y="{Hb[1]-6:.1f}" width="8" height="5" rx="1.5" fill="#fff6c9" stroke="#8a7a2a" stroke-width="1"/>')
    # pedal
    out.append(ln(BB[0], BB[1], BB[0]-8, BB[1]+17, 3.4, dark))
    out.append(f'<rect x="{BB[0]-16}" y="{BB[1]+15}" width="13" height="4" rx="1.5" fill="#111"/>')
    if not plain:
        out.append(f'<text x="12" y="20" font-family="monospace" font-size="10" letter-spacing="1.5" fill="#6b685f">{cat.upper()}</text>')
        out.append(f'<text x="12" y="190" font-family="monospace" font-size="11" font-weight="700" fill="#2a2a2e">#{n}</text>')
        out.append(f'<text x="308" y="190" text-anchor="end" font-family="monospace" font-size="9" fill="#6b685f">{color_name.upper()}</text>')
    out.append('</svg>')
    return '\n'.join(out)

catalog = []
for n in range(1, 106):
    cat = CATS[n % 3]
    brand, model, rate, _ = random.choice(MODELS[cat])
    cname, chex = COLORS[(n * 5 + random.randint(0, 3)) % len(COLORS)]
    fn = f'bike_{n:03d}.svg'
    open(os.path.join(OUT, fn), 'w', encoding='utf-8').write(bike_svg(n, cat, brand, model, cname, chex))
    catalog.append((brand, f'{model} #{n}', cat, cname, rate, rate // 2, fn))
for cat in CATS:   # placeholders for bikes added later without a photo
    brand, model, rate, _ = MODELS[cat][0]
    open(os.path.join(OUT, f'default_{cat.lower()}.svg'), 'w', encoding='utf-8').write(bike_svg(0, cat, brand, model, 'Grey', '#9AA0A8', plain=True))

with open(os.path.join(ROOT, 'database', 'bike_catalog.php'), 'w', encoding='utf-8') as f:
    f.write("<?php\n// Generated by tools/make_bikes.py - 105 bikes: [brand, model_name, category, color, hourly_rate, late_fee_per_hour, photo]\nreturn [\n")
    for r in catalog: f.write("    [%r, %r, %r, %r, %d, %d, %r],\n" % r)
    f.write("];\n")
print(len(catalog), 'bikes written')
