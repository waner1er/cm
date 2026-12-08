"""Univers Inventeurs : laboratoire dessiné à la craie sur un plan d'atelier, liquides aux crayons de couleur."""
import math
from outils import n, poly, engrenage

FOND = "#1C3F7A"
CRAIE = "#F2F5F8"
ENCRE = "#16305C"
VERRE = "#2C5A9E"
JAUNE = "#F5CF45"
ROUGE = "#F47370"
BLEU = "#5AA9F0"
VIOLET = "#B193EE"
ORANGE = "#F79A45"
VERT = "#59C26B"
ROSE = "#F27BB8"
METAL = "#8DA2C0"


def bulles(points, couleur=CRAIE):
    return "".join(
        f'<circle class="anim-bulle" style="--retard: {i * 0.7:.1f}s" cx="{x}" cy="{y}" r="{r}" fill="{couleur}" opacity=".85" stroke="none"/>'
        for i, (x, y, r) in enumerate(points)
    )


def erlenmeyer():
    verre = "M56,12 L84,12 L84,62 L128,170 Q130,180 120,180 L20,180 Q10,180 12,170 L56,62 Z"
    svg = f'<path d="{verre}" fill="{VERRE}" stroke="none"/>'
    svg += f'<path d="M36.4,110 L103.6,110 L128,170 Q130,180 120,180 L20,180 Q10,180 12,170 Z" fill="{VERT}" stroke="none"/>'
    svg += bulles(((60, 160, 5), (82, 150, 4), (70, 134, 3), (52, 128, 2.5)))
    svg += f'<path d="{verre}" fill="none"/><rect x="50" y="4" width="40" height="9" rx="3" fill="{VERRE}"/>'
    svg += '<path class="fin" d="M36.4,110 L103.6,110 M66,90 L74,90 M64,140 L76,140"/>'
    svg += f'<path class="fin" d="M64,30 L64,56" stroke="{BLEU}"/>'
    return "0 0 140 190", svg


def becher():
    verre = "M14,10 L106,10 L100,140 Q100,146 94,146 L26,146 Q20,146 20,140 Z"
    svg = f'<path d="{verre}" fill="{VERRE}" stroke="none"/>'
    svg += f'<path d="M16.8,70 L103.2,70 L100,140 Q100,146 94,146 L26,146 Q20,146 20,140 Z" fill="{BLEU}" stroke="none"/>'
    svg += f'<path d="{verre}" fill="none"/><path d="M14,10 L6,3"/>'
    svg += '<path class="fin" d="M16.8,70 L103.2,70"/>'
    for i, y in enumerate((40, 60, 80, 100, 120)):
        svg += f'<path class="fin" d="M{78 if i % 2 else 84},{y} L96,{y}"/>'
    svg += f'<text x="70" y="44" font-size="11" fill="{CRAIE}" stroke="none" text-anchor="end" class="decor-texte decor-texte--etiquette">200</text>'
    svg += f'<text x="70" y="84" font-size="11" fill="{CRAIE}" stroke="none" text-anchor="end" class="decor-texte decor-texte--etiquette">100</text>'
    return "0 0 120 150", svg


def pipette():
    svg = f'<rect x="25" y="50" width="10" height="144" rx="2" fill="{VERRE}"/>'
    svg += f'<rect x="26.5" y="122" width="7" height="72" fill="{VIOLET}" stroke="none"/>'
    svg += f'<path d="M25,192 L35,192 L31.5,214 L28.5,214 Z" fill="{VIOLET}"/>'
    svg += f'<ellipse cx="30" cy="30" rx="16" ry="24" fill="{ROUGE}"/><path class="fin" d="M22,20 Q24,12 30,10" stroke="{CRAIE}"/>'
    svg += '<path class="fin" d="M35,70 L31,70 M35,90 L31,90 M35,110 L31,110"/>'
    svg += f'<path class="anim-goutte" d="M30,214 C34,222 36,228 30,232 C24,228 26,222 30,214 Z" fill="{VIOLET}"/>'
    return "0 0 60 240", svg


