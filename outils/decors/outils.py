"""Outils de dessin pour générer les décors SVG des univers."""
import math


def n(v):
    s = f"{v:.1f}"
    return s[:-2] if s.endswith(".0") else s


def pts(points):
    return " ".join(f"{n(x)},{n(y)}" for x, y in points)


def poly(points, close=True):
    d = "M" + " L".join(f"{n(x)},{n(y)}" for x, y in points)
    return d + (" Z" if close else "")


def lisse(points, close=True):
    """Chemin lissé (Catmull-Rom → Bézier) passant par les points."""
    p = list(points)
    if close:
        p = [p[-1]] + p + [p[0], p[1]]
    else:
        p = [p[0]] + p + [p[-1]]
    d = f"M{n(p[1][0])},{n(p[1][1])}"
    for i in range(1, len(p) - 2):
        p0, p1, p2, p3 = p[i - 1], p[i], p[i + 1], p[i + 2]
        c1 = (p1[0] + (p2[0] - p0[0]) / 6, p1[1] + (p2[1] - p0[1]) / 6)
        c2 = (p2[0] - (p3[0] - p1[0]) / 6, p2[1] - (p3[1] - p1[1]) / 6)
        d += f" C{n(c1[0])},{n(c1[1])} {n(c2[0])},{n(c2[1])} {n(p2[0])},{n(p2[1])}"
    return d + (" Z" if close else "")


def bezier(p0, p1, p2, p3, t):
    u = 1 - t
    return (
        u**3 * p0[0] + 3 * u * u * t * p1[0] + 3 * u * t * t * p2[0] + t**3 * p3[0],
        u**3 * p0[1] + 3 * u * u * t * p1[1] + 3 * u * t * t * p2[1] + t**3 * p3[1],
    )


def tangente(p0, p1, p2, p3, t, e=1e-3):
    a = bezier(p0, p1, p2, p3, max(0, t - e))
    b = bezier(p0, p1, p2, p3, min(1, t + e))
    dx, dy = b[0] - a[0], b[1] - a[1]
    l = math.hypot(dx, dy) or 1
    return dx / l, dy / l


def tube(courbe, largeur, pas=24):
    """Forme pleine autour d'une courbe de Bézier ; largeur(t) donne la demi-largeur."""
    gauche, droite = [], []
    for i in range(pas + 1):
        t = i / pas
        x, y = bezier(*courbe, t)
        tx, ty = tangente(*courbe, t)
        w = largeur(t)
        gauche.append((x - ty * w, y + tx * w))
        droite.append((x + ty * w, y - tx * w))
    return lisse(gauche + droite[::-1])


def tourner(points, angle, centre):
    a = math.radians(angle)
    cx, cy = centre
    return [
        (cx + (x - cx) * math.cos(a) - (y - cy) * math.sin(a), cy + (x - cx) * math.sin(a) + (y - cy) * math.cos(a))
        for x, y in points
    ]


def engrenage(cx, cy, r, dents, hauteur=None):
    hauteur = hauteur or r * 0.22
    points = []
    for i in range(dents):
        a0 = 2 * math.pi * i / dents
        pas = 2 * math.pi / dents
        for k, rr in ((0.0, r), (0.18, r + hauteur), (0.5, r + hauteur), (0.68, r)):
            a = a0 + k * pas
            points.append((cx + rr * math.cos(a), cy + rr * math.sin(a)))
    return poly(points)


def etoile(cx, cy, r, creux=0.32, branches=4, angle=-90):
    points = []
    for i in range(branches * 2):
        a = math.radians(angle + 180 * i / branches)
        rr = r if i % 2 == 0 else r * creux
        points.append((cx + rr * math.cos(a), cy + rr * math.sin(a)))
    return poly(points)
