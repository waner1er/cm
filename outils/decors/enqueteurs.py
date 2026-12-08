"""Univers Enquêteurs : bureau d'enquête imprimé en riso (aplats décalés, encre violet-noir, couleurs en multiplication)."""
import math
from outils import n, poly, lisse, tube

PAPIER = "#F3EFE4"
ENCRE = "#1D1B24"
BORDEAUX = "#914E72"
JAUNE = "#FFE800"
ROUGE = "#F15060"
BLEU = "#006BAA"
VIOLET = "#765BA7"
ORANGE = "#FF6C2F"
VERT = "#00A95C"
ROSE = "#FF48B0"
KRAFT = "#E8D6AE"
GRIS = "#4A4656"


def riso(forme, couleur, fond=PAPIER, dx=5, dy=4, opacite=None):
    """Aplat de couleur décalé sous le trait (repérage d'impression riso), le fond masque ce qui est derrière."""
    o = f' opacity="{opacite}"' if opacite else ""
    return (
        f'<{forme} fill="{fond}" stroke="none"/>'
        f'<g transform="translate({dx} {dy})"><{forme} class="riso" fill="{couleur}" stroke="none"{o}/></g>'
        f'<{forme} fill="none"/>'
    )


def chemin(d):
    return f'path d="{d}"'


def texte(x, y, contenu, taille, couleur=ENCRE, police="titre", angle=0, extra=""):
    rot = f' transform="rotate({angle} {n(x)} {n(y)})"' if angle else ""
    return (f'<text x="{n(x)}" y="{n(y)}" font-size="{taille}" fill="{couleur}" stroke="none" text-anchor="middle" '
            f'class="decor-texte decor-texte--{police}"{rot}{extra}>{contenu}</text>')


def loupe():
    svg = riso(chemin("M116.9,132.5 L132.5,116.9 L193.8,178.2 Q195,190 178.2,193.8 Z"), BORDEAUX)
    svg += riso('rect x="108" y="104" width="26" height="18" rx="3" transform="rotate(45 121 113)"', ENCRE, fond=GRIS, dx=0, dy=0)
    svg += riso('circle cx="78" cy="78" r="66"', ORANGE)
    svg += riso('circle cx="78" cy="78" r="50"', BLEU, opacite=".45")
    svg += f'<path class="fin" d="M46,60 A36,36 0 0 1 70,40" stroke="{PAPIER}" stroke-width="5"/>'
    svg += '<path class="fin" d="M44,74 A36,36 0 0 1 45,68"/>'
    return "0 0 200 200", svg


def chapeau():
    svg = riso(chemin("M14,98 Q100,124 186,98 Q182,118 100,122 Q18,118 14,98 Z"), BORDEAUX)
    svg += riso(chemin("M30,96 A70,78 0 0 1 170,96 Z"), KRAFT)
    for x in (58, 79, 100, 121, 142):
        haut = 96 - 78 * math.sqrt(1 - ((x - 100) / 70) ** 2)
        svg += f'<path class="fin" d="M{x},{n(haut + 2)} Q{n(x + (x - 100) * 0.18)},{n((haut + 96) / 2)} {x},96" stroke="{BORDEAUX}"/>'
    for y in (46, 72):
        demi = 70 * math.sqrt(1 - ((96 - y) / 78) ** 2)
        svg += f'<path class="fin" d="M{n(100 - demi + 2)},{y} Q100,{y + 8} {n(100 + demi - 2)},{y}" stroke="{BORDEAUX}"/>'
    svg += riso(chemin("M30,96 C22,100 20,112 30,114 L40,100 Z"), KRAFT, dx=3, dy=2)
    svg += riso('ellipse cx="88" cy="20" rx="12" ry="6" transform="rotate(-20 88 20)"', BORDEAUX, dx=2, dy=2)
    svg += riso('ellipse cx="112" cy="20" rx="12" ry="6" transform="rotate(20 112 20)"', BORDEAUX, dx=2, dy=2)
    svg += '<circle cx="100" cy="22" r="4.5" fill="#1D1B24"/>'
    return "0 0 200 130", svg