def chauffe():
    svg = f'<rect x="20" y="20" width="8" height="262" rx="2" fill="{METAL}"/>'
    svg += f'<rect x="6" y="280" width="188" height="14" rx="3" fill="{METAL}"/>'
    svg += f'<rect x="28" y="60" width="64" height="8" fill="{METAL}"/><circle cx="96" cy="64" r="7" fill="{METAL}"/>'
    svg += '<path d="M54,194 L40,280 M146,194 L160,280"/>'
    svg += f'<rect x="48" y="186" width="104" height="8" rx="2" fill="{METAL}"/>'
    svg += f'<rect x="90" y="40" width="20" height="64" fill="{VERRE}" stroke="none"/><circle cx="100" cy="138" r="46" fill="{VERRE}" stroke="none"/>'
    svg += f'<path d="M54,140 A46,46 0 0 0 146,140 Z" fill="{ORANGE}" stroke="none"/>'
    svg += bulles(((88, 168, 4), (110, 160, 3.5), (100, 150, 2.5)))
    svg += '<path d="M90,40 L90,95 A46,46 0 1 0 110,95 L110,40" fill="none"/><path class="fin" d="M54,140 L146,140"/>'
    svg += f'<rect x="86" y="34" width="28" height="8" rx="3" fill="{VERRE}"/>'
    svg += f'<rect x="92" y="226" width="16" height="40" fill="{METAL}"/><path d="M78,280 L122,280 L116,262 L84,262 Z" fill="{METAL}"/>'
    svg += f'<g class="anim-flamme anim-flamme--montante"><path d="M100,196 C88,208 88,220 100,226 C112,220 112,208 100,196 Z" fill="{BLEU}"/>'
    svg += f'<path d="M100,206 C95,212 95,219 100,222 C105,219 105,212 100,206 Z" fill="{JAUNE}" stroke="none"/></g>'
    return "0 0 200 300", svg


def portoir():
    svg = f'<rect x="6" y="140" width="168" height="12" rx="2" fill="{ENCRE}"/>'
    svg += f'<rect x="10" y="50" width="8" height="92" fill="{ENCRE}"/><rect x="162" y="50" width="8" height="92" fill="{ENCRE}"/>'
    for i, (x, couleur, niveau) in enumerate(((44, ROSE, 70), (74, JAUNE, 92), (104, VERT, 60), (134, VIOLET, 84))):
        forme = f"M{x - 9},10 L{x - 9},124 A9,9 0 0 0 {x + 9},124 L{x + 9},10"
        svg += f'<path d="{forme} Z" fill="{VERRE}" stroke="none"/>'
        svg += f'<path d="M{x - 9},{niveau} L{x - 9},124 A9,9 0 0 0 {x + 9},124 L{x + 9},{niveau} Z" fill="{couleur}" stroke="none"/>'
        svg += f'<path d="{forme}" fill="none"/><path class="fin" d="M{x - 9},{niveau} L{x + 9},{niveau}"/>'
        svg += f'<path d="M{x - 12},10 L{x + 12},10"/>'
    svg += f'<rect x="6" y="50" width="168" height="14" rx="2" fill="{ENCRE}"/>'
    return "0 0 180 160", svg


def engrenages():
    svg = f'<g class="anim-tourne" style="--duree: 24s"><path d="{engrenage(70, 90, 50, 12, 11)}" fill="{JAUNE}"/>'
    svg += f'<circle cx="70" cy="90" r="30" fill="none" class="fin"/>'
    for k in range(4):
        a = math.radians(45 + 90 * k)
        svg += f'<circle cx="{n(70 + 30 * math.cos(a))}" cy="{n(90 + 30 * math.sin(a))}" r="7" fill="{FOND}"/>'
    svg += f'<circle cx="70" cy="90" r="10" fill="{FOND}"/></g>'
    svg += f'<g class="anim-tourne anim-tourne--inverse" style="--duree: 16s"><path d="{engrenage(148, 46, 30, 8, 7)}" fill="{ROUGE}"/>'
    svg += f'<circle cx="148" cy="46" r="8" fill="{FOND}"/><path class="fin" d="M148,26 L148,34 M148,58 L148,66 M128,46 L136,46 M160,46 L168,46"/></g>'
    return "0 0 200 160", svg


def ampoule():
    svg = '<g class="anim-rayonne">'
    for k in range(9):
        a = math.radians(-200 + k * 27.5)
        x0, y0 = 70 + 54 * math.cos(a), 66 + 54 * math.sin(a)
        x1, y1 = 70 + 68 * math.cos(a), 66 + 68 * math.sin(a)
        svg += f'<path d="M{n(x0)},{n(y0)} L{n(x1)},{n(y1)}" stroke="{JAUNE}" stroke-width="3"/>'
    svg += "</g>"
    svg += f'<path d="M48,122 L44,102 C32,90 26,78 26,64 A44,44 0 1 1 114,64 C114,78 108,90 96,102 L92,122 Z" fill="{JAUNE}"/>'
    svg += f'<path class="fin" d="M58,120 L58,84 L64,72 L70,84 L76,72 L82,84 L82,120" stroke="{ORANGE}"/>'
    svg += f'<path class="fin" d="M46,50 Q50,36 62,30" stroke="{CRAIE}"/>'
    svg += f'<rect x="46" y="122" width="48" height="10" rx="2" fill="{METAL}"/><rect x="49" y="132" width="42" height="10" rx="2" fill="{METAL}"/>'
    svg += f'<rect x="54" y="142" width="32" height="10" rx="2" fill="{METAL}"/><path d="M62,152 L78,152 L74,160 L66,160 Z" fill="{ENCRE}"/>'
    return "0 0 140 170", svg


