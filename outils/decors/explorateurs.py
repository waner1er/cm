"""Univers Explorateurs : carnet de terrain dans la jungle (traits vert-noir, aplats)."""
import math
from outils import n, poly, lisse, bezier, tangente, tube, tourner

FOND = "#F4ECDD"
VERT_FONCE = "#1E5A46"
VERT = "#2F7A3B"
VERT_CLAIR = "#6FA04A"
OLIVE = "#93B04E"
KRAFT = "#EADDC2"
TRONC = "#A0703C"
TRONC_FONCE = "#7A4A22"
COCO = "#6B4423"
ORANGE = "#E07A26"
ROUGE = "#C8412D"
JAUNE = "#E2B21E"
ROSE = "#B8396F"
BLEU = "#2F68B8"
CREME = "#FFFDF7"
PEAU = "#E8C9A0"
BRUN = "#8A5A2B"


def feuille(base, angle, longueur, largeur, couleur, nervure=True):
    """Feuille pointue (deux quadratiques) partant de `base`, orientée selon `angle` (degrés)."""
    a = math.radians(angle)
    dx, dy = math.cos(a), math.sin(a)
    px, py = -dy, dx
    bx, by = base
    pointe = (bx + dx * longueur, by + dy * longueur)
    c1 = (bx + dx * longueur * 0.45 + px * largeur, by + dy * longueur * 0.45 + py * largeur)
    c2 = (bx + dx * longueur * 0.45 - px * largeur, by + dy * longueur * 0.45 - py * largeur)
    d = f"M{n(bx)},{n(by)} Q{n(c1[0])},{n(c1[1])} {n(pointe[0])},{n(pointe[1])} Q{n(c2[0])},{n(c2[1])} {n(bx)},{n(by)} Z"
    svg = f'<path d="{d}" fill="{couleur}"/>'
    if nervure:
        fin = (bx + dx * longueur * 0.8, by + dy * longueur * 0.8)
        svg += f'<path class="fin" d="M{n(bx)},{n(by)} L{n(fin[0])},{n(fin[1])}"/>'
    return svg


def palme(courbe, largeur, couleur):
    """Palme de cocotier : nervure courbe et folioles en peigne."""
    gauche, droite = [], []
    pas = 22
    for i in range(pas + 1):
        t = i / pas
        x, y = bezier(*courbe, t)
        tx, ty = tangente(*courbe, t)
        w = largeur * math.sin(math.pi * min(1, t * 1.05 + 0.04)) ** 0.7
        doigt = 1.0 if i % 2 == 0 else 0.42
        recul = 7 if i % 2 == 0 else 0
        for cote, liste in ((1, gauche), (-1, droite)):
            liste.append((x + tx * recul - cote * ty * w * doigt, y + ty * recul + cote * tx * w * doigt))
    contour = poly(gauche + droite[::-1])
    nervure = courbe
    d = f"M{n(nervure[0][0])},{n(nervure[0][1])} C{n(nervure[1][0])},{n(nervure[1][1])} {n(nervure[2][0])},{n(nervure[2][1])} {n(nervure[3][0])},{n(nervure[3][1])}"
    return f'<path d="{contour}" fill="{couleur}"/><path class="fin" d="{d}"/>'