def dossier():
    svg = riso(chemin("M10,30 L80,30 L92,16 L150,16 L160,30 L210,30 L210,150 L10,150 Z"), ORANGE, fond=KRAFT)
    svg += riso('rect x="26" y="6" width="150" height="40" rx="2" transform="rotate(-3 100 26)"', BLEU, dx=3, dy=2, opacite=".35")
    svg += f'<path class="fin" d="M10,46 L210,46"/>'
    svg += riso('rect x="34" y="66" width="96" height="24" rx="2"', JAUNE, dx=3, dy=3)
    svg += texte(82, 84, "DOSSIER", 15)
    svg += f'<g transform="rotate(-14 166 106)"><circle cx="166" cy="106" r="28" fill="none" stroke="{ROUGE}" stroke-width="4"/>'
    svg += f'<circle cx="166" cy="106" r="22" fill="none" stroke="{ROUGE}" class="fin"/>'
    svg += texte(166, 120, "?", 38, ROUGE) + "</g>"
    svg += '<path class="fin" d="M34,112 L120,112 M34,126 L100,126"/>'
    return "0 0 220 160", svg


def empreinte():
    svg = f'<path d="M20,2 C34,2 38,18 36,34 C34,46 28,52 20,52 C12,52 6,46 4,34 C2,18 6,2 20,2 Z" fill="{VIOLET}" stroke="none" class="riso"/>'
    svg += f'<path d="M7,60 C7,55 33,55 33,60 L33,80 C33,89 7,89 7,80 Z" fill="{VIOLET}" stroke="none" class="riso"/>'
    svg += f'<path class="fin" d="M10,18 L30,18 M8,28 L32,28 M9,38 L31,38 M12,66 L28,66 M12,76 L28,76" stroke="{PAPIER}"/>'
    return "0 0 40 90", svg


def digitale():
    svg = ""
    for k in range(1, 9):
        rx, ry = 4.4 * k, 5.6 * k
        debut, fin = (200 + k * 13) % 360, (200 + k * 13 + 290 - (k % 3) * 25) % 360 + 360 * (k % 2 == 0)
        a0, a1 = math.radians(debut), math.radians(debut + (fin - debut) % 360)
        x0, y0 = 40 + rx * math.cos(a0), 50 + ry * math.sin(a0)
        x1, y1 = 40 + rx * math.cos(a1), 50 + ry * math.sin(a1)
        grand = 1 if (a1 - a0) % (2 * math.pi) > math.pi else 0
        svg += f'<path d="M{n(x0)},{n(y0)} A{n(rx)},{n(ry)} 0 {grand} 1 {n(x1)},{n(y1)}" stroke="{BLEU}" class="fin"/>'
    return "0 0 80 100", svg


def lampe():
    svg = f'<path class="riso" d="M120,20 L238,-6 L238,96 L120,70 Z" fill="{JAUNE}" stroke="none" opacity=".75"/>'
    svg += riso('rect x="10" y="34" width="84" height="22" rx="5"', VIOLET)
    svg += riso(chemin("M92,30 L120,18 L120,72 L92,60 Z"), ORANGE)
    svg += '<path class="fin" d="M114,24 L114,66"/>'
    svg += riso('rect x="40" y="28" width="16" height="6" rx="2"', ROUGE, dx=2, dy=2)
    svg += '<path class="fin" d="M22,40 L22,50 M30,40 L30,50"/>'
    return "0 0 240 90", svg


def chat():
    svg = f'<path d="{tube(((92, 160), (132, 162), (130, 118), (112, 114)), lambda t: 6.5 - 2.5 * t)}" fill="{ENCRE}"/>'
    svg += f'<path d="M60,70 C28,74 20,120 24,150 C26,164 36,168 60,168 C84,168 96,164 98,150 C100,120 92,74 60,70 Z" fill="{ENCRE}"/>'
    svg += f'<path d="M34,38 L34,6 L56,24 Z M86,38 L86,6 L64,24 Z" fill="{ENCRE}"/>'
    svg += f'<ellipse cx="60" cy="48" rx="31" ry="27" fill="{ENCRE}"/>'
    svg += f'<path class="fin" d="M38,16 L40,28 M82,16 L80,28" stroke="{ROSE}"/>'
    svg += f'<path class="fin" d="M48,130 L48,166 M72,130 L72,166" stroke="{GRIS}"/>'
    svg += f'<path d="M36,74 Q60,86 84,74" stroke="{ROUGE}" stroke-width="5" fill="none"/>'
    svg += f'<circle cx="60" cy="86" r="5" fill="{JAUNE}"/>'
    svg += f'<g class="anim-cligne"><ellipse cx="48" cy="46" rx="6.5" ry="7.5" fill="{JAUNE}" stroke="none"/><ellipse cx="72" cy="46" rx="6.5" ry="7.5" fill="{JAUNE}" stroke="none"/>'
    svg += f'<ellipse cx="48" cy="46" rx="1.8" ry="6" fill="{ENCRE}" stroke="none"/><ellipse cx="72" cy="46" rx="1.8" ry="6" fill="{ENCRE}" stroke="none"/></g>'
    svg += f'<path d="M56,56 L64,56 L60,61 Z" fill="{ROSE}" stroke="none"/>'
    svg += f'<path class="fin" d="M50,60 L26,56 M50,63 L27,66 M70,60 L94,56 M70,63 L93,66" stroke="{PAPIER}"/>'
    return "0 0 140 170", svg


