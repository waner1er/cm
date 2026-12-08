"""Univers Station : l'espace vu depuis la console de bord (plaques crème, contours noirs, cyan et ambre)."""
import math
import random
from outils import n, lisse, tube, etoile

FOND = "#2A2E35"
CREME = "#ECE5D3"
CREME_OMBRE = "#CFC6B0"
CYAN = "#4CC7CF"
AMBRE = "#FFB547"
ROUGE = "#E5484D"
BLEU = "#3D7BE0"
VIOLET = "#7B4BC8"
ORANGE = "#F0812E"
VERT = "#3FA34D"
JAUNE = "#F2C230"
GRIS = "#9AA0A8"
GRIS_FONCE = "#5B616B"
TRAIT = "#16181C"


def planete():
    svg = f'<path d="M8,84 A112,30 0 0 1 232,84 L206,84 A86,20 0 0 0 34,84 Z" fill="{CREME}"/>'
    svg += f'<circle cx="120" cy="80" r="56" fill="{AMBRE}"/>'
    svg += f'<path d="M71.5,52 Q120,62 168.5,52 L172.3,60 Q120,72 67.7,60 Z" fill="{ORANGE}" stroke="none"/>'
    svg += f'<path d="M66.3,96 Q120,108 173.7,96 L168.5,108 Q120,120 71.5,108 Z" fill="{ORANGE}" stroke="none"/>'
    svg += f'<path d="M150,34 A56,56 0 0 1 150,126 A44,56 0 0 0 150,34 Z" fill="{ORANGE}" opacity=".45" stroke="none"/>'
    svg += f'<circle cx="120" cy="80" r="56" fill="none"/>'
    svg += f'<path d="M8,84 A112,30 0 0 0 232,84 L206,84 A86,20 0 0 1 34,84 Z" fill="{CREME}"/>'
    svg += f'<path class="fin" d="M21,84 A99,25 0 0 0 219,84" stroke="{CYAN}"/>'
    return "0 0 240 160", svg


def lune():
    svg = f'<circle cx="70" cy="70" r="62" fill="{CREME}"/>'
    svg += f'<path d="M70,8 A62,62 0 0 1 70,132 A40,62 0 0 0 70,8 Z" fill="{CREME_OMBRE}" stroke="none"/>'
    for x, y, r in ((46, 50, 12), (82, 94, 9), (38, 96, 7), (90, 40, 6), (64, 72, 4)):
        svg += f'<circle cx="{x}" cy="{y}" r="{r}" fill="{CREME_OMBRE}" class="fin"/>'
    svg += '<circle cx="70" cy="70" r="62" fill="none"/>'
    return "0 0 140 140", svg


def fusee():
    svg = f'<g class="anim-flamme"><path d="M44,166 C42,190 54,214 60,236 C66,214 78,190 76,166 Z" fill="{AMBRE}"/>'
    svg += f'<path d="M52,166 C52,184 56,198 60,212 C64,198 68,184 68,166 Z" fill="#FFF1C9" stroke="none"/></g>'
    svg += f'<path d="M30,112 L8,166 L10,180 L34,158 Z" fill="{ROUGE}"/><path d="M90,112 L112,166 L110,180 L86,158 Z" fill="{ROUGE}"/>'
    svg += f'<path d="M40,150 L80,150 L75,168 L45,168 Z" fill="{GRIS_FONCE}"/>'
    svg += f'<path d="M60,10 C86,36 92,80 90,152 L30,152 C28,80 34,36 60,10 Z" fill="{CREME}"/>'
    svg += f'<path d="M60,10 C74,24 80,38 83,52 L37,52 C40,38 46,24 60,10 Z" fill="{ROUGE}"/>'
    svg += f'<path class="fin" d="M30,132 L90,132"/>'
    svg += f'<circle cx="60" cy="88" r="17" fill="{GRIS}"/><circle cx="60" cy="88" r="11" fill="{CYAN}"/>'
    svg += f'<path class="fin" d="M54,82 A8,8 0 0 1 62,79" stroke="{CREME}"/>'
    svg += f'<path d="M58,152 L58,120 L62,120 L62,152 Z" fill="{ROUGE}" stroke="none"/>'
    return "0 0 120 240", svg


def satellite():
    svg = '<path class="fin" d="M76,60 L86,60 M134,60 L144,60"/>'
    for x in (6, 144):
        svg += f'<rect x="{x}" y="42" width="70" height="36" rx="2" fill="{CYAN}"/>'
        svg += f'<path class="fin" d="M{x + 23},42 L{x + 23},78 M{x + 47},42 L{x + 47},78 M{x},60 L{x + 70},60"/>'
    svg += f'<rect x="86" y="34" width="48" height="52" rx="6" fill="{CREME}"/>'
    svg += f'<rect x="94" y="44" width="32" height="14" rx="2" fill="{AMBRE}"/>'
    svg += f'<circle cx="96" cy="76" r="2" fill="{TRAIT}" stroke="none"/><circle cx="124" cy="76" r="2" fill="{TRAIT}" stroke="none"/>'
    svg += f'<path d="M110,34 L110,20"/><path d="M92,14 Q110,30 128,14 Z" fill="{GRIS}"/><circle cx="110" cy="10" r="3" fill="{CREME}"/>'
    svg += f'<circle class="anim-clignote" cx="110" cy="94" r="4.5" fill="{ROUGE}"/><path class="fin" d="M110,86 L110,90"/>'
    return "0 0 220 110", svg


