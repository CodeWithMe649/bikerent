#!/usr/bin/env python3
"""Draws docs/ERD.svg (crow's-foot notation) from the BikeRent schema. Render to PNG with any browser/wkhtmltoimage."""
import os
ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
W, H = 1240, 920
HEAD, ROW, PADB = 36, 24, 8
ENT = {
 'users':        (40, 40,  [('user_id','PK'),('first_name',''),('middle_name',''),('last_name',''),('birth_date',''),('email',''),('mobile_no',''),('password_hash',''),('id_type',''),('id_number',''),('address',''),('role',''),('status',''),('created_at','')]),
 'rentals':      (480, 40, [('rental_id','PK'),('user_id','FK'),('bike_id','FK'),('start_time',''),('due_time',''),('end_time',''),('hours_booked',''),('rate_applied',''),('late_fee',''),('damage_fee',''),('total_amount',''),('return_condition',''),('status','')]),
 'bicycles':     (920, 40, [('bike_id','PK'),('brand',''),('model_name',''),('category',''),('hourly_rate',''),('late_fee_per_hour',''),('color',''),('photo',''),('status',''),('created_at','')]),
 'payments':     (480, 520,[('payment_id','PK'),('rental_id','FK'),('processed_by','FK'),('payment_type',''),('reference_no',''),('amount',''),('paid_at',''),('status','')]),
 'issue_reports':(920, 520,[('report_id','PK'),('user_id','FK'),('bike_id','FK'),('rental_id','FK'),('issue_type',''),('description',''),('severity',''),('reported_at',''),('resolved_at',''),('status','')]),
}
EW = 270
def box(n):
    x, y, rows = ENT[n]; return x, y, EW, HEAD + len(rows) * ROW + PADB
def row_y(n, field):
    x, y, rows = ENT[n]; i = [r[0] for r in rows].index(field); return y + HEAD + i * ROW + ROW / 2

out = [f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {W} {H}" width="{W}" height="{H}" font-family="Arial, Helvetica, sans-serif">',
       f'<rect width="{W}" height="{H}" fill="#fff"/>',
       '<text x="40" y="26" font-size="15" font-weight="700" fill="#111">BikeRent - Entity Relationship Diagram (MySQL / InnoDB)</text>']
for n, (x, y, rows) in ENT.items():
    _, _, w, h = box(n)
    out.append(f'<rect x="{x}" y="{y}" width="{w}" height="{h}" rx="3" fill="#fff" stroke="#222" stroke-width="2"/>')
    out.append(f'<rect x="{x}" y="{y}" width="{w}" height="{HEAD}" rx="3" fill="#FFE29A" stroke="#222" stroke-width="2"/>')
    out.append(f'<text x="{x+w/2}" y="{y+23}" text-anchor="middle" font-size="16" font-weight="700" fill="#111">{n}</text>')
    for i, (f, k) in enumerate(rows):
        ry = y + HEAD + i * ROW
        if i: out.append(f'<line x1="{x}" y1="{ry}" x2="{x+w}" y2="{ry}" stroke="#d6d6d6" stroke-width="1"/>')
        out.append(f'<text x="{x+12}" y="{ry+16}" font-size="13" fill="#111"{" font-weight=\"700\"" if k=="PK" else ""}>{f}</text>')
        if k: out.append(f'<text x="{x+w-12}" y="{ry+16}" text-anchor="end" font-size="11" font-weight="700" fill="{"#B45309" if k=="PK" else "#1D4ED8"}">{k}</text>')

def poly(pts):
    out.append('<polyline fill="none" stroke="#222" stroke-width="1.6" points="%s"/>' % ' '.join(f'{a},{b}' for a, b in pts))