def cle():
    svg = riso(chemin("M30,12 L92,12 L92,22 L86,22 L86,34 L78,34 L78,22 L72,22 L72,30 L64,30 L64,22 L30,22 Z"), JAUNE, dx=3, dy=2)
    svg += riso('circle cx="18" cy="17" r="14"', JAUNE, dx=3, dy=2)
    svg += f'<circle cx="18" cy="17" r="5" fill="{PAPIER}"/>'
    return "0 0 100 40", svg


def note(x, y, l, h, angle, couleur, contenu=""):
    cx, cy = x + l / 2, y + h / 2
    svg = f'<g transform="rotate({angle} {n(cx)} {n(cy)})">'
    svg += riso(f'rect x="{n(x)}" y="{n(y)}" width="{n(l)}" height="{n(h)}" rx="2"', couleur)
    svg += contenu
    svg += "</g>"
    return svg


def punaise(x, y):
    return f'<circle cx="{n(x)}" cy="{n(y)}" r="7" fill="{ROUGE}"/><circle cx="{n(x - 2)}" cy="{n(y - 2)}" r="2" fill="{PAPIER}" stroke="none"/>'


def polaroid(x, y, l, h, angle):
    marge = l * 0.09
    photo = f'<rect x="{n(x + marge)}" y="{n(y + marge)}" width="{n(l - 2 * marge)}" height="{n(h * 0.68)}" fill="{BLEU}" opacity=".55" stroke="none" class="riso"/>'
    tx, ty = x + l / 2, y + marge + h * 0.68
    photo += f'<path d="M{n(tx - l * 0.28)},{n(ty)} C{n(tx - l * 0.26)},{n(ty - h * 0.2)} {n(tx + l * 0.26)},{n(ty - h * 0.2)} {n(tx + l * 0.28)},{n(ty)} Z" fill="{ENCRE}" stroke="none"/>'
    photo += f'<circle cx="{n(tx)}" cy="{n(ty - h * 0.3)}" r="{n(l * 0.13)}" fill="{ENCRE}" stroke="none"/>'
    photo += texte(tx, ty - h * 0.26, "?", round(l * 0.18), JAUNE)
    photo += f'<rect x="{n(x + marge)}" y="{n(y + marge)}" width="{n(l - 2 * marge)}" height="{n(h * 0.68)}" fill="none" class="fin"/>'
    photo += f'<path class="fin" d="M{n(x + l * 0.2)},{n(y + h * 0.88)} L{n(x + l * 0.72)},{n(y + h * 0.88)}" stroke="{BORDEAUX}"/>'
    return note(x, y, l, h, angle, ORANGE, photo).replace(f'class="riso" fill="{ORANGE}" stroke="none"', f'class="riso" fill="{VIOLET}" stroke="none" opacity=".4"', 1)


def postit(x, y, c, angle):
    lignes = "".join(
        f'<path class="fin" d="M{n(x + c * 0.16)},{n(y + c * k)} Q{n(x + c * 0.5)},{n(y + c * k - 4)} {n(x + c * (0.84 - 0.12 * (k > 0.6)))},{n(y + c * k)}"/>'
        for k in (0.36, 0.54, 0.72)
    )
    return note(x, y, c, c, angle, JAUNE, lignes)