def avion_papier():
    svg = f'<path class="pointilles" d="M0,74 C40,92 70,40 100,58 S 150,80 176,64" stroke="{CRAIE}"/>'
    svg += f'<path d="M282,46 L176,28 L200,58 Z" fill="{CRAIE}" stroke="{ENCRE}"/>'
    svg += f'<path d="M282,46 L200,58 L194,86 Z" fill="#C9D6E8" stroke="{ENCRE}"/>'
    svg += f'<path d="M282,46 L200,58 L214,70 Z" fill="#AFC0DA" stroke="{ENCRE}"/>'
    return "0 0 290 112", svg


SYMBOLES = {
    "erlenmeyer": erlenmeyer,
    "becher": becher,
    "pipette": pipette,
    "chauffe": chauffe,
    "portoir": portoir,
    "engrenages": engrenages,
    "ampoule": ampoule,
    "avion": avion_papier,
}


def u(nom, x, y, l, h, extra=""):
    return f'<use href="#inventeurs-{nom}" x="{n(x)}" y="{n(y)}" width="{n(l)}" height="{n(h)}"{extra}/>'


def cote(x1, y1, x2, y2, libelle, decalage=14):
    """Ligne de cote d'un plan : traits de rappel, flèches et valeur."""
    dx, dy = x2 - x1, y2 - y1
    longueur = math.hypot(dx, dy)
    ux, uy = dx / longueur, dy / longueur
    px, py = -uy, ux
    fleche = lambda x, y, s: poly([(x, y), (x + s * (ux * 9 + px * 4), y + s * (uy * 9 + py * 4)), (x + s * (ux * 9 - px * 4), y + s * (uy * 9 - py * 4))])
    svg = f'<path class="fin" d="M{n(x1)},{n(y1)} L{n(x2)},{n(y2)}"/>'
    svg += f'<path class="fin" d="M{n(x1 - px * 6)},{n(y1 - py * 6)} L{n(x1 + px * 6)},{n(y1 + py * 6)} M{n(x2 - px * 6)},{n(y2 - py * 6)} L{n(x2 + px * 6)},{n(y2 + py * 6)}"/>'
    svg += f'<path d="{fleche(x1, y1, 1)}" fill="{CRAIE}" class="fin"/><path d="{fleche(x2, y2, -1)}" fill="{CRAIE}" class="fin"/>'
    mx, my = (x1 + x2) / 2 + px * decalage, (y1 + y2) / 2 + py * decalage
    angle = math.degrees(math.atan2(dy, dx))
    if angle > 90 or angle < -90:
        angle += 180
    svg += (f'<text x="{n(mx)}" y="{n(my + 4)}" font-size="13" fill="{CRAIE}" stroke="none" text-anchor="middle" '
            f'class="decor-texte decor-texte--etiquette" transform="rotate({n(angle)} {n(mx)} {n(my)})">{libelle}</text>')
    return svg


def paillasse(x0, x1, y, hauteur=120):
    return (f'<rect x="{x0}" y="{y}" width="{x1 - x0}" height="{hauteur}" fill="{ENCRE}" stroke="none"/>'
            f'<path d="M{x0},{y} L{x1},{y}"/><path class="tirets" d="M{x0},{y + 12} L{x1},{y + 12}"/>')


GAUCHE = "".join([
    u("ampoule", 150, 90, 140, 170),
    cote(124, 90, 124, 260, "170 mm", decalage=-14),
    u("engrenages", 60, 410, 240, 192),
    cote(70, 640, 290, 640, "Ø 120"),
    paillasse(-20, 380, 930),
    u("portoir", 8, 790, 160, 142),
    u("erlenmeyer", 184, 740, 140, 190),
    cote(184, 966, 324, 966, "140 mm"),
])

DROITE = "".join([
    u("engrenages", 14, 150, 120, 96),
    '<g transform="rotate(8 180 250)">' + u("pipette", 150, 130, 60, 240) + "</g>",
    u("becher", 104, 420, 120, 150),
    cote(250, 420, 250, 570, "150 mm"),
    paillasse(-20, 380, 930),
    u("chauffe", 150, 632, 200, 300),
    u("erlenmeyer", 10, 812, 84, 114),
    cote(10, 966, 94, 966, "84"),
])

BANDE = "".join([
    paillasse(-10, 1210, 186, 40),
    u("portoir", 20, 52, 150, 133),
    u("erlenmeyer", 190, 40, 108, 146),
    u("becher", 316, 80, 85, 106),
    '<g transform="rotate(6 360 40)">' + u("pipette", 344, -60, 34, 136) + "</g>",
    u("engrenages", 440, 36, 170, 136),
    u("ampoule", 652, 18, 118, 143),
    u("chauffe", 800, 0, 124, 186),
    u("becher", 950, 104, 66, 82),
    u("erlenmeyer", 1040, 76, 81, 110),
    cote(950, 40, 1180, 40, "230 mm"),
])

VOL = u("avion", 0, 0, 290, 112)