def etoile4():
    return "0 0 40 40", f'<path d="{etoile(20, 20, 18, 0.26)}" fill="{CREME}" class="fin"/>'


def asteroide():
    points = [(12, 34), (18, 14), (38, 6), (60, 12), (72, 28), (66, 48), (46, 58), (22, 54)]
    svg = f'<path d="{lisse(points)}" fill="{GRIS}"/>'
    svg += f'<circle cx="32" cy="26" r="7" fill="{GRIS_FONCE}" class="fin"/><circle cx="54" cy="38" r="5" fill="{GRIS_FONCE}" class="fin"/><circle cx="30" cy="44" r="3.5" fill="{GRIS_FONCE}" class="fin"/>'
    return "0 0 80 64", svg


def astronaute():
    svg = f'<rect x="34" y="68" width="72" height="66" rx="8" fill="{GRIS}"/>'
    svg += f'<path d="{tube(((56, 126), (54, 140), (50, 150), (48, 158)), lambda t: 11)}" fill="{CREME}"/>'
    svg += f'<path d="{tube(((84, 126), (88, 140), (94, 148), (98, 156)), lambda t: 11)}" fill="{CREME}"/>'
    svg += f'<ellipse cx="46" cy="162" rx="14" ry="8" fill="{GRIS_FONCE}"/><ellipse cx="102" cy="160" rx="14" ry="8" fill="{GRIS_FONCE}" transform="rotate(20 102 160)"/>'
    svg += f'<rect x="42" y="72" width="56" height="62" rx="16" fill="{CREME}"/>'
    svg += f'<rect x="56" y="90" width="28" height="18" rx="3" fill="{GRIS_FONCE}"/>'
    svg += f'<circle cx="63" cy="99" r="3" fill="{ROUGE}" stroke="none"/><circle cx="70.5" cy="99" r="3" fill="{AMBRE}" stroke="none"/><circle cx="78" cy="99" r="3" fill="{CYAN}" stroke="none"/>'
    svg += f'<path d="{tube(((48, 88), (32, 80), (22, 62), (24, 46)), lambda t: 10)}" fill="{CREME}"/>'
    svg += f'<path d="{tube(((92, 88), (110, 96), (118, 108), (118, 120)), lambda t: 10)}" fill="{CREME}"/>'
    svg += f'<circle cx="24" cy="40" r="10" fill="{CREME}"/><circle cx="118" cy="126" r="10" fill="{CREME}"/>'
    svg += f'<circle cx="70" cy="42" r="32" fill="{CREME}"/>'
    svg += f'<rect x="46" y="27" width="48" height="36" rx="17" fill="{CYAN}"/>'
    svg += f'<path class="fin" d="M54,40 Q56,32 64,31" stroke="{CREME}"/>'
    svg += f'<rect x="64" y="8" width="12" height="6" rx="2" fill="{ROUGE}"/>'
    return "0 0 140 172", svg


def comete():
    svg = f'<path d="M238,44 C180,30 100,26 8,44 C100,50 170,62 238,70 Z" fill="{CYAN}" opacity=".55" stroke="none"/>'
    svg += f'<path d="M240,50 C200,44 150,44 80,52 C150,58 200,62 240,64 Z" fill="{CREME}" opacity=".75" stroke="none"/>'
    svg += '<path class="pointilles" d="M30,62 L120,58 M60,36 L150,40" stroke="#ECE5D3"/>'
    svg += f'<circle cx="250" cy="57" r="22" fill="{AMBRE}" opacity=".3" stroke="none"/>'
    svg += f'<circle cx="250" cy="57" r="13" fill="{AMBRE}"/>'
    return "0 0 290 112", svg


SYMBOLES = {
    "planete": planete,
    "lune": lune,
    "fusee": fusee,
    "satellite": satellite,
    "etoile": etoile4,
    "asteroide": asteroide,
    "astronaute": astronaute,
    "comete": comete,
}


def u(nom, x, y, l, h, extra=""):
    return f'<use href="#station-{nom}" x="{n(x)}" y="{n(y)}" width="{n(l)}" height="{n(h)}"{extra}/>'