def palmier():
    c = (176, 152)
    trone = ((150, 540), (152, 420), (160, 280), (176, 158))
    largeur_trone = lambda t: 17 - 7 * t
    anneaux = ""
    for t in (0.08, 0.18, 0.28, 0.38, 0.48, 0.58, 0.68, 0.78, 0.88):
        x, y = bezier(*trone, t)
        tx, ty = tangente(*trone, t)
        w = largeur_trone(t) - 1
        a = (x - ty * w, y + tx * w)
        b = (x + ty * w, y - tx * w)
        anneaux += f'<path class="fin" d="M{n(a[0])},{n(a[1])} Q{n(x + tx * 5)},{n(y + ty * 5 + 4)} {n(b[0])},{n(b[1])}"/>'
    arriere = [
        (((176, 152), (140, 88), (96, 52), (54, 62)), 22),
        (((176, 152), (176, 90), (196, 42), (226, 22)), 20),
        (((176, 152), (222, 100), (268, 82), (306, 100)), 24),
    ]
    avant = [
        (((176, 152), (128, 108), (62, 118), (22, 192)), 26),
        (((176, 152), (222, 138), (282, 160), (302, 232)), 25),
        (((176, 152), (168, 176), (140, 214), (108, 254)), 20),
    ]
    svg = '<g class="anim-balance">'
    svg += "".join(palme(courbe, l, VERT_FONCE) for courbe, l in arriere)
    svg += "</g>"
    svg += f'<path d="{tube(trone, largeur_trone)}" fill="{TRONC}"/>' + anneaux
    svg += "".join(f'<circle cx="{x}" cy="{y}" r="10.5" fill="{COCO}"/>' for x, y in ((166, 164), (186, 166), (176, 179)))
    svg += '<g class="anim-balance anim-balance--decale">'
    svg += "".join(palme(courbe, l, VERT) for courbe, l in avant)
    svg += "</g>"
    return "0 0 320 540", svg


def monstera():
    base = (100, 196)
    contour_droit = [(16, -6), (46, 2), (74, -12), (88, -46), (86, -88), (70, -122), (40, -148), (0, -160)]
    contour = [(0, -14)] + contour_droit + [(-x, y) for x, y in contour_droit[::-1][1:]]
    contour = [(100 + x, 176 + y) for x, y in contour]
    svg = f'<path d="{tube(((100, 200), (100, 192), (100, 184), (100, 172)), lambda t: 4)}" fill="{VERT_FONCE}"/>'
    svg += f'<path d="{lisse(contour)}" fill="{VERT}"/>'
    for cote in (1, -1):
        for y, longueur in ((150, 0.58), (124, 0.6), (98, 0.6), (72, 0.56), (48, 0.5)):
            bord = None
            for i in range(len(contour) - 1):
                (x1, y1), (x2, y2) = contour[i], contour[i + 1]
                if (y1 - y) * (y2 - y) <= 0 and (x1 - 100) * cote > 0 and y1 != y2:
                    bord = (x1 + (x2 - x1) * (y - y1) / (y2 - y1), y)
            if bord is None:
                continue
            interieur = (100 + (bord[0] - 100) * (1 - longueur), y + 6)
            m1, m2 = (bord[0], bord[1] - 4), (bord[0], bord[1] + 4)
            svg += f'<path d="{poly([m1, interieur, m2])}" fill="{FOND}" stroke="none"/>'
            svg += f'<path class="fin" d="M{n(m1[0])},{n(m1[1])} L{n(interieur[0])},{n(interieur[1])} L{n(m2[0])},{n(m2[1])}"/>'
    for cx, cy, rx in ((122, 112, 5), (80, 88, 4.5), (118, 62, 4), (78, 132, 4)):
        svg += f'<ellipse cx="{cx}" cy="{cy}" rx="{rx}" ry="{rx * 1.7}" fill="{FOND}"/>'
    svg += '<path class="fin" d="M100,176 C102,130 102,70 100,18"/>'
    return "0 0 200 200", svg


def fougere():
    tige = ((70, 220), (72, 150), (62, 70), (30, 8))
    svg = ""
    i = 0
    t = 0.06
    while t < 0.97:
        x, y = bezier(*tige, t)
        tx, ty = tangente(*tige, t)
        angle_tige = math.degrees(math.atan2(ty, tx))
        longueur = 36 * (1 - t) + 7
        couleur = VERT if i % 2 == 0 else VERT_CLAIR
        for cote in (1, -1):
            svg += feuille((x, y), angle_tige + cote * 62, longueur, longueur * 0.26, couleur, nervure=False)
        t += 0.062
        i += 1
    d = f"M{n(tige[0][0])},{n(tige[0][1])} C{n(tige[1][0])},{n(tige[1][1])} {n(tige[2][0])},{n(tige[2][1])} {n(tige[3][0])},{n(tige[3][1])}"
    return "0 0 140 222", svg + f'<path d="{d}"/>'


