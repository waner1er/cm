"""
Générateur de pixel art des scènes de jeu (dessins originaux, animés image par image).

Chaque sprite est dessiné sur une petite grille avec des formes simples (ellipses, rectangles, traits),
puis contourné automatiquement d'un trait foncé. Un sprite a une ou plusieurs séquences (repos, vol, saut,
ouverte, avale, bouge, eclat…), chacune faite de plusieurs images jouées en stop motion par le CSS
(resources/css/scenes.css, `.pixel`) : la séquence montrée est celle de l'attribut `data-image` du SVG.

Dans le SVG, chaque séquence est une bande d'images posées côte à côte :
    <g class="bande[ une-fois]" data-seq="{séquence}" style="--n: {nombre d'images}; --duree: {durée}s">
dans une fenêtre `<svg class="fenetre">` de la taille d'une image ; le SVG porte `--l`, la largeur d'une image. Une séquence `une_fois` se joue une fois et reste sur sa dernière image.

Sortie : resources/pixels/{sprite}.svg (rectangles nets, `shape-rendering="crispEdges"`).
Lancer : python3 outils/pixels/sprites.py
"""

import math
from pathlib import Path

SORTIE = Path(__file__).resolve().parents[2] / "resources" / "pixels"

CONTOUR = "#24263a"