def ciel(graine, largeur, hauteur, etoiles, points, eviter=()):
    """Étoiles qui scintillent (décalées) et petits points fixes, hors des zones `eviter` (x, y, rayon)."""
    hasard = random.Random(graine)
    svg = ""

    def libre(x, y, marge):
        return all(math.hypot(x - ex, y - ey) > r + marge for ex, ey, r in eviter)

    poses = 0
    while poses < etoiles:
        x, y, t = hasard.uniform(10, largeur - 10), hasard.uniform(10, hauteur), hasard.choice((14, 18, 24))
        if libre(x, y, t):
            retard = hasard.uniform(0, 3)
            svg += f'<g class="anim-scintille" style="--retard: -{retard:.1f}s">' + u("etoile", x - t / 2, y - t / 2, t, t) + "</g>"
            poses += 1
    for _ in range(points):
        x, y = hasard.uniform(4, largeur - 4), hasard.uniform(4, hauteur)
        if libre(x, y, 3):
            couleur = hasard.choice((CREME, CREME, CYAN, AMBRE))
            svg += f'<circle cx="{n(x)}" cy="{n(y)}" r="{hasard.choice((1.4, 1.8, 2.4))}" fill="{couleur}" stroke="none"/>'
    return svg


def terre():
    svg = f'<circle cx="70" cy="1190" r="322" fill="{CYAN}" opacity=".22" stroke="none"/>'
    svg += f'<circle cx="70" cy="1190" r="306" fill="{BLEU}"/>'
    svg += f'<path d="{lisse([(-30, 930), (10, 904), (60, 900), (84, 926), (70, 956), (30, 970), (0, 1000), (-40, 990)])}" fill="{VERT}"/>'
    svg += f'<path d="{lisse([(150, 930), (196, 920), (236, 946), (214, 976), (226, 1004), (170, 1004), (150, 970)])}" fill="{VERT}"/>'
    svg += f'<path d="M-20,958 Q40,946 110,960 Q150,968 200,960" stroke="{CREME}" stroke-width="7" fill="none" opacity=".85"/>'
    svg += f'<path d="M80,990 Q150,980 250,990" stroke="{CREME}" stroke-width="6" fill="none" opacity=".85"/>'
    svg += '<circle cx="70" cy="1190" r="306" fill="none"/>'
    return svg


def sol(x0, x1, y, graine):
    """Sol lunaire : bande grise ondulée et cratères."""
    hasard = random.Random(graine)
    points = [(x0 - 20, y + 6)]
    x = x0
    while x < x1:
        x += hasard.uniform(60, 110)
        points.append((x, y + hasard.uniform(-8, 8)))
    d = lisse(points, close=False) + f" L{n(x1 + 20)},{n(y + 200)} L{n(x0 - 20)},{n(y + 200)} Z"
    svg = f'<path d="{d}" fill="{GRIS_FONCE}"/>'
    x = x0 + 30
    while x < x1 - 20:
        r = hasard.uniform(10, 22)
        svg += f'<ellipse cx="{n(x)}" cy="{n(y + 24 + hasard.uniform(0, 14))}" rx="{n(r)}" ry="{n(r * 0.32)}" fill="#474C55" class="fin"/>'
        x += hasard.uniform(90, 170)
    return svg


GAUCHE = "".join([
    ciel(3, 360, 860, 9, 26, eviter=((160, 200, 130), (190, 525, 110), (270, 670, 40), (60, 730, 40))),
    u("planete", 40, 120, 240, 160),
    '<g class="anim-flotte">' + u("satellite", 84, 470, 200, 100) + "</g>",
    '<g class="anim-flotte anim-flotte--lent">' + u("asteroide", 240, 646, 64, 51) + "</g>",
    u("asteroide", 40, 714, 44, 35),
    terre(),
])

DROITE = "".join([
    ciel(7, 360, 880, 9, 26, eviter=((250, 180, 80), (170, 560, 130), (110, 840, 100), (70, 400, 40))),
    u("lune", 180, 110, 140, 140),
    u("asteroide", 46, 380, 56, 45),
    '<g transform="rotate(16 170 560)">' + u("fusee", 110, 440, 120, 240) + "</g>",
    sol(0, 360, 930, 11),
    '<g class="anim-flotte anim-flotte--lent">' + u("astronaute", 40, 720, 130, 160) + "</g>",
])

BANDE = "".join([
    ciel(5, 1200, 170, 12, 40, eviter=((105, 90, 60), (350, 80, 100), (600, 70, 90), (815, 100, 70), (995, 65, 50), (1130, 84, 40))),
    sol(0, 1200, 184, 13),
    u("fusee", 60, 6, 90, 180),
    u("planete", 260, 24, 180, 120),
    '<g class="anim-flotte">' + u("satellite", 520, 30, 160, 80) + "</g>",
    '<g class="anim-flotte anim-flotte--lent">' + u("astronaute", 760, 30, 110, 136) + "</g>",
    u("lune", 950, 20, 90, 90),
    u("asteroide", 1100, 60, 60, 48),
])

VOL = u("comete", 0, 0, 290, 112)