def buisson():
    svg = ""
    feuilles = [(-160, 82, OLIVE), (-140, 96, VERT), (-116, 100, VERT_CLAIR), (-90, 104, VERT), (-64, 100, OLIVE), (-40, 94, VERT_CLAIR), (-20, 80, VERT)]
    for angle, longueur, couleur in feuilles:
        svg += feuille((100, 112), angle, longueur, longueur * 0.24, couleur)
    return "0 0 200 114", svg


def perroquet():
    svg = f'<path d="M62,116 L86,186 L98,181 L80,112 Z" fill="{BLEU}"/>'
    svg += f'<path d="M68,116 L88,172 L92,170 L77,114 Z" fill="{ROUGE}"/>'
    svg += f'<path d="M58,40 C38,44 28,70 32,96 C35,116 50,128 70,124 C84,120 89,100 85,80 C81,58 76,40 58,40 Z" fill="{ROUGE}"/>'
    svg += f'<circle cx="56" cy="40" r="20" fill="{ROUGE}"/>'
    svg += f'<path d="M62,64 C79,62 92,80 89,100 C87,114 77,122 66,120 C71,104 69,86 62,64 Z" fill="{JAUNE}"/>'
    svg += f'<path d="M71,104 C79,107 85,104 89,100 C87,114 77,122 66,120 C68,114 69,109 71,104 Z" fill="{BLEU}"/>'
    svg += f'<ellipse cx="50" cy="40" rx="10" ry="12" fill="{CREME}"/>'
    svg += '<circle cx="50" cy="38" r="3.4" fill="#1F2A28"/><circle cx="51.2" cy="36.8" r="1" fill="#FFFDF7" stroke="none"/>'
    svg += f'<path d="M39,34 C28,34 23,45 28,55 C31,50 35,48 41,48 Z" fill="{KRAFT}"/>'
    svg += '<path d="M41,48 C37,50 33,54 31,57 C37,59 42,55 44,50 Z" fill="#1F2A28"/>'
    svg += '<path class="fin" d="M57,124 q-3,7 -8,9 M66,124 q2,7 7,9"/>'
    return "0 0 120 190", svg


def singe():
    queue = tube(((98, 132), (136, 130), (138, 88), (114, 90)), lambda t: 5.5 - 2 * t)
    svg = f'<path d="{queue}" fill="{BRUN}"/>'
    svg += f'<ellipse cx="70" cy="112" rx="32" ry="34" fill="{BRUN}"/>'
    svg += f'<ellipse cx="70" cy="118" rx="19" ry="22" fill="{PEAU}"/>'
    svg += f'<ellipse cx="50" cy="142" rx="17" ry="10" fill="{BRUN}"/><ellipse cx="90" cy="142" rx="17" ry="10" fill="{BRUN}"/>'
    svg += f'<ellipse cx="40" cy="146" rx="8" ry="6" fill="{PEAU}"/><ellipse cx="100" cy="146" rx="8" ry="6" fill="{PEAU}"/>'
    svg += f'<path d="{tube(((44, 92), (36, 108), (42, 126), (54, 130)), lambda t: 6.5)}" fill="{BRUN}"/>'
    svg += f'<path d="{tube(((96, 92), (104, 108), (98, 126), (86, 130)), lambda t: 6.5)}" fill="{BRUN}"/>'
    svg += f'<circle cx="57" cy="131" r="6" fill="{PEAU}"/><circle cx="83" cy="131" r="6" fill="{PEAU}"/>'
    svg += f'<circle cx="38" cy="56" r="11" fill="{BRUN}"/><circle cx="38" cy="56" r="5.5" fill="{PEAU}"/>'
    svg += f'<circle cx="102" cy="56" r="11" fill="{BRUN}"/><circle cx="102" cy="56" r="5.5" fill="{PEAU}"/>'
    svg += f'<circle cx="70" cy="58" r="30" fill="{BRUN}"/>'
    svg += f'<path d="M70,48 C62,38 46,42 47,56 C48,66 54,70 54,74 C54,86 62,91 70,91 C78,91 86,86 86,74 C86,70 92,66 93,56 C94,42 78,38 70,48 Z" fill="{PEAU}"/>'
    svg += '<circle cx="61" cy="58" r="3.6" fill="#1F2A28"/><circle cx="79" cy="58" r="3.6" fill="#1F2A28"/>'
    svg += '<circle cx="62.2" cy="56.8" r="1.1" fill="#FFFDF7" stroke="none"/><circle cx="80.2" cy="56.8" r="1.1" fill="#FFFDF7" stroke="none"/>'
    svg += '<circle cx="66.5" cy="72" r="1.4" fill="#1F2A28" stroke="none"/><circle cx="73.5" cy="72" r="1.4" fill="#1F2A28" stroke="none"/>'
    svg += '<path class="fin" d="M62,80 Q70,87 78,80"/>'
    svg += f'<path d="M64,30 C66,22 72,22 74,29 C76,24 82,25 80,31" fill="{BRUN}"/>'
    return "0 0 140 160", svg