def plan(x, y, l, h, angle):
    route = f'<path class="tirets" d="M{n(x + l * 0.12)},{n(y + h * 0.78)} C{n(x + l * 0.35)},{n(y + h * 0.3)} {n(x + l * 0.55)},{n(y + h * 0.9)} {n(x + l * 0.8)},{n(y + h * 0.35)}" stroke="{BLEU}"/>'
    croix = f'<path d="M{n(x + l * 0.75)},{n(y + h * 0.25)} l12,12 m0,-12 l-12,12" stroke="{ROUGE}" stroke-width="4"/>'
    riviere = f'<path class="fin" d="M{n(x)},{n(y + h * 0.5)} Q{n(x + l * 0.4)},{n(y + h * 0.4)} {n(x + l * 0.5)},{n(y)}" stroke="{VERT}"/>'
    return note(x, y, l, h, angle, VERT, riviere + route + croix)


SYMBOLES = {
    "loupe": loupe,
    "chapeau": chapeau,
    "dossier": dossier,
    "empreinte": empreinte,
    "digitale": digitale,
    "lampe": lampe,
    "chat": chat,
    "cle": cle,
}


def u(nom, x, y, l, h, extra=""):
    return f'<use href="#enqueteurs-{nom}" x="{n(x)}" y="{n(y)}" width="{n(l)}" height="{n(h)}"{extra}/>'


def pas_de(points, taille=1.0, retard=0.0, ecart=0.45):
    """Traces de pas le long d'une suite de points (gauche, droite…), qui apparaissent l'une après l'autre."""
    svg = ""
    for i in range(len(points) - 1):
        (x0, y0), (x1, y1) = points[i], points[i + 1]
        angle = math.degrees(math.atan2(y1 - y0, x1 - x0)) + 90
        dx, dy = (y1 - y0), -(x1 - x0)
        d = math.hypot(dx, dy) or 1
        cote = 9 * taille * (1 if i % 2 == 0 else -1)
        x, y = x0 + dx / d * cote, y0 + dy / d * cote
        svg += (f'<g class="anim-empreinte" style="--retard: {retard + i * ecart:.2f}s">'
                f'<g transform="translate({n(x)} {n(y)}) rotate({n(angle)})">'
                + u("empreinte", -10 * taille, -22 * taille, 20 * taille, 45 * taille) + "</g></g>")
    return svg


GAUCHE = "".join([
    polaroid(56, 140, 116, 140, -6),
    postit(196, 232, 100, 5),
    plan(72, 332, 136, 104, 3),
    f'<path d="M115,152 L246,242 L136,338" stroke="{ROSE}" stroke-width="2.5" fill="none"/>',
    punaise(115, 150), punaise(246, 240), punaise(136, 336),
    '<g transform="rotate(12 285 545)">' + u("digitale", 250, 500, 72, 90) + "</g>",
    '<g transform="rotate(-18 70 600)">' + u("cle", 30, 585, 80, 32) + "</g>",
    '<g transform="rotate(5 130 830)">' + u("dossier", 24, 758, 220, 160) + "</g>",
    '<g transform="rotate(-3 120 880)">' + u("dossier", 6, 810, 232, 169) + "</g>",
    '<g transform="rotate(-6 140 760)">' + u("chapeau", 44, 700, 196, 127) + "</g>",
    u("loupe", 206, 826, 150, 150),
])

DROITE = "".join([
    '<g transform="translate(366 120) scale(-1 1)">' + u("lampe", 0, 0, 260, 97) + "</g>",
    texte(150, 190, "?", 76, BORDEAUX),
    pas_de([(64, 990), (100, 900), (80, 810), (130, 720), (120, 630), (190, 560), (200, 470), (270, 420)]),
    u("digitale", 250, 600, 56, 70),
    '<g transform="rotate(14 92 950)">' + u("cle", 56, 934, 76, 30) + "</g>",
    u("chat", 196, 806, 154, 187),
])

BANDE = "".join([
    '<g transform="rotate(-3 110 150)">' + u("dossier", 16, 70, 200, 145) + "</g>",
    '<g transform="rotate(-5 110 60)">' + u("chapeau", 40, 14, 150, 97) + "</g>",
    u("loupe", 226, 66, 140, 140),
    pas_de([(390, 196), (470, 176), (550, 196), (630, 172), (710, 194), (790, 170)], taille=0.8, ecart=0.5),
    u("digitale", 640, 20, 48, 60),
    f'<path d="M852,40 L948,26" stroke="{ROSE}" stroke-width="2.5" fill="none"/>',
    postit(812, 44, 84, -5),
    polaroid(908, 22, 88, 106, 6),
    punaise(852, 40), punaise(948, 26),
    '<g transform="rotate(10 900 190)">' + u("cle", 860, 176, 70, 28) + "</g>",
    u("chat", 1046, 52, 128, 155),
])