class Grille:
    def __init__(self, largeur, hauteur):
        self.largeur = largeur
        self.hauteur = hauteur
        self.points = [[None] * largeur for _ in range(hauteur)]

    def point(self, x, y, couleur):
        x, y = round(x), round(y)
        if 0 <= x < self.largeur and 0 <= y < self.hauteur:
            self.points[y][x] = couleur

    def ellipse(self, cx, cy, rx, ry, couleur):
        for y in range(self.hauteur):
            for x in range(self.largeur):
                if ((x + 0.5 - cx) / rx) ** 2 + ((y + 0.5 - cy) / ry) ** 2 <= 1:
                    self.points[y][x] = couleur

    def anneau(self, cx, cy, rx, ry, epaisseur, couleur, devant=None):
        """Anneau d'ellipse ; `devant` : True pour la moitié basse seulement, False pour la haute."""
        for y in range(self.hauteur):
            for x in range(self.largeur):
                dehors = ((x + 0.5 - cx) / rx) ** 2 + ((y + 0.5 - cy) / ry) ** 2
                dedans = ((x + 0.5 - cx) / (rx - epaisseur)) ** 2 + ((y + 0.5 - cy) / max(0.5, ry - epaisseur)) ** 2
                if dehors <= 1 < dedans and (devant is None or (y + 0.5 > cy) == devant):
                    self.points[y][x] = couleur

    def rect(self, x, y, largeur, hauteur, couleur):
        for j in range(round(y), round(y + hauteur)):
            for i in range(round(x), round(x + largeur)):
                self.point(i, j, couleur)

    def trait(self, x0, y0, x1, y1, couleur, epaisseur=1):
        x0, y0, x1, y1 = round(x0), round(y0), round(x1), round(y1)
        dx, dy = abs(x1 - x0), -abs(y1 - y0)
        sx, sy = (1 if x0 < x1 else -1), (1 if y0 < y1 else -1)
        erreur = dx + dy
        while True:
            for i in range(epaisseur):
                for j in range(epaisseur):
                    self.point(x0 + i - epaisseur // 2, y0 + j - epaisseur // 2, couleur)
            if (x0, y0) == (x1, y1):
                break
            e2 = 2 * erreur
            if e2 >= dy:
                erreur += dy
                x0 += sx
            if e2 <= dx:
                erreur += dx
                y0 += sy

    def contour(self, couleur=CONTOUR):
        """Trace le contour extérieur : chaque case vide qui touche une case pleine."""
        a_tracer = []
        for y in range(self.hauteur):
            for x in range(self.largeur):
                if self.points[y][x] is not None:
                    continue
                voisins = [(x + 1, y), (x - 1, y), (x, y + 1), (x, y - 1)]
                if any(0 <= i < self.largeur and 0 <= j < self.hauteur and self.points[j][i] not in (None, couleur) for i, j in voisins):
                    a_tracer.append((x, y))
        for x, y in a_tracer:
            self.points[y][x] = couleur

    def svg(self):
        """Rectangles fusionnés par ligne, de la même couleur."""
        morceaux = []
        for y, ligne in enumerate(self.points):
            x = 0
            while x < self.largeur:
                couleur = ligne[x]
                if couleur is None:
                    x += 1
                    continue
                fin = x
                while fin + 1 < self.largeur and ligne[fin + 1] == couleur:
                    fin += 1
                morceaux.append(f'<rect x="{x}" y="{y}" width="{fin - x + 1}" height="1" fill="{couleur}"/>')
                x = fin + 1
        return "".join(morceaux)


def sequence(images, duree, une_fois=False):
    return {"images": images, "duree": duree, "une_fois": une_fois}


def ecrire(nom, largeur, hauteur, sequences, contour=CONTOUR):
    """`sequences` : nom → sequence(liste de fonctions de dessin, durée totale en secondes, une_fois).

    Chaque séquence est une bande : ses images sont posées côte à côte (l'image k décalée de k × largeur),
    et le CSS fait glisser la bande d'une image à la fois. Une seule animation par séquence : rien ne se désynchronise.
    Les bandes sont dans une fenêtre (SVG imbriqué) de la taille exacte d'une image, qui cache les images voisines
    quel que soit le cadre où le sprite est posé et quel que soit le navigateur.
    """
    bandes = []
    for seq, details in sequences.items():
        images = details["images"]
        groupes = []
        for rang, dessiner in enumerate(images):
            grille = Grille(largeur, hauteur)
            dessiner(grille)
            grille.contour(contour)
            groupes.append(f'<g transform="translate({rang * largeur} 0)">{grille.svg()}</g>')
        classes = "bande une-fois" if details["une_fois"] else "bande"
        bandes.append(
            f'<g class="{classes}" data-seq="{seq}" style="--n: {len(images)}; --duree: {details["duree"]}s">'
            + "".join(groupes) + "</g>"
        )
    SORTIE.mkdir(parents=True, exist_ok=True)
    (SORTIE / f"{nom}.svg").write_text(
        f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {largeur} {hauteur}" style="--l: {largeur}px" shape-rendering="crispEdges">'
        + f'<svg class="fenetre" width="{largeur}" height="{hauteur}" overflow="hidden">'
        + "".join(bandes)
        + "</svg></svg>\n"
    )


BLANC = "#ffffff"
FLAMME = "#f6c945"
FLAMME_FORTE = "#f3a03a"
FLAMME_ROUGE = "#e4572e"
GRIS_CLAIR = "#e8eaef"
GRIS = "#b9bfca"
ROUGE = "#e4572e"
ROUGE_FONCE = "#b23a1c"
HUBLOT = "#8fd0f0"
FUMEE = "#c9ccd6"

# ---------- Grenouille (32 × 36) ----------

VERT = "#5fbf4a"
VERT_FONCE = "#3f8f35"
VERT_CLAIR = "#a6e07a"
VENTRE = "#e9f5c8"
ROSE = "#f08aa3"
BOUCHE = "#b83b4f"


def grenouille(posture="assise", yeux="ouverts", bouche="sourire", souffle=0):
    """Postures : assise, accroupie, elan (jambes à demi tendues), tendue (en l'air).
    Bouche : sourire, entrouverte, ouverte, grande, enorme, pleine."""

    def dessiner(g):
        cy, rx, ry = {"assise": (24, 12, 9), "accroupie": (26, 13.5, 7.5), "elan": (21, 11, 9.5), "tendue": (17, 10.5, 10)}[posture]
        ry += souffle * 0.5
        # Pattes arrière.
        if posture in ("tendue", "elan"):
            pied = 34 if posture == "tendue" else 31
            g.trait(10, cy + 6, 5, pied, VERT_FONCE, 3)
            g.trait(22, cy + 6, 27, pied, VERT_FONCE, 3)
            g.rect(2, pied - 1, 5, 2, VERT_FONCE)
            g.rect(25, pied - 1, 5, 2, VERT_FONCE)
        else:
            g.ellipse(6, cy + 6, 5.5 if posture == "accroupie" else 5, 3.5, VERT_FONCE)
            g.ellipse(26, cy + 6, 5.5 if posture == "accroupie" else 5, 3.5, VERT_FONCE)
        # Corps, ventre, taches.
        g.ellipse(16, cy, rx, ry, VERT)
        g.ellipse(16, cy + ry * 0.45, rx * 0.66, ry * 0.55, VENTRE)
        g.rect(9, cy - ry + 3, 2, 1, VERT_CLAIR)
        g.rect(8, cy - ry + 4, 1, 2, VERT_CLAIR)
        g.point(22, cy - 3, VERT_FONCE)
        g.point(24, cy - 1, VERT_FONCE)
        # Pattes avant.
        if posture in ("tendue", "elan"):
            g.trait(9, cy + 2, 4, cy - 4, VERT_FONCE, 2)
            g.trait(23, cy + 2, 28, cy - 4, VERT_FONCE, 2)
        else:
            g.rect(10, cy + ry - 2, 3, 3, VERT_FONCE)
            g.rect(19, cy + ry - 2, 3, 3, VERT_FONCE)
        # Yeux sur le dessus de la tête.
        haut = cy - ry - 1
        for cx in (9, 23):
            g.ellipse(cx, haut + 2, 4.5, 4.5, VERT)
            if yeux == "fermes":
                g.rect(cx - 3, haut + 2, 6, 1, CONTOUR)
            elif yeux == "joie":
                g.trait(cx - 3, haut + 3, cx - 1, haut + 1, CONTOUR)
                g.trait(cx - 1, haut + 1, cx + 2, haut + 3, CONTOUR)
            else:
                g.ellipse(cx, haut + 2, 3, 3, BLANC)
                pupille = cx - 1 if cx < 16 else cx
                g.rect(pupille, haut + 1, 2, 3 if yeux == "ouverts" else 2, CONTOUR)
                g.point(pupille, haut + 1, BLANC)
        # Joues et bouche.
        bas_bouche = cy - 1
        if bouche == "pleine":
            g.ellipse(7, cy, 4, 3.2, VERT_CLAIR)
            g.ellipse(25, cy, 4, 3.2, VERT_CLAIR)
            g.rect(12, bas_bouche + 1, 8, 1, CONTOUR)
        else:
            g.rect(6, cy, 2, 1, ROSE)
            g.rect(24, cy, 2, 1, ROSE)
        if bouche == "entrouverte":
            g.ellipse(16, bas_bouche, 3.5, 1.5, BOUCHE)
        elif bouche == "ouverte":
            g.ellipse(16, bas_bouche, 5.5, 2.5, BOUCHE)
        elif bouche in ("grande", "enorme"):
            rx, ry = (8, 4) if bouche == "grande" else (9.5, 5)
            g.ellipse(16, bas_bouche, rx, ry, BOUCHE)
            g.rect(13, bas_bouche + 1, 6, 2, ROSE)
        elif bouche == "sourire":
            g.trait(9, bas_bouche - 2, 12, bas_bouche, CONTOUR)
            g.rect(12, bas_bouche, 8, 1, CONTOUR)
            g.trait(20, bas_bouche, 23, bas_bouche - 2, CONTOUR)

    return dessiner


# ---------- Mouche (18 × 14) ----------

AILE = "#d8efff"
CORPS = "#3a3d52"
OEIL = "#e4572e"


def mouche(angle):
    """`angle` des ailes en degrés : -60 (hautes) à 30 (basses)."""

    def dessiner(g):
        a = math.radians(angle)
        for sens in (-1, 1):
            cx = 9 + sens * (3 + 3.5 * math.cos(a))
            cy = 7 + 3.5 * math.sin(a)
            g.ellipse(cx, cy, 3.5, 2.2, AILE)
        g.ellipse(9, 9, 3.5, 3, CORPS)
        g.point(7, 8, OEIL)
        g.point(10, 8, OEIL)
        g.point(8, 11, "#5c6078")

    return dessiner


# ---------- Ballon de basket (16 × 16), qui tourne ----------

ORANGE = "#f08a24"
ORANGE_CLAIR = "#ffb35c"
COUTURE = "#5b2a0e"


def ballon(angle):
    def dessiner(g):
        g.ellipse(8, 8, 7, 7, ORANGE)
        g.rect(4, 3, 2, 2, ORANGE_CLAIR)
        g.point(3, 5, ORANGE_CLAIR)
        a = math.radians(angle)
        for decalage in (0, math.pi / 2):
            c, s = math.cos(a + decalage), math.sin(a + decalage)
            g.trait(8 - 6.5 * c, 8 - 6.5 * s, 8 + 6.5 * c, 8 + 6.5 * s, COUTURE)
        c, s = math.cos(a + math.pi / 4), math.sin(a + math.pi / 4)
        for sens in (-1, 1):
            g.trait(8 + sens * 4 * c - 3 * s, 8 + sens * 4 * s + 3 * c, 8 + sens * 4 * c + 3 * s, 8 + sens * 4 * s - 3 * c, COUTURE)

    return dessiner


# ---------- Panier (36 × 40) : le filet bouge quand le ballon passe ----------

PLANCHE = "#fbfbf7"
CERCLE = "#e4572e"


def panier(bas=36, resserre=0, balance=0):
    def dessiner(g):
        g.rect(1, 1, 34, 22, PLANCHE)
        g.rect(12, 13, 12, 9, ROUGE)
        g.rect(14, 15, 8, 7, PLANCHE)
        g.rect(16, 23, 4, 2, "#9aa1ab")
        g.rect(7, 25, 22, 2, CERCLE)
        for x in range(8, 29, 4):
            x_bas = x + (18 - x) // 3 + (resserre if x < 18 else -resserre)
            g.trait(x, 27, x_bas + balance, bas, BLANC)
        for y in range(29, bas, 3):
            ecart = 9 - (y - 27) // 3 - resserre // 2
            decale = round(balance * (y - 27) / (bas - 27))
            g.trait(18 - ecart + decale, y, 18 + ecart + decale, y, BLANC)

    return dessiner


# ---------- Fusée (20 × 34) et vaisseau (24 × 30) : flamme vivante ----------

def flamme(g, cx, haut, longueur, largeur):
    g.ellipse(cx, haut + longueur / 2, largeur, longueur / 2 + 1, FLAMME_ROUGE)
    g.ellipse(cx, haut + longueur / 2.4, largeur * 0.7, longueur / 2.6 + 0.5, FLAMME_FORTE)
    g.ellipse(cx, haut + longueur / 3.5, largeur * 0.35, longueur / 4 + 0.5, FLAMME)


def fusee(longueur):
    def dessiner(g):
        flamme(g, 10, 22, longueur, 3)
        g.ellipse(10, 13, 5, 11, GRIS_CLAIR)
        g.rect(13, 6, 1, 14, GRIS)
        g.ellipse(10, 5, 3.5, 4, ROUGE)
        g.rect(6, 7, 8, 1, ROUGE_FONCE)
        g.ellipse(10, 12, 2.6, 2.6, CONTOUR)
        g.ellipse(10, 12, 1.8, 1.8, HUBLOT)
        g.point(9, 11, BLANC)
        for i in range(5):
            g.rect(5 - i, 17 + i, 1 + i, 1, ROUGE)
            g.rect(15, 17 + i, 1 + i, 1, ROUGE)
        g.rect(3, 22, 3, 1, ROUGE)
        g.rect(15, 22, 3, 1, ROUGE)
        g.rect(7, 22, 6, 2, GRIS)

    return dessiner


def vaisseau(longueur):
    def dessiner(g):
        for x in (8, 16):
            flamme(g, x, 21, longueur, 1.8)
        g.ellipse(12, 12, 4.5, 10, GRIS_CLAIR)
        g.rect(14, 5, 1, 13, GRIS)
        for i in range(8):
            g.rect(10 - i, 12 + i, 2, 3, "#3b7fc4")
            g.rect(13 + i, 12 + i, 2, 3, "#3b7fc4")
        g.rect(6, 20, 12, 2, "#2c5f99")
        g.ellipse(12, 9, 2.2, 3, HUBLOT)
        g.point(11, 8, BLANC)

    return dessiner


# ---------- Voilier (30 × 28) : le fanion flotte, la coque tangue ----------

def voilier(vague):
    def dessiner(g):
        dy = (0, 0, 1, 1, 1, 0)[vague]
        g.rect(13, 2 + dy, 2, 19, "#7a4e2d")
        for y in range(3, 19):
            gonfle = 1 if vague in (2, 3, 4) and 7 < y < 15 else 0
            g.rect(15, y + dy, max(1, (y - 2) * 10 // 16) + gonfle, 1, "#fffaf0")
        for y in range(6, 19):
            largeur = max(1, (y - 5) * 8 // 13)
            g.rect(13 - largeur, y + dy, largeur, 1, "#f6c945")
        for i in range(6):
            ondule = round(math.sin(i * 1.1 + vague * math.pi / 3))
            g.rect(15 + i, 2 + dy + ondule, 1, 3, "#3b7fc4")
        for y in range(20, 25):
            retrait = y - 20
            g.rect(2 + retrait, y + dy, 26 - 2 * retrait, 1, ROUGE if y < 23 else ROUGE_FONCE)
        g.rect(3, 21 + dy, 24, 1, BLANC)

    return dessiner


# ---------- Oiseau (28 × 22) : six positions d'ailes ----------

PLUME = "#5fa3df"
PLUME_FONCEE = "#3b7fc4"


def oiseau(angle):
    def dessiner(g):
        g.rect(1, 10, 4, 2, PLUME_FONCEE)
        g.trait(2, 12, 5, 13, PLUME_FONCEE, 2)
        g.ellipse(12, 13, 8, 5.5, PLUME)
        g.ellipse(20, 9, 4.5, 4.5, PLUME)
        g.ellipse(11, 15, 5, 2.5, "#d6ecfa")
        g.rect(24, 9, 3, 2, FLAMME_FORTE)
        g.point(21, 8, CONTOUR)
        a = math.radians(angle)
        for longueur in range(9):
            x = 13 - longueur * math.cos(a) * 0.9
            y = 11 + longueur * math.sin(a)
            g.trait(x - 1, y, x + 2, y, PLUME_FONCEE, 2)
        g.rect(11, 18, 1, 2, CONTOUR)
        g.rect(14, 18, 1, 2, CONTOUR)

    return dessiner


# ---------- Cibles : planète, bouée, nuage, astéroïde ----------

TEINTES = {"jaune": ("#f6c945", "#ffe58a", "#d9a21b"), "rose": ("#f4a6b8", "#ffd3dd", "#d97a92"),
           "bleu": ("#8fd0f0", "#c9ecfb", "#4f9ccc"), "vert": ("#9ad46b", "#cdeeb0", "#5f9e3a")}


def planete(teinte, tour):
    base, clair, fonce = TEINTES[teinte]

    def dessiner(g):
        g.anneau(16, 17, 15.5, 4.5, 1.6, "#fff6d8", devant=False)
        g.ellipse(16, 16, 10.5, 10.5, base)
        g.ellipse(13, 12, 5, 4, clair)
        for x0, y0, largeur in ((4, 20, 4), (12, 9, 2), (8, 15, 3)):
            x = 6 + (x0 + round(tour * 20 / 6)) % 20
            for i in range(largeur):
                if ((x + i + 0.5 - 16) / 10.5) ** 2 + ((y0 + 0.5 - 16) / 10.5) ** 2 <= 0.8:
                    g.point(x + i, y0, fonce)
        g.anneau(16, 17, 15.5, 4.5, 1.6, "#fff6d8", devant=True)

    return dessiner


def bouee(image):
    def dessiner(g):
        dy = (0, 0, 1, 1, 1, 0)[image]
        g.rect(13, 2 + dy, 2, 4, CONTOUR)
        g.ellipse(14, 2 + dy, 1.6, 1.6, FLAMME if image < 3 else BLANC)
        g.ellipse(14, 15 + dy, 12, 10, BLANC)
        for y in (6, 7, 8, 22, 23, 24):
            for x in range(28):
                if 0 <= y + dy < g.hauteur and g.points[y + dy][x] is not None:
                    g.point(x, y + dy, ROUGE)
        g.rect(3, 25, 22, 2, "#2c5f99")

    return dessiner


def nuage(temps):
    def dessiner(g):
        a = temps * math.pi / 3
        g.ellipse(12, 13, 9 + 0.6 * math.sin(a), 6, BLANC)
        g.ellipse(22, 9 - 0.6 * math.sin(a + 2), 9, 7.5 + 0.6 * math.sin(a + 2), BLANC)
        g.ellipse(31, 13, 8 + 0.6 * math.sin(a + 4), 6, BLANC)
        g.rect(6, 13, 30, 5, BLANC)
        g.rect(7, 17, 28, 1, "#d6ecfa")
        g.rect(9, 18, 24, 1, "#d6ecfa")

    return dessiner


ROCHE = "#9a6b4a"
ROCHE_CLAIRE = "#c08d66"
ROCHE_FONCEE = "#6e4a31"


def asteroide(tour):
    def dessiner(g):
        g.ellipse(13, 13, 10.5, 9.5, ROCHE)
        g.ellipse(10, 9, 4, 3, ROCHE_CLAIRE)
        for x0, y0, r in ((16, 16, 2.5), (8, 16, 1.6), (18, 9, 1.2)):
            angle = math.radians(tour * 60)
            x = 13 + (x0 - 13) * math.cos(angle) - (y0 - 13) * math.sin(angle) * 0.6
            y = 13 + (y0 - 13) * math.cos(angle) * 0.9 + (x0 - 13) * math.sin(angle) * 0.6
            g.ellipse(x, y, r, r * 0.85, ROCHE_FONCEE)

    return dessiner


def explosion(cx, cy, taille, etape):
    """Explosion en six temps : éclair, boule de feu, grosse boule, éclats, fumée, étincelles."""

    def dessiner(g):
        if etape == 0:
            g.ellipse(cx, cy, taille * 0.35, taille * 0.35, BLANC)
            g.ellipse(cx, cy, taille * 0.2, taille * 0.2, FLAMME)
        elif etape == 1:
            g.ellipse(cx, cy, taille * 0.7, taille * 0.7, FLAMME_ROUGE)
            g.ellipse(cx, cy, taille * 0.5, taille * 0.5, FLAMME_FORTE)
            g.ellipse(cx, cy, taille * 0.3, taille * 0.3, FLAMME)
        elif etape == 2:
            g.ellipse(cx, cy, taille * 0.9, taille * 0.85, FLAMME_ROUGE)
            g.ellipse(cx, cy, taille * 0.65, taille * 0.6, FLAMME_FORTE)
            g.ellipse(cx - 1, cy - 1, taille * 0.35, taille * 0.35, BLANC)
        elif etape == 3:
            for i in range(10):
                a = i * math.pi / 5
                g.trait(cx + taille * 0.4 * math.cos(a), cy + taille * 0.4 * math.sin(a),
                        cx + taille * 0.95 * math.cos(a), cy + taille * 0.95 * math.sin(a), FLAMME_FORTE, 2)
            g.ellipse(cx, cy, taille * 0.45, taille * 0.45, FLAMME)
        elif etape == 4:
            for i in range(6):
                a = i * math.pi / 3 + 0.4
                g.ellipse(cx + taille * 0.55 * math.cos(a), cy + taille * 0.55 * math.sin(a), taille * 0.25, taille * 0.25, FUMEE)
        else:
            for i in range(8):
                a = i * math.pi / 4 + 0.2
                g.rect(cx + taille * 0.9 * math.cos(a), cy + taille * 0.9 * math.sin(a), 2, 2, FLAMME)

    return dessiner


# ---------- Météore (34 × 42) : traînée de feu, puis éclat ----------

def meteore(tour):
    def dessiner(g):
        for x, haut in ((9, 7), (17, 2), (25, 7)):
            longueur = 12 + round(3 * (1 + math.sin(tour * math.pi / 3 + x)))
            g.ellipse(x, haut + longueur / 2, 2.8, longueur / 2, FLAMME_ROUGE)
            g.ellipse(x, haut + longueur / 1.8, 1.8, longueur / 2.8, FLAMME_FORTE)
            g.ellipse(x, haut + longueur / 1.6, 0.8, longueur / 4, FLAMME)
        g.ellipse(17, 28, 13, 12, ROCHE)
        g.ellipse(12, 23, 5, 4, ROCHE_CLAIRE)
        g.ellipse(22, 32, 3, 2.5, ROCHE_FONCEE)
        g.ellipse(10, 32, 2, 2, ROCHE_FONCEE)
        g.ellipse(24, 23, 1.6, 1.6, ROCHE_FONCEE)

    return dessiner


if __name__ == "__main__":
    ecrire("grenouille", 32, 36, {
        "repos": sequence([grenouille(), grenouille(souffle=1), grenouille(souffle=1), grenouille(), grenouille(),
                           grenouille(yeux="mi"), grenouille(yeux="fermes"), grenouille()], 3.2),
        "saut": sequence([grenouille(souffle=1), grenouille("accroupie"), grenouille("accroupie", yeux="mi"),
                          grenouille("elan"), grenouille("tendue"), grenouille("tendue", bouche="entrouverte")], 0.42, une_fois=True),
        "ouverte": sequence([grenouille("tendue", bouche="entrouverte"), grenouille("tendue", bouche="ouverte"),
                             grenouille("tendue", bouche="grande"), grenouille("tendue", bouche="enorme"),
                             grenouille("tendue", bouche="enorme", yeux="mi"), grenouille("tendue", bouche="grande", yeux="fermes")],
                            0.3, une_fois=True),
        "avale": sequence([grenouille("elan", bouche="pleine", yeux="fermes"), grenouille("accroupie", bouche="pleine", yeux="fermes"),
                           grenouille("accroupie", bouche="pleine", yeux="joie"), grenouille("assise", bouche="pleine", yeux="joie"),
                           grenouille("assise", yeux="joie", souffle=1), grenouille("assise", yeux="joie"),
                           grenouille("assise", yeux="fermes"), grenouille()], 0.9, une_fois=True),
    })
    ecrire("mouche", 18, 14, {"vol": sequence([mouche(a) for a in (-60, -35, -10, 15, 30, 15, -10, -35)], 0.2)})
    ecrire("ballon", 16, 16, {
        "repos": sequence([ballon(a) for a in range(0, 90, 15)], 2.4),
        "vol": sequence([ballon(a) for a in range(0, 90, 11)][:8], 0.32),
    })
    ecrire("panier", 36, 40, {
        "repos": sequence([panier(balance=b) for b in (0, 1, 1, 0, -1, -1)], 2.4),
        "bouge": sequence([panier(39, 3), panier(40, 3, 1), panier(38, 2, -1), panier(35, 1, 1), panier(34, 1),
                           panier(37, 0, -1), panier(37, 0, 1), panier()], 0.6, une_fois=True),
    })
    ecrire("fusee", 20, 34, {"vol": sequence([fusee(l) for l in (6, 8, 7, 9, 8, 6)], 0.36)})
    ecrire("vaisseau", 24, 30, {"vol": sequence([vaisseau(l) for l in (4, 6, 5, 7, 6, 4)], 0.36)})
    ecrire("voilier", 30, 28, {"vol": sequence([voilier(i) for i in range(6)], 1.5)})
    ecrire("oiseau", 28, 22, {"vol": sequence([oiseau(a) for a in (-70, -50, -25, 0, 20, 0, -25, -50)], 0.48)})
    for teinte in TEINTES:
        ecrire(f"planete-{teinte}", 32, 34, {"repos": sequence([planete(teinte, t) for t in range(6)], 3.6)})
    ecrire("bouee", 28, 28, {"repos": sequence([bouee(i) for i in range(6)], 1.8)})
    ecrire("nuage", 41, 21, {"repos": sequence([nuage(t) for t in range(6)], 3.0)}, contour="#7fb6da")
    ecrire("asteroide", 26, 26, {
        "repos": sequence([asteroide(t) for t in range(6)], 2.4),
        "eclat": sequence([explosion(13, 13, 12, e) for e in range(6)], 0.66, une_fois=True),
    })
    ecrire("meteore", 34, 42, {
        "vol": sequence([meteore(t) for t in range(6)], 0.42),
        "eclat": sequence([explosion(17, 26, 15, e) for e in range(6)], 0.72, une_fois=True),
    })
    print("Sprites écrits dans", SORTIE)