def banane():
    return "0 0 60 40", f'<path d="M6,10 C14,30 40,34 54,20 C50,18 47,18 44,20 C34,26 20,22 12,8 Z" fill="{JAUNE}"/><path class="fin" d="M6,10 L4,6"/>'


def hibiscus():
    svg = ""
    for i in range(5):
        petale = [(40, 40), (27, 29), (26, 12), (36, 5), (46, 7), (52, 20)]
        petale = tourner(petale, i * 72, (40, 40))
        svg += f'<path d="{lisse(petale)}" fill="{ROSE}"/>'
    svg += f'<circle cx="40" cy="40" r="7" fill="{ROUGE}"/>'
    svg += f'<path class="fin" d="M40,40 L52,26"/><circle cx="53" cy="25" r="2.6" fill="{JAUNE}"/><circle cx="49" cy="22" r="2" fill="{JAUNE}"/>'
    return "0 0 80 80", svg


def papillon():
    aile_g = f'<path d="M30,25 C18,4 2,6 4,18 C5,26 14,28 30,26 Z" fill="{BLEU}"/><path d="M30,27 C18,30 8,40 14,46 C20,50 28,40 30,28 Z" fill="{BLEU}"/>'
    aile_g += f'<path d="M10,12 C8,16 10,20 16,21" class="fin" stroke="{CREME}"/>'
    aile_d = aile_g.replace("M30,25 C18,4 2,6 4,18 C5,26 14,28 30,26", "M30,25 C42,4 58,6 56,18 C55,26 46,28 30,26")
    aile_d = aile_d.replace("M30,27 C18,30 8,40 14,46 C20,50 28,40 30,28", "M30,27 C42,30 52,40 46,46 C40,50 32,40 30,28")
    aile_d = aile_d.replace("M10,12 C8,16 10,20 16,21", "M50,12 C52,16 50,20 44,21")
    svg = f'<g class="anim-aile">{aile_g}</g><g class="anim-aile anim-aile--droite">{aile_d}</g>'
    svg += '<ellipse cx="30" cy="27" rx="2.6" ry="10" fill="#1F2A28"/>'
    svg += '<path class="fin" d="M29,18 Q26,10 22,8 M31,18 Q34,10 38,8"/>'
    return "0 0 60 52", svg