def marker(kind, x, y, ux, uy):
    px, py = -uy, ux
    def bar(d, s=7): return f'<line x1="{x+ux*d-px*s:.1f}" y1="{y+uy*d-py*s:.1f}" x2="{x+ux*d+px*s:.1f}" y2="{y+uy*d+py*s:.1f}" stroke="#222" stroke-width="1.8"/>'
    def circ(d): return f'<circle cx="{x+ux*d:.1f}" cy="{y+uy*d:.1f}" r="5" fill="#fff" stroke="#222" stroke-width="1.6"/>'
    def crow():
        s = ''
        for k in (-9, 0, 9): s += f'<line x1="{x+ux*16:.1f}" y1="{y+uy*16:.1f}" x2="{x+px*k:.1f}" y2="{y+py*k:.1f}" stroke="#222" stroke-width="1.6"/>'
        return s
    if kind == 'one': out.append(bar(10) + bar(17))
    elif kind == 'zero_many': out.append(crow() + circ(26))
    elif kind == 'zero_one': out.append(bar(10) + circ(21))
def label(t, x, y, anchor='middle'):
    out.append(f'<text x="{x}" y="{y}" text-anchor="{anchor}" font-size="12" font-style="italic" fill="#444" stroke="#fff" stroke-width="4" paint-order="stroke">{t}</text>')

ux_, uy_, uw, uh = box('users'); rx_, ry_, rw, rh = box('rentals'); bx_, by_, bw, bh = box('bicycles')
px_, py_, pw, ph = box('payments'); ix_, iy_, iw, ih = box('issue_reports')
# 1 users 1 — 0..* rentals
y1, y2 = row_y('users', 'user_id'), row_y('rentals', 'user_id')
poly([(ux_+uw, y1), (395, y1), (395, y2), (rx_, y2)]); marker('one', ux_+uw, y1, 1, 0); marker('zero_many', rx_, y2, -1, 0); label('rents', 352, y1-8)
# 2 bicycles 1 — 0..* rentals
y1, y2 = row_y('bicycles', 'bike_id'), row_y('rentals', 'bike_id')
poly([(bx_, y1), (835, y1), (835, y2), (rx_+rw, y2)]); marker('one', bx_, y1, -1, 0); marker('zero_many', rx_+rw, y2, 1, 0); label('is rented in', 878, y1-8)
# 3 rentals 1 — 0..1 payments
x = rx_ + rw/2
poly([(x, ry_+rh), (x, py_)]); marker('one', x, ry_+rh, 0, 1); marker('zero_one', x, py_, 0, -1); label('is paid by', x+46, (ry_+rh+py_)/2+4)
# 4 users 1 — 0..* payments (cashier)
y1, y2 = ry_+240, row_y('payments', 'processed_by')
poly([(ux_+uw, y1), (395, y1), (395, y2), (px_, y2)]); marker('one', ux_+uw, y1, 1, 0); marker('zero_many', px_, y2, -1, 0); label('processes', 352, y1-8)
# 5 bicycles 1 — 0..* issue_reports
x = bx_ + bw/2
poly([(x, by_+bh), (x, iy_)]); marker('one', x, by_+bh, 0, 1); marker('zero_many', x, iy_, 0, -1); label('has', x+22, (by_+bh+iy_)/2+4)
# 6 users 1 — 0..* issue_reports (reporter)
x1, x2 = ux_ + 130, ix_ + 140; yb = 860
poly([(x1, uy_+uh), (x1, yb), (x2, yb), (x2, iy_+ih)]); marker('one', x1, uy_+uh, 0, 1); marker('zero_many', x2, iy_+ih, 0, 1); label('reports', (x1+x2)/2, yb-8)
# 7 rentals 0..1 — 0..* issue_reports (optional link)
y1, y2 = ry_+rh-40, row_y('issue_reports', 'rental_id')
poly([(rx_+rw, y1), (835, y1), (835, y2), (ix_, y2)]); marker('zero_one', rx_+rw, y1, 1, 0); marker('zero_many', ix_, y2, -1, 0); label('may relate to', 846, (y1+y2)/2, 'start')
# legend
lx, ly = 40, 900
out.append(f'<text x="{lx}" y="{ly}" font-size="12" fill="#444">PK = primary key (alphanumeric, e.g. USR20260001)    FK = foreign key    ||  exactly one    o|  zero or one    o&lt;  zero or many</text>')
out.append('</svg>')
svg = '\n'.join(out)
os.makedirs(os.path.join(ROOT, 'docs'), exist_ok=True)
open(os.path.join(ROOT, 'docs', 'ERD.svg'), 'w', encoding='utf-8').write(svg)
print('ERD.svg written')