def avion():
    svg = '<path class="pointilles" d="M0,84 C34,70 58,96 92,80 S 118,64 124,64"/>'
    svg += f'<path d="M148,74 L242,74 Q248,78 242,82 L148,82 Q144,78 148,74 Z" fill="{KRAFT}"/>'
    svg += '<path class="fin" d="M214,82 L206,98 M224,82 L224,98"/>'
    svg += '<circle cx="214" cy="100" r="8.5" fill="#1F2A28"/><circle cx="214" cy="100" r="2.6" fill="#EADDC2"/>'
    svg += f'<path d="M124,61 L110,34 L130,36 L144,58 Z" fill="{ROUGE}"/>'
    svg += f'<path d="M112,64 L142,64 L140,71 L114,71 Z" fill="{KRAFT}"/>'
    svg += f'<path d="M122,58 C142,48 222,46 262,54 C272,56 277,62 273,68 C242,77 152,75 128,70 C119,68 117,62 122,58 Z" fill="{ROUGE}"/>'
    svg += f'<circle cx="172" cy="62" r="6.5" fill="{JAUNE}"/><circle cx="172" cy="62" r="2.4" fill="{ROUGE}" stroke="none"/>'
    svg += f'<path d="M190,55 C178,50 168,58 152,50 C160,62 176,61 192,60 Z" fill="{JAUNE}"/>'
    svg += f'<circle cx="198" cy="44" r="9" fill="{PEAU}"/>'
    svg += f'<path d="M189,44 C189,32 207,32 207,42 C202,40 194,40 189,44 Z" fill="{BRUN}"/>'
    svg += f'<circle cx="203" cy="39" r="3.6" fill="#8FD3E8"/>'
    svg += f'<path d="M150,30 L250,30 Q256,34 250,38 L150,38 Q144,34 150,30 Z" fill="{KRAFT}"/>'
    svg += '<path class="fin" d="M166,38 L166,74 M236,38 L236,74 M166,38 L236,74"/>'
    svg += '<path d="M270,52 C277,54 279,68 270,70 Z" fill="#1F2A28"/>'
    svg += '<ellipse class="anim-helice" cx="281" cy="61" rx="3.2" ry="25" fill="#4A5350"/>'
    svg += '<circle cx="279" cy="61" r="3" fill="#1F2A28"/>'
    return "0 0 290 112", svg


SYMBOLES = {
    "palmier": palmier,
    "monstera": monstera,
    "fougere": fougere,
    "buisson": buisson,
    "perroquet": perroquet,
    "singe": singe,
    "banane": banane,
    "hibiscus": hibiscus,
    "papillon": papillon,
    "avion": avion,
}


def branche():
    return f'<path d="{tube(((372, 304), (320, 292), (262, 312), (196, 330)), lambda t: 8 - 4 * t)}" fill="{TRONC_FONCE}"/>' + feuille((230, 318), 120, 34, 9, VERT) + feuille((300, 300), 70, 30, 8, VERT_CLAIR)


def u(nom, x, y, l, h, extra=""):
    return f'<use href="#explorateurs-{nom}" x="{n(x)}" y="{n(y)}" width="{n(l)}" height="{n(h)}"{extra}/>'


GAUCHE = "".join([
    u("palmier", -52, 430, 330, 557),
    u("papillon", 236, 330, 58, 50, ' class="anim-flotte"'),
    u("fougere", 184, 770, 168, 266),
    u("monstera", -46, 796, 230, 230),
    u("buisson", 56, 904, 230, 131),
    u("hibiscus", 150, 880, 56, 56),
])

DROITE = "".join([
    '<g transform="translate(414 452) scale(-0.84 0.84)">' + u("palmier", 0, 0, 320, 540) + "</g>",
    branche(),
    u("perroquet", 202, 188, 112, 177),
    u("papillon", 70, 520, 44, 38, ' class="anim-flotte anim-flotte--lent"'),
    u("monstera", 214, 820, 190, 190),
    u("singe", 92, 846, 140, 160),
    u("banane", 40, 966, 46, 31),
    u("buisson", -30, 910, 210, 120),
    u("hibiscus", 18, 884, 62, 62),
    u("hibiscus", 290, 930, 48, 48),
])

BANDE = "".join([
    u("monstera", -20, 30, 180, 180),
    u("fougere", 130, 20, 120, 190),
    u("hibiscus", 230, 130, 50, 50),
    u("singe", 280, 60, 126, 144),
    u("banane", 400, 176, 36, 24),
    u("buisson", 420, 90, 210, 120),
    u("papillon", 590, 34, 50, 43, ' class="anim-flotte"'),
    '<path d="' + tube(((640, 120), (700, 108), (760, 116), (812, 104)), lambda t: 6 - 2 * t) + f'" fill="{TRONC_FONCE}"/>',
    u("perroquet", 684, 4, 76, 120),
    u("fougere", 820, 16, 124, 196),
    u("hibiscus", 930, 140, 44, 44),
    '<g transform="translate(1220 30) scale(-0.9 0.9)">' + u("monstera", 0, 0, 200, 200) + "</g>",
    u("buisson", 990, 96, 200, 114),
])

VOL = u("avion", 0, 0, 290, 112)
