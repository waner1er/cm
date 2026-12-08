"""Imagier commun aux quatre univers : petits dessins originaux (64 × 64) reconnus par mot.

Chaque dessin a un nom, la liste des mots qui l'appellent (français et anglais, singulier et pluriel,
sans article) et son SVG. Le script écrit :
  - resources/imagier/{nom}.svg   (un dessin par fichier)
  - resources/imagier/mots.json   (mot → nom du dessin), lu par App\\Support\\Imagier

Les couleurs (rouge, blue…) ne sont pas dessinées ici : l'application les montre en pastilles.

Usage : python3 outils/imagier/dessiner.py
"""

import json
from pathlib import Path

RACINE = Path(__file__).resolve().parents[2]
SORTIE = RACINE / "resources/imagier"

ENCRE = "#2b2d42"
ROUGE, ORANGE, JAUNE, VERT, VERT_FONCE = "#e4572e", "#f3a03a", "#f6c945", "#6aa84f", "#3f7d3a"
BLEU, BLEU_CLAIR, VIOLET, ROSE = "#4a90c8", "#9fd3f0", "#8e6cc0", "#f4a6b8"
MARRON, MARRON_CLAIR, BEIGE, GRIS, GRIS_CLAIR, BLANC = "#7a4e2d", "#c98b55", "#f2dcb3", "#8f97a3", "#cfd4da", "#ffffff"


def yeux(x1, x2, y, r=1.8):
    return f'<circle cx="{x1}" cy="{y}" r="{r}" fill="{ENCRE}" stroke="none"/><circle cx="{x2}" cy="{y}" r="{r}" fill="{ENCRE}" stroke="none"/>'


def visage(bouche, sourcils="", yeux_=None, teint=JAUNE):
    return (
        f'<circle cx="32" cy="32" r="24" fill="{teint}"/>'
        + (yeux_ if yeux_ is not None else yeux(24, 40, 28, 2.4))
        + sourcils
        + bouche
    )


def renard(poil, joues):
    return (
        f'<path d="M14 8l8 20 10-8z" fill="{poil}"/><path d="M50 8l-8 20-10-8z" fill="{poil}"/>'
        f'<path d="M8 26c6-6 14-9 24-9s18 3 24 9L32 56z" fill="{poil}"/>'
        f'<path d="M12 30c7 2 13 8 20 24-11-4-18-12-20-24z" fill="{joues}"/>'
        f'<path d="M52 30c-7 2-13 8-20 24 11-4 18-12 20-24z" fill="{joues}"/>'
        f'<circle cx="32" cy="54" r="2.6" fill="{ENCRE}"/>' + yeux(24, 40, 31)
    )


def personne(peau="#f1c7a1", habit=BLEU, derriere="", cheveux="", devant="", sourire=True):
    """Buste : épaules, tête, cheveux ; `derriere` passe sous la tête (cheveux longs, cape), `devant` par-dessus."""
    return (
        derriere
        + f'<path d="M12 62c0-12 9-18 20-18s20 6 20 18z" fill="{habit}"/>'
        + f'<circle cx="32" cy="29" r="12" fill="{peau}"/>'
        + cheveux
        + yeux(27.5, 36.5, 29, 1.6)
        + ('<path d="M28.5 34c2 2 5 2 7 0"/>' if sourire else '')
        + devant
    )


def lunettes():
    return '<circle cx="27.5" cy="29" r="3.6" fill="none" stroke-width="1.8"/><circle cx="36.5" cy="29" r="3.6" fill="none" stroke-width="1.8"/><path d="M31 29h2" stroke-width="1.8"/>'


def position(balle, carton_avant, carton="M18 30h28v26H18z", extra=""):
    """Une balle et un carton ; `carton_avant` : le carton cache la balle (derrière) ou non (sur, devant)."""
    boite = f'<path d="{carton}" fill="{MARRON_CLAIR}"/><path d="M18 30l6-6h28l-6 6M46 30l6-6v26l-6 6" fill="#e0a65a"/>'
    rond = f'<circle cx="{balle[0]}" cy="{balle[1]}" r="8" fill="{ROUGE}"/>'
    return extra + (rond + boite if carton_avant else boite + rond)


# nom : (mots, dessin)
IMAGIER = {
    # ---------- Animaux ----------
    "chat": (["chat", "chats", "chaton", "cat", "cats", "kitten"],
        f'<path d="M16 58c0-13 6-21 16-21s16 8 16 21z" fill="{ORANGE}"/>'
        '<path d="M48 54c9 0 11-9 6-13" fill="none"/>'
        f'<path d="M21 20l-2-12 9 6zM43 20l2-12-9 6z" fill="{ORANGE}"/>'
        f'<circle cx="32" cy="25" r="12" fill="{ORANGE}"/>'
        + yeux(27.5, 36.5, 24) +
        '<path d="M30.5 29l1.5 1.5 1.5-1.5M19 28h6M39 28h6"/>'),
    "chien": (["chien", "chiens", "chiot", "dog", "dogs", "puppy"],
        f'<path d="M14 58c0-11 7-18 18-18s18 7 18 18z" fill="{MARRON_CLAIR}"/>'
        f'<circle cx="32" cy="27" r="13" fill="{MARRON_CLAIR}"/>'
        f'<path d="M20 18c-7 0-9 9-6 17 4 0 7-4 8-10z" fill="{MARRON}"/>'
        f'<path d="M44 18c7 0 9 9 6 17-4 0-7-4-8-10z" fill="{MARRON}"/>'
        f'<ellipse cx="32" cy="33" rx="6.5" ry="5" fill="{BEIGE}"/>'
        f'<ellipse cx="32" cy="30.5" rx="2.6" ry="1.9" fill="{ENCRE}"/>'
        + yeux(27, 37, 24) + '<path d="M32 32.5v3"/>'),
    "grenouille": (["grenouille", "grenouilles", "frog", "frogs"],
        f'<ellipse cx="32" cy="41" rx="21" ry="14" fill="{VERT}"/>'
        f'<circle cx="21" cy="25" r="7" fill="{VERT}"/><circle cx="43" cy="25" r="7" fill="{VERT}"/>'
        f'<circle cx="21" cy="25" r="3.2" fill="{BLANC}"/><circle cx="43" cy="25" r="3.2" fill="{BLANC}"/>'
        + yeux(21, 43, 25.5, 1.6) +
        '<path d="M22 43c6 5 14 5 20 0M12 53l-5 4M52 53l5 4"/>'),
    "vache": (["vache", "vaches", "cow", "cows"],
        f'<path d="M21 16l-6-8M43 16l6-8" stroke="{MARRON}"/>'
        f'<path d="M19 23c-6-3-11-1-13 3 4 3 9 3 13 1zM45 23c6-3 11-1 13 3-4 3-9 3-13 1z" fill="{BLANC}"/>'
        f'<ellipse cx="32" cy="30" rx="15" ry="16" fill="{BLANC}"/>'
        f'<path d="M37 16c5-2 10 2 9 8-5 1-9-3-9-8z" fill="{ENCRE}"/>'
        f'<ellipse cx="32" cy="45" rx="12" ry="8" fill="{ROSE}"/>'
        + yeux(28, 36, 45, 1.6) + yeux(26, 38, 30)),
    "poule": (["poule", "poules", "coq", "poussin", "hen", "chicken", "chickens"],
        f'<path d="M50 32l8-7-1 12" fill="{BLANC}"/>'
        f'<ellipse cx="34" cy="41" rx="18" ry="14" fill="{BLANC}"/>'
        f'<path d="M17 15c0-4 3-5 5-3 1-3 5-3 5 1 2-1 4 1 3 3z" fill="{ROUGE}"/>'
        f'<circle cx="23" cy="24" r="9" fill="{BLANC}"/>'
        f'<path d="M14 23l-7 2 7 2z" fill="{JAUNE}"/><ellipse cx="16" cy="30" rx="2" ry="3" fill="{ROUGE}"/>'
        f'<circle cx="21" cy="22" r="1.6" fill="{ENCRE}" stroke="none"/>'
        '<path d="M30 55v6M38 55v6M32 41c4 4 10 4 14 0"/>'),
    "lapin": (["lapin", "lapins", "rabbit", "rabbits", "bunny"],
        f'<path d="M24 26c-4-10-4-20 0-22 4 2 4 12 2 22zM40 26c4-10 4-20 0-22-4 2-4 12-2 22z" fill="{GRIS_CLAIR}"/>'
        f'<path d="M24.5 22c-1.5-5-1.5-11 0-14M39.5 22c1.5-5 1.5-11 0-14" stroke="{ROSE}"/>'
        f'<circle cx="32" cy="38" r="15" fill="{GRIS_CLAIR}"/>'
        + yeux(26, 38, 35) +
        f'<path d="M30 41h4l-2 2.5z" fill="{ROSE}"/><path d="M32 43.5v2c-2 2-4 1-5 0M32 45.5c2 2 4 1 5 0"/>'),
    "cheval": (["cheval", "chevaux", "poney", "horse", "horses", "pony"],
        f'<path d="M22 60l2-18c-5-6-7-15-2-23l7-9 4 6c10 2 18 10 20 22 1 4-1 7-5 7-4 0-6-2-9-4l-4 1 2 18z" fill="{MARRON_CLAIR}"/>'
        f'<path d="M27 13c-6 8-8 20-4 30" stroke="{MARRON}" stroke-width="5"/>'
        f'<circle cx="37" cy="24" r="1.9" fill="{ENCRE}" stroke="none"/><circle cx="48" cy="37" r="1.3" fill="{ENCRE}" stroke="none"/>'),
    "poisson": (["poisson", "poissons", "fish", "saumon", "truite"],
        f'<path d="M8 32c8-12 26-15 37-3l11-8v22l-11-8c-11 12-29 9-37-3z" fill="{BLEU}"/>'
        '<path d="M26 25c3 4 3 10 0 14"/>'
        f'<circle cx="18" cy="30" r="2.2" fill="{ENCRE}" stroke="none"/>'),
    "oiseau": (["oiseau", "oiseaux", "bird", "birds", "merle", "moineau"],
        f'<path d="M46 27l10 3-10 3z" fill="{JAUNE}"/>'
        f'<path d="M14 40c0-12 8-20 20-20 7 0 11 3 12 7v6c0 13-10 21-22 19-6-1-10-6-10-12z" fill="{BLEU}"/>'
        f'<path d="M20 38c7 0 13 2 15 9-7 2-13 0-15-9z" fill="{BLEU_CLAIR}"/>'
        f'<circle cx="38" cy="29" r="1.9" fill="{ENCRE}" stroke="none"/>'
        '<path d="M28 57l-2 5M34 57l2 5"/>'),
    "papillon": (["papillon", "papillons", "butterfly", "butterflies"],
        f'<path d="M32 31c-4-12-16-20-22-14-6 6 2 16 22 14zM32 31c4-12 16-20 22-14 6 6-2 16-22 14z" fill="{VIOLET}"/>'
        f'<path d="M32 34c-10 0-18 6-14 12 4 6 12 0 14-12zM32 34c10 0 18 6 14 12-4 6-12 0-14-12z" fill="{ROSE}"/>'
        '<path d="M32 20v28" stroke-width="4"/><path d="M32 20c-2-6-6-8-8-8M32 20c2-6 6-8 8-8"/>'),
    "escargot": (["escargot", "escargots", "snail", "snails"],
        f'<path d="M6 54c2-4 6-6 12-6h26c6 0 8-6 8-14h4c2 10-2 20-12 20z" fill="#d9c27a"/>'
        '<path d="M52 34l-3-10M57 34l2-10"/>'
        f'<circle cx="28" cy="34" r="14" fill="{MARRON_CLAIR}"/>'
        '<path d="M28 34a3 3 0 1 1 6 0a7 7 0 1 1-14 0a11 11 0 1 1 22 0" fill="none"/>'),
    "araignee": (["araignée", "araignées", "spider", "spiders"],
        '<path d="M26 30l-12-8-4 6M25 34H11l-4 6M26 38l-12 8-2 6M28 42l-7 12M38 30l12-8 4 6M39 34h14l4 6M38 38l12 8 2 6M36 42l7 12"/>'
        f'<circle cx="32" cy="36" r="10" fill="{ENCRE}"/><circle cx="32" cy="23" r="6" fill="{ENCRE}"/>'
        f'<circle cx="29.5" cy="22" r="1.4" fill="{BLANC}" stroke="none"/><circle cx="34.5" cy="22" r="1.4" fill="{BLANC}" stroke="none"/>'),
    "renard": (["renard", "renards", "fox", "foxes"], renard(ORANGE, BLANC)),
    "loup": (["loup", "loups", "wolf", "wolves"], renard(GRIS, GRIS_CLAIR)),
    "souris": (["souris", "mouse", "mice"],
        f'<circle cx="20" cy="22" r="9" fill="{GRIS_CLAIR}"/><circle cx="44" cy="22" r="9" fill="{GRIS_CLAIR}"/>'
        f'<circle cx="20" cy="22" r="4.5" fill="{ROSE}" stroke="none"/><circle cx="44" cy="22" r="4.5" fill="{ROSE}" stroke="none"/>'
        f'<path d="M15 40c0-10 7-16 17-16s17 6 17 16c0 6-8 10-17 17-9-7-17-11-17-17z" fill="{GRIS_CLAIR}"/>'
        + yeux(26, 38, 37) +
        f'<circle cx="32" cy="51" r="2.2" fill="{ROSE}"/><path d="M22 47l-8 1M42 47l8 1"/>'),
    "abeille": (["abeille", "abeilles", "bee", "bees", "guêpe"],
        f'<ellipse cx="26" cy="20" rx="7" ry="9" fill="#e6f4fb"/><ellipse cx="38" cy="20" rx="7" ry="9" fill="#e6f4fb"/>'
        f'<ellipse cx="32" cy="38" rx="17" ry="12" fill="{JAUNE}"/>'
        '<path d="M28 27c-2 7-2 15 0 22M37 27c-2 7-2 15 0 22" stroke-width="4.5"/>'
        '<path d="M49 38h7M17 31l-5-7"/>'
        f'<circle cx="21" cy="36" r="1.8" fill="{ENCRE}" stroke="none"/>'),
    "serpent": (["serpent", "serpents", "snake", "snakes", "couleuvre", "vipère"],
        f'<path d="M58 30h4l2-2M62 30l2 2" stroke="{ROUGE}"/>'
        f'<path d="M8 52c8 6 16 0 14-8s-12-10-10-18 14-8 20-4 10 12 20 10" stroke="{ENCRE}" stroke-width="10"/>'
        f'<path d="M8 52c8 6 16 0 14-8s-12-10-10-18 14-8 20-4 10 12 20 10" stroke="{VERT}" stroke-width="5.5"/>'
        f'<circle cx="53" cy="31" r="6" fill="{VERT}"/><circle cx="55" cy="29" r="1.4" fill="{ENCRE}" stroke="none"/>'),
    "tortue": (["tortue", "tortues", "turtle", "tortoise"],
        f'<ellipse cx="18" cy="49" rx="4.5" ry="6" fill="{VERT}"/><ellipse cx="44" cy="49" rx="4.5" ry="6" fill="{VERT}"/>'
        f'<circle cx="53" cy="41" r="6.5" fill="{VERT}"/><circle cx="55" cy="39" r="1.4" fill="{ENCRE}" stroke="none"/>'
        f'<path d="M8 47c0-14 10-23 23-23s23 9 23 23z" fill="#8a6a3a"/>'
        '<path d="M20 47l5-11h13l5 11M25 36l-4-8M38 36l4-8"/>'),
    "requin": (["requin", "requins", "shark", "sharks"],
        f'<path d="M28 27l6-15 7 17z" fill="{GRIS}"/>'
        f'<path d="M6 36c10-10 30-14 46-4l8-8v24l-8-8c-14 10-36 8-46-4z" fill="{GRIS}"/>'
        f'<path d="M10 39c12 6 28 6 40 0-12 10-30 10-40 0z" fill="{BLANC}"/>'
        f'<circle cx="16" cy="33" r="1.9" fill="{ENCRE}" stroke="none"/><path d="M24 32v6M28 32v6"/>'),
    "dauphin": (["dauphin", "dauphins", "dolphin", "dolphins", "baleine", "whale"],
        f'<path d="M30 23l3-11 8 13z" fill="#6fa8dc"/>'
        f'<path d="M8 40c6-14 22-22 38-18 6 2 10 6 12 10l-6 2c-2 6-10 12-22 12l-4 8-4-10c-6 0-10-2-14-4z" fill="#6fa8dc"/>'
        f'<circle cx="45" cy="30" r="1.9" fill="{ENCRE}" stroke="none"/>'),
    "chouette": (["chouette", "chouettes", "hibou", "hiboux", "owl", "owls"],
        f'<path d="M14 30c0-12 8-20 18-20s18 8 18 20v14c0 8-8 14-18 14s-18-6-18-14z" fill="{MARRON_CLAIR}"/>'
        '<path d="M16 13l5 8M48 13l-5 8"/>'
        f'<circle cx="24" cy="29" r="7" fill="{BLANC}"/><circle cx="40" cy="29" r="7" fill="{BLANC}"/>'
        + yeux(24, 40, 29, 3) +
        f'<path d="M30 35l2 5 2-5z" fill="{JAUNE}"/><path d="M22 46c4 4 16 4 20 0"/>'),
    "crocodile": (["crocodile", "crocodiles", "alligator"],
        f'<path d="M16 46v8M30 46v8" stroke-width="5"/>'
        f'<path d="M4 40c0-6 6-10 14-10h30l12 4c2 2 0 6-2 6H44v6H14c-6 0-10-2-10-6z" fill="{VERT}"/>'
        f'<circle cx="40" cy="28" r="4" fill="{VERT}"/><circle cx="40.5" cy="27.5" r="1.5" fill="{ENCRE}" stroke="none"/>'
        f'<path d="M44 40l2 3 2-3 2 3 2-3 2 3" stroke="{BLANC}" stroke-width="1.6"/>'),
    "elephant": (["éléphant", "éléphants", "elephant", "elephants"],
        f'<path d="M21 17c-12-4-18 6-14 18 4 8 12 8 16 2zM43 17c12-4 18 6 14 18-4 8-12 8-16 2z" fill="{GRIS}"/>'
        f'<circle cx="32" cy="27" r="14" fill="{GRIS}"/>'
        f'<path d="M28 35c0 10 0 18 6 22 3-1 3-3 1-4-2-4-2-10-2-18z" fill="{GRIS}"/>'
        + yeux(26, 38, 25)),
    "mouton": (["mouton", "moutons", "brebis", "agneau", "sheep", "lamb"],
        '<path d="M25 50v9M39 50v9" stroke-width="3.5"/>'
        f'<circle cx="20" cy="34" r="10" fill="{BLANC}"/><circle cx="44" cy="34" r="10" fill="{BLANC}"/>'
        f'<circle cx="32" cy="27" r="12" fill="{BLANC}"/><circle cx="32" cy="41" r="12" fill="{BLANC}"/>'
        f'<ellipse cx="32" cy="34" rx="7" ry="9" fill="{ENCRE}"/>'
        f'<circle cx="29.5" cy="32" r="1.3" fill="{BLANC}" stroke="none"/><circle cx="34.5" cy="32" r="1.3" fill="{BLANC}" stroke="none"/>'),
    "aigle": (["aigle", "aigles", "eagle", "eagles", "rapace"],
        f'<path d="M8 60c2-14 10-22 22-24h12l-4 24z" fill="{MARRON}"/>'
        f'<path d="M52 24c6 0 8 4 6 10l-6-4h-8l4-6z" fill="{JAUNE}"/>'
        f'<path d="M24 40c-4-12 2-26 16-26 8 0 13 4 14 10l-6 6-10 2c-2 4-6 8-14 8z" fill="{BLANC}"/>'
        f'<circle cx="42" cy="22" r="1.9" fill="{ENCRE}" stroke="none"/>'),
    "fourmi": (["fourmi", "fourmis", "ant", "ants"],
        '<path d="M22 34l-6 12M30 36l-2 14M38 36l4 14M24 30l-10-6M44 28l8-8M46 26l10-2"/>'
        f'<ellipse cx="16" cy="34" rx="9" ry="7" fill="{ENCRE}"/><circle cx="32" cy="32" r="5" fill="{ENCRE}"/>'
        f'<circle cx="45" cy="28" r="6" fill="{ENCRE}"/>'),

    # ---------- Aliments ----------
    "pomme": (["pomme", "pommes", "apple", "apples"],
        f'<path d="M32 18c-8-6-22-2-22 14 0 14 10 24 18 24 2 0 3-1 4-1s2 1 4 1c8 0 18-10 18-24 0-16-14-20-22-14z" fill="{ROUGE}"/>'
        f'<path d="M32 18c0-6 2-10 4-12"/><path d="M35 12c4-6 12-6 14-2-4 4-10 4-14 2z" fill="{VERT}"/>'),
    "banane": (["banane", "bananes", "banana", "bananas"],
        f'<path d="M12 16c1 24 17 38 42 34 2-2 2-4 0-5-20 2-31-10-35-28-2-2-6-2-7-1z" fill="{JAUNE}"/>'
        '<path d="M12 16l-1-6 5-1"/>'),
    "carotte": (["carotte", "carottes", "carrot", "carrots"],
        f'<path d="M44 21c0-8 4-12 8-14M46 24c6-2 10 0 12 4M42 20c-2-6-2-12 2-16" stroke="{VERT_FONCE}" stroke-width="3"/>'
        f'<path d="M40 19L13 55c-2 3 0 5 3 3l34-28c4-5-1-14-10-11z" fill="{ORANGE}"/>'
        '<path d="M30 33l4 3M23 43l4 3"/>'),
    "pain": (["pain", "pains", "baguette", "bread"],
        f'<path d="M8 40c0-12 10-20 24-20s24 8 24 20v8c0 4-2 6-6 6H14c-4 0-6-2-6-6z" fill="#e0a65a"/>'
        '<path d="M20 28l4 8M30 26l4 8M40 28l4 8"/>'),
    "lait": (["lait", "milk", "bouteille de lait"],
        f'<path d="M20 22l6-10h12l6 10v36H20z" fill="{BLANC}"/>'
        f'<path d="M20 34h24v13H20z" fill="{BLEU_CLAIR}"/><path d="M20 22h24M26 8h12v4H26z"/>'),
    "fromage": (["fromage", "fromages", "cheese"],
        f'<path d="M8 46l40-24 10 8v22H8z" fill="{JAUNE}"/><path d="M8 46l40-24 10 8z" fill="#fbe08a"/>'
        f'<circle cx="22" cy="51" r="2.5" fill="{ORANGE}"/><circle cx="40" cy="48" r="3" fill="{ORANGE}"/><circle cx="51" cy="44" r="2" fill="{ORANGE}"/>'),
    "oeuf": (["œuf", "œufs", "oeuf", "oeufs", "egg", "eggs"],
        f'<ellipse cx="32" cy="35" rx="16" ry="21" fill="#fff6e6"/>'),
    "sucre": (["sucre", "sugar", "morceau de sucre"],
        f'<path d="M12 32h18v18H12zM34 32h18v18H34zM23 14h18v18H23z" fill="{BLANC}"/>'),
    "sel": (["sel", "salt", "salière"],
        f'<path d="M20 30h24v24c0 2-2 4-4 4H24c-2 0-4-2-4-4z" fill="{BLANC}"/>'
        f'<path d="M20 30c0-9 5-14 12-14s12 5 12 14z" fill="{GRIS_CLAIR}"/>'
        + "".join(f'<circle cx="{x}" cy="{y}" r="1.2" fill="{ENCRE}" stroke="none"/>' for x, y in [(27, 23), (32, 21), (37, 23)])
        + "".join(f'<circle cx="{x}" cy="{y}" r=".9" fill="{GRIS}" stroke="none"/>' for x, y in [(26, 44), (31, 48), (37, 45), (28, 52), (35, 52), (33, 40)])),
    "farine": (["farine", "flour"],
        f'<path d="M18 18h28l-2 6c6 6 8 20 6 30-2 4-6 6-18 6s-16-2-18-6c-2-10 0-24 6-30z" fill="{BEIGE}"/>'
        f'<path d="M20 24h24M32 50V32M32 36l-4-4M32 40l-4-4M32 36l4-4M32 40l4-4" stroke="{MARRON_CLAIR}"/>'),
    "riz": (["riz", "rice", "bol de riz"],
        f'<path d="M12 34c2-10 12-14 20-14s18 4 20 14z" fill="{BLANC}"/>'
        f'<path d="M8 34h48c0 14-10 22-24 22S8 48 8 34z" fill="{BLEU}"/>'
        '<path d="M22 28l2 1M30 25l2 1M38 27l2 1M27 31l2 1M35 31l2 1"/>'),
    "huile": (["huile", "oil", "bouteille d’huile"],
        f'<path d="M26 6h12v7H26z" fill="{VERT_FONCE}"/>'
        f'<path d="M26 13h12l4 7v34c0 2-2 4-4 4H26c-2 0-4-2-4-4V20z" fill="#f2d45c"/>'
        f'<path d="M22 32h20v12H22z" fill="{BLANC}"/>'),
    "chocolat": (["chocolat", "chocolate", "tablette de chocolat"],
        f'<rect x="14" y="8" width="36" height="48" rx="3" fill="{MARRON}"/>'
        '<path d="M14 24h36M14 40h36M26 8v48M38 8v48" stroke="#5b371d"/>'),
    "cerise": (["cerise", "cerises", "cherry", "cherries"],
        f'<path d="M22 35c2-12 8-20 14-24M42 37c-2-12-4-20-6-26"/>'
        f'<path d="M36 11c6-4 14-2 16 2-6 4-12 2-16-2z" fill="{VERT}"/>'
        f'<circle cx="22" cy="44" r="10" fill="{ROUGE}"/><circle cx="43" cy="46" r="10" fill="{ROUGE}"/>'),
    "fraise": (["fraise", "fraises", "strawberry", "strawberries"],
        f'<path d="M32 58c-12-4-22-18-20-30 2-6 10-8 20-6 10-2 18 0 20 6 2 12-8 26-20 30z" fill="{ROUGE}"/>'
        f'<path d="M18 22l7 5 7-8 7 8 7-5-4 9H22z" fill="{VERT}"/>'
        + "".join(f'<circle cx="{x}" cy="{y}" r="1.1" fill="{JAUNE}" stroke="none"/>' for x, y in [(24, 36), (32, 34), (40, 36), (27, 44), (37, 44), (32, 51)])),
    "poire": (["poire", "poires", "pear", "pears"],
        f'<path d="M32 12c-4 0-6 4-6 10 0 6-12 12-12 24 0 10 8 16 18 16s18-6 18-16c0-12-12-18-12-24 0-6-2-10-6-10z" fill="#b5cc5a"/>'
        f'<path d="M32 12c0-4 1-6 3-8"/><path d="M34 9c4-4 10-4 12-1-4 3-8 3-12 1z" fill="{VERT}"/>'),
    "salade": (["salade", "laitue", "salad", "lettuce"],
        f'<ellipse cx="32" cy="40" rx="24" ry="16" fill="#9ccc65"/>'
        f'<path d="M16 38c4-10 12-14 16-14s12 4 16 14c-6-4-10-4-16-2-6-2-10-2-16 2z" fill="{VERT}"/>'
        '<path d="M32 36v18M24 44l8 6 8-6"/>'),

    # ---------- École ----------
    "livre": (["livre", "livres", "book", "books", "cahier", "cahiers"],
        f'<path d="M32 20c-8-6-18-6-26-4v36c8-2 18-2 26 4zM32 20c8-6 18-6 26-4v36c-8-2-18-2-26 4z" fill="{BLANC}"/>'
        '<path d="M32 20v36M12 24c5-1 10-1 14 1M12 31c5-1 10-1 14 1M38 25c4-2 9-2 14-1M38 32c4-2 9-2 14-1"/>'),
    "crayon": (["crayon", "crayons", "pencil", "pencils", "crayon de couleur"],
        f'<path d="M14 50l30-30 8 8-30 30-10 2z" fill="{JAUNE}"/>'
        f'<path d="M14 50l-2 10 10-2z" fill="{BEIGE}"/><path d="M12 60l1-5 4 4z" fill="{ENCRE}"/>'
        f'<path d="M44 20l5-5c2-2 4-2 6 0l2 2c2 2 2 4 0 6l-5 5z" fill="{ROSE}"/>'),
    "gomme": (["gomme", "gommes", "rubber", "eraser"],
        f'<rect x="10" y="22" width="44" height="22" rx="4" fill="{ROSE}"/>'
        f'<path d="M34 22h16a4 4 0 0 1 4 4v14a4 4 0 0 1-4 4H34z" fill="{BLEU}"/>'),
    "regle": (["règle", "règles", "ruler", "rulers"],
        f'<rect x="4" y="24" width="56" height="16" rx="2" fill="{JAUNE}"/>'
        '<path d="M10 24v6M16 24v4M22 24v6M28 24v4M34 24v6M40 24v4M46 24v6M52 24v4" stroke-width="1.6"/>'),
    "ciseaux": (["ciseaux", "scissors", "paire de ciseaux"],
        f'<path d="M22 26l36 16M22 38l36-16" stroke="{GRIS}" stroke-width="5"/>'
        '<path d="M22 26l36 16M22 38l36-16" stroke-width="1.2"/>'
        f'<circle cx="14" cy="22" r="8" fill="{ROUGE}"/><circle cx="14" cy="42" r="8" fill="{ROUGE}"/>'
        f'<circle cx="14" cy="22" r="3.5" fill="{BLANC}"/><circle cx="14" cy="42" r="3.5" fill="{BLANC}"/>'),
    "stylo": (["stylo", "stylos", "pen", "pens", "feutre", "feutres"],
        f'<path d="M14 50l30-30 8 8-30 30-10 2z" fill="{BLEU}"/>'
        f'<path d="M14 50l-2 10 10-2z" fill="{GRIS_CLAIR}"/><path d="M40 24l10 10" stroke-width="4"/>'),
    "colle": (["colle", "glue", "bâton de colle", "tube de colle"],
        f'<rect x="22" y="22" width="20" height="36" rx="3" fill="{BLANC}"/>'
        f'<rect x="22" y="8" width="20" height="14" rx="3" fill="{VIOLET}"/>'
        f'<path d="M22 32h20v14H22z" fill="{JAUNE}"/>'),
    "cartable": (["cartable", "cartables", "sac", "sac à dos", "schoolbag", "bag", "backpack"],
        '<path d="M24 20c0-7 16-7 16 0"/>'
        f'<rect x="10" y="20" width="44" height="38" rx="6" fill="{ROUGE}"/>'
        f'<path d="M10 30c0-6 4-10 10-10h24c6 0 10 4 10 10v10H10z" fill="#c2410c"/>'
        f'<rect x="28" y="36" width="8" height="8" rx="1" fill="{JAUNE}"/>'),
    "trousse": (["trousse", "trousses", "pencil case"],
        f'<path d="M8 28c0-4 4-8 8-8h32c4 0 8 4 8 8v14c0 4-4 8-8 8H16c-4 0-8-4-8-8z" fill="{BLEU}"/>'
        '<path d="M10 30h44" stroke-dasharray="3 3"/><path d="M48 30v10" stroke-width="3"/>'),
    "taille-crayon": (["taille-crayon", "taille-crayons", "sharpener"],
        f'<rect x="14" y="20" width="36" height="26" rx="3" fill="#7fb7d8"/>'
        f'<circle cx="26" cy="33" r="6" fill="{ENCRE}"/><path d="M36 26h10M36 40h10"/>'),
    "compas": (["compas"],
        '<path d="M32 16L20 56M32 16l12 40"/>'
        f'<circle cx="32" cy="12" r="5" fill="{GRIS}"/><path d="M42 50l5 10 1-8z" fill="{JAUNE}"/>'),
    "equerre": (["équerre", "équerres", "set square"],
        f'<path d="M12 56V8l44 48z" fill="#bfe3f3"/><path d="M20 48V28l19 20z" fill="{BLANC}"/>'
        '<path d="M12 16h4M12 24h4M12 32h4M12 40h4"/>'),
    "tableau-noir": (["tableau noir", "board", "blackboard", "whiteboard"],
        '<path d="M16 46l-4 14M48 46l4 14"/>'
        f'<rect x="6" y="10" width="52" height="36" rx="2" fill="{MARRON}"/>'
        f'<rect x="10" y="14" width="44" height="28" fill="{VERT_FONCE}"/>'
        f'<path d="M16 22h4M18 20v4M24 22h4M32 20l4 4M36 20l-4 4M16 32h20" stroke="{BLANC}"/>'),
    "chaise": (["chaise", "chaises", "chair", "chairs"],
        f'<path d="M18 40v18M46 40v18M22 46h20"/>'
        f'<path d="M18 6h6v32h-6zM40 6h6v32h-6z" fill="{MARRON_CLAIR}"/>'
        f'<path d="M24 12h16M24 20h16" stroke-width="4" stroke="{MARRON}"/>'
        f'<path d="M14 36h36v6H14z" fill="{MARRON_CLAIR}"/>'),
    "ecole": (["école", "écoles", "school"],
        f'<rect x="8" y="26" width="48" height="32" fill="{BEIGE}"/>'
        f'<path d="M4 28L32 10l28 18z" fill="{ROUGE}"/>'
        f'<rect x="27" y="42" width="10" height="16" fill="{MARRON}"/>'
        f'<rect x="13" y="34" width="9" height="8" fill="{BLEU_CLAIR}"/><rect x="42" y="34" width="9" height="8" fill="{BLEU_CLAIR}"/>'
        f'<path d="M32 10V2h8v4h-8" fill="{BLEU}"/>'),

    # ---------- Instruments ----------
    "violon": (["violon", "violons", "violin", "violoncelle", "contrebasse", "alto"],
        f'<rect x="30" y="4" width="4" height="24" fill="{ENCRE}"/>'
        f'<path d="M32 26c-6 0-12-2-12 6 0 4 4 6 4 8s-6 4-6 10c0 8 8 10 14 10s14-2 14-10c0-6-6-8-6-10s4-4 4-8c0-8-6-6-12-6z" fill="#b5651d"/>'
        '<path d="M26 42c2 2 2 6 0 8M38 42c-2 2-2 6 0 8M28 48h8"/><path d="M31 26v28M33 26v28" stroke-width="1"/>'),
    "guitare": (["guitare", "guitares", "guitar", "banjo"],
        f'<rect x="30" y="4" width="4" height="28" fill="{MARRON}"/><rect x="28" y="2" width="8" height="6" rx="1" fill="{MARRON}"/>'
        f'<path d="M32 28c-8 0-12 4-10 10-6 2-8 8-6 12 2 6 10 9 16 9s14-3 16-9c2-4 0-10-6-12 2-6-2-10-10-10z" fill="#e0a65a"/>'
        f'<circle cx="32" cy="45" r="4.5" fill="{ENCRE}"/>'),
    "trompette": (["trompette", "trompettes", "trumpet", "cor", "tuba", "trombone"],
        '<path d="M14 34c0 8 26 8 26 0" fill="none"/>'
        f'<path d="M18 18h4v10h-4zM25 18h4v10h-4zM32 18h4v10h-4z" fill="{JAUNE}"/>'
        f'<rect x="10" y="27" width="30" height="7" fill="{JAUNE}"/><path d="M40 30l16-11v23z" fill="{JAUNE}"/>'
        '<path d="M4 30.5h6"/>'),
    "flute": (["flûte", "flûtes", "flute", "recorder", "clarinette", "hautbois"],
        f'<path d="M8 52L54 10" stroke="{ENCRE}" stroke-width="10"/><path d="M8 52L54 10" stroke="{GRIS_CLAIR}" stroke-width="5.5"/>'
        + "".join(f'<circle cx="{x}" cy="{y}" r="1.4" fill="{ENCRE}" stroke="none"/>' for x, y in [(22, 39), (28, 33.5), (34, 28), (40, 22.5)])),
    "harpe": (["harpe", "harpes", "harp"],
        f'<path d="M14 58V10c14 0 26 10 30 22l8 26z" fill="none" stroke="{MARRON}" stroke-width="4"/>'
        '<path d="M20 13v43M26 15v42M32 19v39M38 24v34M44 32v26" stroke-width="1.2"/>'),
    "piano": (["piano", "pianos", "clavier"],
        f'<rect x="6" y="18" width="52" height="30" rx="2" fill="{BLANC}"/>'
        '<path d="M13.4 18v30M20.8 18v30M28.2 18v30M35.6 18v30M43 18v30M50.4 18v30" stroke-width="1.4"/>'
        + "".join(f'<rect x="{x}" y="18" width="4" height="17" fill="{ENCRE}"/>' for x in (11.4, 18.8, 33.6, 41, 48.4))),
    "tambour": (["tambour", "tambours", "drum", "drums", "batterie"],
        '<path d="M20 6l10 14M48 4l-8 16" stroke-width="3"/>'
        f'<path d="M12 22v24c0 4 9 8 20 8s20-4 20-8V22" fill="{ROUGE}"/>'
        f'<ellipse cx="32" cy="22" rx="20" ry="7" fill="{BEIGE}"/>'
        '<path d="M14 28l8 22 8-22 8 22 8-22" stroke-width="1.4"/>'),
    "xylophone": (["xylophone", "xylophones", "métallophone"],
        "".join(f'<rect x="{6 + i * 9}" y="{14 + i * 3}" width="7" height="{38 - i * 6}" rx="1.5" fill="{c}"/>' for i, c in enumerate([ROUGE, ORANGE, JAUNE, VERT, BLEU, VIOLET]))),

    # ---------- Transports ----------
    "velo": (["vélo", "vélos", "bicyclette", "bike", "bicycle"],
        '<circle cx="15" cy="42" r="11" fill="none" stroke-width="3"/><circle cx="49" cy="42" r="11" fill="none" stroke-width="3"/>'
        f'<path d="M15 42l10-16h16l8 16M25 26l9 16H15M34 42l7-16M20 21h9M39 21h7" stroke="{ROUGE}" stroke-width="3"/>'),
    "voiture": (["voiture", "voitures", "auto", "car", "cars", "taxi"],
        f'<path d="M6 44v-8c0-3 2-5 5-5h6l6-9h18l8 9h5c3 0 5 2 5 5v8z" fill="{ROUGE}"/>'
        f'<path d="M25 25h7v6H21zM36 25h4l5 6h-9z" fill="{BLEU_CLAIR}"/>'
        f'<circle cx="18" cy="45" r="6" fill="{ENCRE}"/><circle cx="46" cy="45" r="6" fill="{ENCRE}"/>'
        f'<circle cx="18" cy="45" r="2" fill="{GRIS_CLAIR}" stroke="none"/><circle cx="46" cy="45" r="2" fill="{GRIS_CLAIR}" stroke="none"/>'),
    "avion": (["avion", "avions", "plane", "aeroplane", "airplane"],
        f'<path d="M10 28L6 16h6l8 12z" fill="{BLEU}"/>'
        f'<path d="M6 34c0-4 4-6 10-6h34c4 0 8 3 8 6s-4 6-8 6H16c-6 0-10-2-10-6z" fill="{BLANC}"/>'
        f'<path d="M28 34l-8 18h8l14-18z" fill="{BLEU}"/>'
        + "".join(f'<circle cx="{x}" cy="32" r="1.3" fill="{BLEU}" stroke="none"/>' for x in (22, 28, 34, 40, 46))),
    "train": (["train", "trains", "locomotive", "tgv", "métro", "tramway"],
        f'<rect x="14" y="8" width="8" height="10" fill="{ENCRE}"/>'
        f'<path d="M8 18h30v28H8zM38 26h18v20H38z" fill="{VERT}"/>'
        f'<rect x="42" y="30" width="10" height="8" fill="{BLEU_CLAIR}"/>'
        f'<circle cx="16" cy="50" r="6" fill="{ENCRE}"/><circle cx="32" cy="50" r="6" fill="{ENCRE}"/><circle cx="48" cy="50" r="6" fill="{ENCRE}"/>'),
    "bateau": (["bateau", "bateaux", "voilier", "boat", "boats", "ship", "navire", "caravelle"],
        f'<path d="M32 8v34"/><path d="M34 10l16 28H34z" fill="{BLANC}"/><path d="M30 14L18 38h12z" fill="{BLANC}"/>'
        f'<path d="M6 42h52l-8 12H14z" fill="{MARRON_CLAIR}"/>'
        f'<path d="M4 58c4-3 8-3 12 0s8 3 12 0 8-3 12 0 8 3 12 0 8-3 8-3" stroke="{BLEU}"/>'),
    "bus": (["bus", "autobus", "car scolaire", "school bus"],
        f'<rect x="6" y="14" width="52" height="34" rx="5" fill="{JAUNE}"/>'
        + "".join(f'<rect x="{x}" y="20" width="9" height="10" rx="1" fill="{BLEU_CLAIR}"/>' for x in (11, 23, 35, 47))
        + f'<circle cx="18" cy="50" r="6" fill="{ENCRE}"/><circle cx="46" cy="50" r="6" fill="{ENCRE}"/>'),

    # ---------- Nature, maisons ----------
    "arbre": (["arbre", "arbres", "tree", "trees", "forêt", "forest"],
        f'<rect x="28" y="36" width="8" height="22" fill="{MARRON}"/>'
        f'<circle cx="22" cy="30" r="12" fill="{VERT}"/><circle cx="42" cy="30" r="12" fill="{VERT}"/><circle cx="32" cy="18" r="13" fill="{VERT}"/>'),
    "fleur": (["fleur", "fleurs", "flower", "flowers", "tulipe", "tulipe", "tulipes", "tulip", "tulips", "bouquet", "marguerite"],
        f'<path d="M32 36v24" stroke="{VERT_FONCE}" stroke-width="3"/><path d="M32 50c-6-6-12-6-14-2 4 4 10 4 14 2z" fill="{VERT}"/>'
        + "".join(f'<circle cx="{x}" cy="{y}" r="7" fill="{ROSE}"/>' for x, y in [(32, 14), (41, 21), (38, 32), (26, 32), (23, 21)])
        + f'<circle cx="32" cy="24" r="5.5" fill="{JAUNE}"/>'),
    "soleil": (["soleil", "sun", "sunny", "ensoleillé", "il fait beau", "it’s sunny", "it's sunny"],
        '<path d="M32 4v8M32 52v8M4 32h8M52 32h8M12 12l6 6M46 46l6 6M12 52l6-6M46 18l6-6" stroke-width="3"/>'
        f'<circle cx="32" cy="32" r="13" fill="{JAUNE}"/>'),
    "lune": (["lune", "moon", "croissant de lune"],
        f'<path d="M40 8a24 24 0 1 0 14 40A20 20 0 0 1 40 8z" fill="{JAUNE}"/>'),
    "etoile": (["étoile", "étoiles", "star", "stars"],
        f'<path d="M32 6l7.6 16.4 17.9 2.2-13.2 12.3 3.4 17.7L32 45.8l-15.7 8.8 3.4-17.7L6.5 24.6l17.9-2.2z" fill="{JAUNE}"/>'),
    "montagne": (["montagne", "montagnes", "mountain", "mountains", "mont", "sommet"],
        f'<path d="M4 56L24 18l10 16 8-12 18 34z" fill="{GRIS}"/>'
        f'<path d="M24 18l-6 11 4-2 3 3 4-3zM42 22l-4 6 3-1 2 2 3-2z" fill="{BLANC}"/>'),
    "nuage": (["nuage", "nuages", "cloud", "clouds", "cloudy", "nuageux"],
        f'<path d="M16 46c-6 0-10-4-10-9s4-9 10-9c1-8 8-14 16-14 7 0 13 5 15 11 7 0 11 5 11 11s-4 10-10 10z" fill="{BLANC}"/>'),
    "pluie": (["pluie", "il pleut", "rain", "rainy", "it’s rainy", "it's rainy", "it’s raining", "pluvieux"],
        f'<path d="M16 36c-6 0-10-4-10-9s4-9 10-9c1-8 8-14 16-14 7 0 13 5 15 11 7 0 11 5 11 11s-4 10-10 10z" fill="{GRIS_CLAIR}"/>'
        f'<path d="M18 44l-3 8M30 44l-3 8M42 44l-3 8M24 52l-3 8M36 52l-3 8" stroke="{BLEU}" stroke-width="3"/>'),
    "neige": (["neige", "il neige", "snow", "snowy", "it’s snowy", "it's snowy", "flocon"],
        f'<path d="M16 34c-6 0-10-4-10-9s4-9 10-9c1-8 8-14 16-14 7 0 13 5 15 11 7 0 11 5 11 11s-4 10-10 10z" fill="{GRIS_CLAIR}"/>'
        f'<path d="M20 42v10M15 47h10M17 44l6 6M23 44l-6 6M40 46v10M35 51h10M37 48l6 6M43 48l-6 6" stroke="{BLEU}" stroke-width="2"/>'),
    "maison": (["maison", "maisons", "house", "home", "houses"],
        f'<rect x="12" y="30" width="40" height="28" fill="{BEIGE}"/>'
        f'<path d="M8 32L32 10l24 22z" fill="{ROUGE}"/>'
        f'<rect x="27" y="42" width="10" height="16" fill="{MARRON}"/><rect x="16" y="36" width="8" height="8" fill="{BLEU_CLAIR}"/><rect x="40" y="36" width="8" height="8" fill="{BLEU_CLAIR}"/>'),
    "chateau": (["château", "châteaux", "château fort", "castle", "forteresse", "donjon"],
        f'<path d="M6 58V20h4v4h4v-4h4v38zM46 58V20h4v4h4v-4h4v38z" fill="{GRIS_CLAIR}"/>'
        f'<path d="M18 58V30h4v4h4v-4h4v4h4v-4h4v4h4v-4h4v28z" fill="{GRIS_CLAIR}"/>'
        f'<path d="M27 58V48a5 5 0 0 1 10 0v10z" fill="{MARRON}"/>'
        f'<path d="M12 20V8l8 4-8 4" fill="{ROUGE}"/>'),
    "mer": (["mer", "mers", "océan", "océans", "sea", "ocean", "vague", "vagues"],
        f'<path d="M4 30c5-5 10-5 15 0s10 5 15 0 10-5 15 0 10 5 11 0v28H4z" fill="{BLEU}"/>'
        f'<path d="M8 42c4-3 8-3 12 0s8 3 12 0 8-3 12 0 8 3 12 0" stroke="{BLEU_CLAIR}"/>'),

    # ---------- Émotions ----------
    "content": (["content", "contente", "heureux", "heureuse", "joyeux", "joie", "happy", "glad"],
        visage('<path d="M22 38c4 7 16 7 20 0"/>')),
    "triste": (["triste", "tristesse", "sad", "unhappy"],
        visage('<path d="M22 44c4-6 16-6 20 0"/>', f'<path d="M41 31c1 3 3 4 3 6a2 2 0 0 1-4 0c0-2 1-3 1-6z" fill="{BLEU_CLAIR}"/>')),
    "en-colere": (["en colère", "fâché", "fâchée", "colère", "angry", "cross", "mad"],
        visage('<path d="M24 44h16"/>', '<path d="M18 22l9 4M46 22l-9 4" stroke-width="3"/>', teint="#f28c6b")),
    "effraye": (["effrayé", "effrayée", "peur", "j’ai peur", "scared", "afraid", "frightened"],
        visage(f'<ellipse cx="32" cy="43" rx="5" ry="7" fill="{ENCRE}"/>', '<path d="M18 20c3-3 7-3 9-1M46 20c-3-3-7-3-9-1"/>',
               yeux_=f'<circle cx="24" cy="29" r="4" fill="{BLANC}"/><circle cx="40" cy="29" r="4" fill="{BLANC}"/>' + yeux(24, 40, 29, 1.6))),
    "fatigue": (["fatigué", "fatiguée", "fatigue", "tired", "sleepy"],
        visage('<path d="M27 43h10"/><path d="M46 14h6l-6 6h6" stroke-width="1.8"/>', yeux_='<path d="M19 29c2 2 8 2 10 0M35 29c2 2 8 2 10 0"/>')),
    "surpris": (["surpris", "surprise", "étonné", "étonnée", "surprised"],
        visage(f'<circle cx="32" cy="43" r="5" fill="{ENCRE}"/>', '<path d="M18 19c3-3 7-3 9-1M46 19c-3-3-7-3-9-1"/>')),
    "malade": (["malade", "sick", "ill"],
        visage('<path d="M24 44c3-3 5-3 8 0s5 3 8 0"/>', f'<path d="M36 46l14 6" stroke="{ROUGE}" stroke-width="3"/>', teint="#b9dc8a")),
    "affame": (["affamé", "affamée", "faim", "j’ai faim", "hungry"],
        visage(f'<path d="M21 38c4 8 18 8 22 0z" fill="{ENCRE}"/><path d="M38 42c4-1 7 2 6 6-3 1-6-2-6-6z" fill="{ROSE}"/>'
               f'<path d="M50 40c1 3 3 4 3 6a2 2 0 0 1-4 0c0-2 1-3 1-6z" fill="{BLEU_CLAIR}"/>')),

    # ---------- Formes ----------
    "carre": (["carré", "carrés", "square"], f'<rect x="12" y="12" width="40" height="40" fill="{BLEU_CLAIR}"/>'),
    "rectangle": (["rectangle", "rectangles"], f'<rect x="6" y="18" width="52" height="28" fill="{BLEU_CLAIR}"/>'),
    "triangle": (["triangle", "triangles"], f'<path d="M32 8l26 46H6z" fill="{BLEU_CLAIR}"/>'),
    "cercle": (["cercle", "cercles", "rond", "disque", "circle"], f'<circle cx="32" cy="32" r="24" fill="{BLEU_CLAIR}"/>'),
    "losange": (["losange", "losanges", "rhombus"], f'<path d="M32 4l20 28-20 28-20-28z" fill="{BLEU_CLAIR}"/>'),
    "cube": (["cube", "cubes", "dé"],
        f'<path d="M14 22l18-10 18 10-18 10z" fill="#d7eef9"/><path d="M14 22v22l18 10V32z" fill="{BLEU_CLAIR}"/><path d="M50 22v22L32 54V32z" fill="#7fb7d8"/>'),
    "cylindre": (["cylindre", "cylindres", "cylinder"],
        f'<path d="M16 16v32c0 5 7 8 16 8s16-3 16-8V16" fill="{BLEU_CLAIR}"/><ellipse cx="32" cy="16" rx="16" ry="7" fill="#d7eef9"/>'),
    "pyramide": (["pyramide", "pyramides", "pyramid"],
        f'<path d="M32 8L8 46l24 10z" fill="{BLEU_CLAIR}"/><path d="M32 8l24 38-24 10z" fill="#7fb7d8"/>'),
    "boule": (["boule", "boules", "sphère", "sphere", "ballon", "balle", "ball"],
        f'<circle cx="32" cy="32" r="24" fill="{BLEU_CLAIR}"/><ellipse cx="24" cy="23" rx="6" ry="4" fill="{BLANC}" stroke="none" transform="rotate(-30 24 23)"/>'),
    # ---------- Lot 2 : objets, matières ----------
    "caillou": (["caillou", "cailloux", "pierre", "pierres", "rocher", "rochers", "stone", "stones", "rock"],
        f'<path d="M8 50c0-8 6-14 14-14 6 0 10 4 12 10 2 6-2 10-12 10s-14-1-14-6z" fill="{GRIS}"/>'
        f'<path d="M30 30c2-8 10-12 18-10s12 10 10 16-8 10-16 8-14-6-12-14z" fill="{GRIS_CLAIR}"/>'),
    "table": (["table", "tables", "bureau", "desk"],
        f'<path d="M12 34v24M52 34v24M18 34v18M46 34v18" stroke-width="3"/>'
        f'<path d="M6 28h52v7H6z" fill="{MARRON_CLAIR}"/>'),
    "fenetre": (["fenêtre", "fenêtres", "vitre", "vitres", "window", "windows", "carreau"],
        f'<rect x="12" y="8" width="40" height="48" rx="2" fill="{BLANC}"/>'
        f'<rect x="16" y="12" width="32" height="40" fill="{BLEU_CLAIR}"/>'
        f'<path d="M32 12v40M16 32h32"/><path d="M20 20l6-6M22 26l10-10" stroke="{BLANC}" stroke-width="2"/>'),
    "bois": (["bois", "bûche", "bûches", "wood", "planche"],
        f'<path d="M10 24h38v20H10z" fill="#b07a45"/><ellipse cx="48" cy="34" rx="7" ry="10" fill="{BEIGE}"/>'
        '<path d="M48 30a3 4 0 1 1 0 8M16 30h18M20 38h20"/>'),
    "sable": (["sable", "sand", "plage", "beach", "seau"],
        f'<path d="M4 56c8-12 18-16 28-16s20 4 28 16z" fill="#f2d48a"/>'
        f'<path d="M22 22h20l-3 18H25z" fill="{ROUGE}"/><path d="M24 22c0-8 16-8 16 0"/>'
        f'<path d="M46 44l8-20" stroke-width="3"/>'),
    "verre": (["verre", "verres", "glass", "verre d’eau", "verre d’eau claire"],
        f'<path d="M18 10h28l-4 46H22z" fill="#eaf6fd"/><path d="M20 26h24l-2.6 30H22.6z" fill="{BLEU_CLAIR}"/>'),
    "mur": (["mur", "murs", "wall", "walls", "brique", "briques", "muraille"],
        f'<rect x="6" y="12" width="52" height="40" fill="#d0704a"/>'
        '<path d="M6 22h52M6 32h52M6 42h52M20 12v10M40 12v10M12 22v10M30 22v10M48 22v10M20 32v10M40 32v10M12 42v10M30 42v10M48 42v10" stroke-width="1.8"/>'),
    "carton": (["carton", "cartons", "boîte", "boîtes", "box", "boxes", "caisse", "colis"],
        f'<path d="M10 24h36v30H10z" fill="{MARRON_CLAIR}"/><path d="M10 24l8-10h36l-8 10M46 24l8-10v30l-8 10" fill="#e0a65a"/>'
        '<path d="M24 24v8h8v-8"/>'),
    "eau": (["eau", "water", "goutte", "gouttes", "goutte d’eau"],
        f'<path d="M32 6c8 14 18 24 18 34a18 18 0 0 1-36 0c0-10 10-20 18-34z" fill="{BLEU}"/>'
        f'<path d="M24 40c0 6 4 10 8 10" stroke="{BLANC}"/>'),
    "vent": (["vent", "air", "wind", "windy", "it’s windy", "souffle"],
        '<path d="M6 24h30a7 7 0 1 0-7-7M6 34h44a7 7 0 1 1-7 7M6 44h22a6 6 0 1 1-6 6" stroke-width="3"/>'),
    "telephone": (["téléphone", "téléphones", "portable", "smartphone", "phone", "mobile phone"],
        f'<rect x="18" y="6" width="28" height="52" rx="5" fill="{ENCRE}"/><rect x="21" y="12" width="22" height="38" rx="2" fill="{BLEU_CLAIR}"/>'
        f'<circle cx="32" cy="54" r="1.6" fill="{BLANC}" stroke="none"/>'),
    "thermometre": (["thermomètre", "thermomètres", "thermometer", "température"],
        f'<path d="M27 10a5 5 0 0 1 10 0v30a9 9 0 1 1-10 0z" fill="{BLANC}"/>'
        f'<path d="M32 18v26" stroke="{ROUGE}" stroke-width="4"/><circle cx="32" cy="48" r="6" fill="{ROUGE}"/>'
        '<path d="M40 16h4M40 22h4M40 28h4M40 34h4" stroke-width="1.6"/>'),
    "chaud": (["chaud", "chaude", "chaleur", "hot", "it’s hot", "il fait chaud"],
        f'<path d="M27 10a5 5 0 0 1 10 0v30a9 9 0 1 1-10 0z" fill="{BLANC}"/>'
        f'<path d="M32 14v30" stroke="{ROUGE}" stroke-width="4"/><circle cx="32" cy="48" r="6" fill="{ROUGE}"/>'
        f'<path d="M48 14c-3 4 3 6 0 10M54 18c-3 4 3 6 0 10" stroke="{ORANGE}"/>'),
    "froid": (["froid", "froide", "cold", "it’s cold", "il fait froid", "glace", "gel"],
        f'<path d="M27 10a5 5 0 0 1 10 0v30a9 9 0 1 1-10 0z" fill="{BLANC}"/>'
        f'<path d="M32 36v8" stroke="{BLEU}" stroke-width="4"/><circle cx="32" cy="48" r="6" fill="{BLEU}"/>'
        f'<path d="M50 12v16M43 20h14M45 15l10 10M55 15l-10 10" stroke="{BLEU}" stroke-width="2"/>'),
    "chaussure": (["chaussure", "chaussures", "basket", "baskets", "shoe", "shoes", "botte", "bottes"],
        f'<path d="M8 50V26h14l4 10c8 2 20 4 26 8 4 2 6 6 6 10H8z" fill="{ROUGE}"/>'
        f'<path d="M8 50h50v4H8z" fill="{BLANC}"/><path d="M24 36l4-2M27 40l4-2"/>'),
    "bijou": (["bijou", "bijoux", "bague", "bagues", "collier", "colliers", "ring", "necklace", "trésor"],
        f'<circle cx="32" cy="40" r="15" fill="none" stroke="{JAUNE}" stroke-width="6"/><circle cx="32" cy="40" r="15" fill="none" stroke-width="1.2"/>'
        f'<path d="M24 14l8-8 8 8-8 12z" fill="#7fd1e8"/>'),
    "journal": (["journal", "journaux", "newspaper", "magazine", "presse"],
        f'<path d="M8 12h40v42H14c-3 0-6-3-6-6z" fill="{BLANC}"/><path d="M48 22h8v26c0 3-3 6-6 6h-2" fill="{GRIS_CLAIR}"/>'
        f'<rect x="14" y="18" width="14" height="12" fill="{GRIS_CLAIR}"/><path d="M32 20h10M32 26h10M14 36h28M14 42h28M14 48h20" stroke-width="2"/>'),
    "lettre": (["lettre", "enveloppe", "enveloppes", "courrier", "letter", "envelope", "mail"],
        f'<rect x="6" y="16" width="52" height="34" rx="2" fill="{BLANC}"/><path d="M6 18l26 18 26-18"/>'
        f'<rect x="44" y="20" width="10" height="10" fill="{ROUGE}"/>'),
    "carte-postale": (["carte postale", "cartes postales", "postcard", "postcards"],
        f'<rect x="4" y="14" width="56" height="36" rx="2" fill="{BLANC}"/>'
        f'<path d="M8 18h24v28H8z" fill="{BLEU_CLAIR}"/><path d="M8 40l8-8 6 6 4-4 6 6v6H8z" fill="{VERT}"/><circle cx="26" cy="25" r="3" fill="{JAUNE}"/>'
        f'<rect x="46" y="18" width="10" height="10" fill="{ROUGE}"/><path d="M36 34h20M36 40h20M36 46h14" stroke-width="1.6"/>'),
    "main": (["main", "mains", "hand", "hands"],
        f'<path d="M20 58c-4-6-8-14-10-20-1-3 3-5 5-2l5 8V12c0-3 5-3 5 0v18V8c0-3 5-3 5 0v22V10c0-3 5-3 5 0v20-14c0-3 5-3 5 0v26c0 8-4 12-6 16z" fill="#f1c7a1"/>'),
    "parapluie": (["parapluie", "parapluies", "umbrella", "umbrellas"],
        f'<path d="M6 32C6 18 18 8 32 8s26 10 26 24c-4-4-9-4-13 0-4-4-9-4-13 0-4-4-9-4-13 0-4-4-9-4-13 0z" fill="{VIOLET}"/>'
        '<path d="M32 8v44c0 6-8 6-8 0" stroke-width="3"/>'),
    "lampe": (["lampe", "lampes", "lamp", "ampoule", "lumière", "light", "bulb"],
        f'<path d="M32 6c-10 0-16 7-16 15 0 6 4 9 6 13 1 2 2 4 2 6h16c0-2 1-4 2-6 2-4 6-7 6-13 0-8-6-15-16-15z" fill="{JAUNE}"/>'
        f'<path d="M24 40h16v8H24z" fill="{GRIS_CLAIR}"/><path d="M24 44h16M28 52h8"/>'),
    "gateau": (["gâteau", "gâteaux", "cake", "anniversaire", "birthday", "happy birthday"],
        f'<path d="M10 36h44v20H10z" fill="{ROSE}"/><path d="M10 36c4 6 8 6 11 0 4 6 8 6 11 0 4 6 8 6 11 0 4 6 8 6 11 0" fill="{BLANC}"/>'
        f'<path d="M22 36V24M32 36V22M42 36V24" stroke="{BLEU}" stroke-width="3"/>'
        f'<path d="M22 18c2 2 2 4 0 5-2-1-2-3 0-5zM32 16c2 2 2 4 0 5-2-1-2-3 0-5zM42 18c2 2 2 4 0 5-2-1-2-3 0-5z" fill="{ORANGE}"/>'),
    "citrouille": (["citrouille", "citrouilles", "pumpkin", "halloween"],
        f'<path d="M32 16c4-4 4-8 8-10" stroke="{VERT_FONCE}" stroke-width="3"/>'
        f'<ellipse cx="22" cy="38" rx="14" ry="18" fill="{ORANGE}"/><ellipse cx="42" cy="38" rx="14" ry="18" fill="{ORANGE}"/><ellipse cx="32" cy="38" rx="12" ry="19" fill="{ORANGE}"/>'
        f'<path d="M24 32l4 4h-8zM40 32l4 4h-8zM22 44c6 6 14 6 20 0l-4 2-2-2-4 2-4-2-2 2z" fill="{ENCRE}"/>'),
    "sapin": (["sapin", "sapins", "christmas", "noël", "christmas tree", "arbre de noël"],
        f'<rect x="28" y="50" width="8" height="10" fill="{MARRON}"/>'
        f'<path d="M32 6l14 18h-6l12 14h-6l12 14H6l12-14h-6l12-14h-6z" fill="{VERT_FONCE}"/>'
        f'<path d="M32 2l1.8 3.6 4 .6-2.9 2.8.7 4-3.6-1.9-3.6 1.9.7-4-2.9-2.8 4-.6z" fill="{JAUNE}" stroke-width="1.5"/>'
        f'<circle cx="26" cy="30" r="2.5" fill="{ROUGE}"/><circle cx="38" cy="42" r="2.5" fill="{ROUGE}"/><circle cx="24" cy="46" r="2.5" fill="{JAUNE}"/>'),
    "dinde": (["dinde", "dindes", "dindon", "turkey", "thanksgiving"],
        "".join(f'<path d="M32 40L{x} {y}" stroke="{c}" stroke-width="9"/>' for x, y, c in [(14, 22, ROUGE), (22, 12, ORANGE), (32, 8, JAUNE), (42, 12, ORANGE), (50, 22, ROUGE)])
        + f'<ellipse cx="32" cy="44" rx="13" ry="14" fill="{MARRON_CLAIR}"/><circle cx="32" cy="30" r="7" fill="{MARRON_CLAIR}"/>'
        + f'<path d="M30 32l2 4 2-4z" fill="{JAUNE}"/><path d="M33 35c2 2 2 5 0 6" stroke="{ROUGE}" stroke-width="2.5"/>' + yeux(29.5, 34.5, 28, 1.2)),
    "chou": (["chou", "choux", "cabbage", "chou-fleur"],
        f'<circle cx="32" cy="36" r="22" fill="#9ccc65"/><path d="M32 14c-8 6-10 18-6 30M32 14c8 6 10 18 6 30M14 30c8 0 14 6 16 14M50 30c-8 0-14 6-16 14"/>'),
    "haricot": (["haricot", "haricots", "bean", "beans", "graine", "graines", "seed", "seeds"],
        f'<path d="M22 12c10-2 18 8 14 20-2 6 6 8 8 14 2 8-8 14-18 10S10 42 14 30c2-6-2-16 8-18z" fill="#b5651d"/><path d="M26 18c4 2 6 6 4 10" stroke="{BEIGE}"/>'),
    "ble": (["blé", "wheat", "épi", "céréales", "maïs", "corn"],
        f'<path d="M32 60V14" stroke="{MARRON_CLAIR}" stroke-width="3"/>'
        + "".join(f'<ellipse cx="{32 + d * 6}" cy="{y}" rx="4" ry="7" fill="{JAUNE}" transform="rotate({d * 30} {32 + d * 6} {y})"/>' for d in (-1, 1) for y in (18, 28, 38))
        + f'<ellipse cx="32" cy="10" rx="4" ry="7" fill="{JAUNE}"/>'),
    "cacao": (["cacao", "fève de cacao", "cocoa", "café", "coffee"],
        f'<ellipse cx="32" cy="34" rx="14" ry="22" fill="#8a4b2a" transform="rotate(20 32 34)"/><path d="M26 14c6 10 8 26 6 40M22 22c2 8 2 18 0 26M40 18c2 10 0 22-4 30" stroke="#5b2f19"/>'),

    # ---------- Lot 2 : animaux ----------
    "chauve-souris": (["chauve-souris", "bat", "bats"],
        f'<path d="M32 26c-4-6-14-10-26-6 4 2 6 6 4 10 4-2 8-2 10 2 2-4 6-4 8-2 2-2 3-3 4-4zM32 26c4-6 14-10 26-6-4 2-6 6-4 10-4-2-8-2-10 2-2-4-6-4-8-2-2-2-3-3-4-4z" fill="{VIOLET}"/>'
        f'<ellipse cx="32" cy="30" rx="6" ry="9" fill="{VIOLET}"/><path d="M28 22l-1-5 4 3M36 22l1-5-4 3" fill="{VIOLET}"/>'
        f'<circle cx="30" cy="28" r="1.2" fill="{BLANC}" stroke="none"/><circle cx="34" cy="28" r="1.2" fill="{BLANC}" stroke="none"/>'),
    "lezard": (["lézard", "lézards", "lizard", "lizards", "gecko"],
        f'<path d="M14 22l-6-4M14 40l-6 4M36 22l4-6M36 40l4 6" stroke-width="3"/>'
        f'<path d="M6 31c0-4 4-6 8-6h24c6 0 10 2 14 4 4 2 8 4 8 2s-2 4-8 4c-4 2-8 2-14 2H14c-4 0-8-2-8-6z" fill="{VERT}"/>'
        f'<circle cx="11" cy="29" r="1.4" fill="{ENCRE}" stroke="none"/>'),
    "manchot": (["manchot", "manchots", "pingouin", "pingouins", "penguin", "penguins"],
        f'<path d="M32 6c-10 0-14 10-14 20v20c0 8 6 12 14 12s14-4 14-12V26c0-10-4-20-14-20z" fill="{ENCRE}"/>'
        f'<path d="M32 18c-6 0-8 6-8 12v16c0 6 4 8 8 8s8-2 8-8V30c0-6-2-12-8-12z" fill="{BLANC}"/>'
        f'<path d="M29 20l3 4 3-4z" fill="{ORANGE}"/><path d="M24 58h6M34 58h6" stroke="{ORANGE}" stroke-width="3"/>'
        f'<circle cx="28" cy="15" r="1.4" fill="{BLANC}" stroke="none"/><circle cx="36" cy="15" r="1.4" fill="{BLANC}" stroke="none"/>'),
    "autruche": (["autruche", "autruches", "ostrich"],
        f'<path d="M26 44l-2 16M34 44l2 16" stroke-width="3"/>'
        f'<ellipse cx="30" cy="38" rx="16" ry="10" fill="{ENCRE}"/><path d="M18 34c-4 0-8 2-10 6 4 0 8-2 10-6z" fill="{BLANC}"/>'
        f'<path d="M40 34c4-6 6-16 6-24" stroke="{ROSE}" stroke-width="4"/><circle cx="46" cy="10" r="4" fill="{ROSE}"/><path d="M50 10l6 2-6 1z" fill="{ORANGE}"/>'),
    "chenille": (["chenille", "chenilles", "caterpillar", "larve"],
        "".join(f'<circle cx="{x}" cy="{y}" r="7" fill="{VERT}"/>' for x, y in [(12, 40), (22, 36), (32, 38), (42, 34)])
        + f'<circle cx="52" cy="30" r="8" fill="{VERT}"/><path d="M50 22l-2-6M56 22l2-6"/>' + yeux(49.5, 55, 29, 1.3)),
    "tetard": (["têtard", "têtards", "tadpole", "tadpoles"],
        f'<path d="M24 32c10-2 20 4 34-6-6 12-20 12-30 10z" fill="{GRIS}"/><circle cx="20" cy="32" r="12" fill="{GRIS}"/>'
        f'<circle cx="15" cy="29" r="1.8" fill="{ENCRE}" stroke="none"/>'),
    "ours": (["ours", "ourson", "bear", "bears", "teddy bear"],
        f'<circle cx="18" cy="18" r="7" fill="{MARRON_CLAIR}"/><circle cx="46" cy="18" r="7" fill="{MARRON_CLAIR}"/>'
        f'<circle cx="32" cy="34" r="18" fill="{MARRON_CLAIR}"/><ellipse cx="32" cy="41" rx="8" ry="6" fill="{BEIGE}"/>'
        f'<ellipse cx="32" cy="38.5" rx="3" ry="2" fill="{ENCRE}"/>' + yeux(25, 39, 30) + '<path d="M32 41v3"/>'),
    "cochon": (["cochon", "cochons", "porc", "porcs", "pig", "pigs", "cochonnet"],
        f'<path d="M18 16l-2 10 8-4zM46 16l2 10-8-4z" fill="{ROSE}"/><circle cx="32" cy="34" r="18" fill="{ROSE}"/>'
        f'<ellipse cx="32" cy="40" rx="8" ry="6" fill="#f08aa3"/>' + yeux(29, 35, 40, 1.4) + yeux(25, 39, 29)),
    "canard": (["canard", "canards", "caneton", "duck", "ducks"],
        f'<path d="M10 40c0 10 10 16 24 16s20-8 20-16c-6 2-14 0-20-4-6-4-24 0-24 4z" fill="{JAUNE}"/>'
        f'<circle cx="22" cy="24" r="10" fill="{JAUNE}"/><path d="M12 24c-4 0-8 2-8 4 2 2 6 2 9 0z" fill="{ORANGE}"/>'
        f'<circle cx="21" cy="21" r="1.6" fill="{ENCRE}" stroke="none"/><path d="M30 44c6 2 12 0 16-4"/>'),

    # ---------- Lot 2 : personnes ----------
    "garcon": (["garçon", "garçons", "boy", "boys", "frère", "frères", "brother", "fils", "son", "enfant", "child", "élève", "pupil"],
        personne(habit=BLEU, cheveux=f'<path d="M20 27c0-10 6-15 12-15s12 5 12 15c-4-4-8-6-12-6s-8 2-12 6z" fill="{MARRON}"/>')),
    "fille": (["fille", "filles", "girl", "girls", "sœur", "sœurs", "sister", "daughter"],
        personne(habit=ROSE, derriere=f'<path d="M18 32c0-13 6-19 14-19s14 6 14 19v14h-6V32H24v14h-6z" fill="{MARRON}"/>',
                 cheveux=f'<path d="M20 26c2-8 7-12 12-12s10 4 12 12c-6-2-10-6-12-8-2 2-6 6-12 8z" fill="{MARRON}"/>')),
    "homme": (["homme", "hommes", "man", "men", "père", "papa", "father", "dad", "oncle", "uncle", "monsieur"],
        personne(habit=VERT, cheveux=f'<path d="M20 25c0-8 6-12 12-12s12 4 12 12c-4-3-8-4-12-4s-8 1-12 4z" fill="{ENCRE}"/>',
                 devant=f'<path d="M26 37c2 2 10 2 12 0" stroke="{ENCRE}" stroke-width="2.5"/>', sourire=False)),
    "femme": (["femme", "femmes", "woman", "women", "mère", "maman", "mother", "mum", "mom", "tante", "aunt", "madame"],
        personne(habit=VIOLET, derriere=f'<circle cx="32" cy="14" r="7" fill="#c98b2b"/>',
                 cheveux=f'<path d="M20 28c0-9 6-14 12-14s12 5 12 14c-2-4-6-8-12-8s-10 4-12 8z" fill="#c98b2b"/>')),
    "bebe": (["bébé", "bébés", "baby", "babies", "nourrisson"],
        f'<path d="M14 62c0-10 8-16 18-16s18 6 18 16z" fill="{BLEU_CLAIR}"/><circle cx="32" cy="30" r="16" fill="#f1c7a1"/>'
        f'<path d="M30 14c2 2 4 2 4-2"/>' + yeux(26, 38, 30) + f'<circle cx="32" cy="38" r="3.5" fill="{ROSE}"/>'),
    "grand-pere": (["grand-père", "grands-pères", "papi", "papy", "grandfather", "grandpa", "vieillard"],
        personne(habit=MARRON_CLAIR, cheveux=f'<path d="M20 30c0-4 0-8 2-9M44 30c0-4 0-8-2-9" stroke="{GRIS_CLAIR}" stroke-width="4"/>',
                 devant=lunettes() + f'<path d="M26 37c2 3 10 3 12 0" stroke="{GRIS_CLAIR}" stroke-width="3"/>', sourire=False)),
    "grand-mere": (["grand-mère", "grands-mères", "mamie", "mamy", "grandmother", "grandma", "grand-parents", "grandparents"],
        personne(habit=ROUGE, derriere=f'<circle cx="32" cy="15" r="7" fill="{GRIS_CLAIR}"/>',
                 cheveux=f'<path d="M20 28c0-9 6-14 12-14s12 5 12 14c-2-4-6-7-12-7s-10 3-12 7z" fill="{GRIS_CLAIR}"/>', devant=lunettes())),
    "maitre": (["maître", "maîtresse", "maîtres", "professeur", "teacher", "teachers", "enseignant"],
        f'<rect x="4" y="6" width="56" height="30" fill="{VERT_FONCE}"/><path d="M10 14h10M10 22h16" stroke="{BLANC}"/>'
        + personne(habit=ORANGE, cheveux=f'<path d="M20 26c0-8 6-12 12-12s12 4 12 12c-4-3-8-4-12-4s-8 1-12 4z" fill="{MARRON}"/>', devant=lunettes())),
    "medecin": (["médecin", "médecins", "docteur", "doctor", "infirmier", "infirmière", "nurse"],
        personne(habit=BLANC, cheveux=f'<path d="M20 26c0-8 6-12 12-12s12 4 12 12c-4-3-8-4-12-4s-8 1-12 4z" fill="{MARRON}"/>',
                 devant=f'<path d="M24 46c0 6 4 10 8 10s8-4 8-10" stroke="{BLEU}" stroke-width="2"/><circle cx="32" cy="56" r="2.5" fill="{GRIS}"/>')),
    "roi": (["roi", "rois", "king", "kings", "empereur", "louis xiv", "prince"],
        personne(habit=ROUGE, derriere=f'<path d="M10 62c2-14 8-22 22-22s20 8 22 22z" fill="{BLEU}"/>',
                 cheveux=f'<path d="M20 22l4-12 5 7 3-9 3 9 5-7 4 12z" fill="{JAUNE}"/>',
                 devant=f'<path d="M22 50h20" stroke="{BLANC}" stroke-width="3" stroke-dasharray="2 3"/>')),
    "reine": (["reine", "reines", "queen", "queens", "princesse", "princess", "impératrice"],
        personne(habit=VIOLET, derriere=f'<path d="M18 32c0-13 6-19 14-19s14 6 14 19v14h-6V32H24v14h-6z" fill="#c98b2b"/>',
                 cheveux=f'<path d="M22 20l3-10 4 6 3-8 3 8 4-6 3 10z" fill="{JAUNE}"/>')),
    "chevalier": (["chevalier", "chevaliers", "knight", "knights", "soldat", "armure", "seigneur", "seigneurs"],
        f'<path d="M12 62c0-12 9-18 20-18s20 6 20 18z" fill="{GRIS}"/>'
        f'<path d="M18 32c0-12 6-20 14-20s14 8 14 20v10H18z" fill="{GRIS_CLAIR}"/>'
        f'<path d="M22 28h20v4H22zM32 32v10" fill="{ENCRE}"/><path d="M32 12c2-6 8-8 12-6-4 2-8 4-10 8" fill="{ROUGE}"/>'),
    "moine": (["moine", "moines", "monk", "monks", "religieux", "abbé", "curé", "prêtre"],
        f'<path d="M12 62c0-12 9-18 20-18s20 6 20 18z" fill="{MARRON}"/>'
        f'<path d="M16 40c0-16 6-26 16-26s16 10 16 26z" fill="{MARRON}"/>'
        f'<circle cx="32" cy="32" r="10" fill="#f1c7a1"/>' + yeux(28.5, 35.5, 32, 1.5) + '<path d="M29 36c2 1.5 4 1.5 6 0"/>'
        f'<path d="M32 46v12M27 50h10" stroke="{JAUNE}" stroke-width="2"/>'),
    "paysan": (["paysan", "paysans", "paysanne", "agriculteur", "fermier", "fermière", "farmer", "serf", "serfs"],
        personne(habit=VERT_FONCE, cheveux=f'<path d="M8 22h48M18 22c0-8 6-12 14-12s14 4 14 12" fill="#f2d48a"/>',
                 devant=f'<path d="M54 26v36M50 26v-6M54 26v-6M58 26v-6" stroke="{MARRON}" stroke-width="2"/>')),
    "sorciere": (["sorcière", "sorcières", "witch", "witches", "sorcier", "magicien", "fée"],
        personne(peau="#b9dc8a", habit=ENCRE, cheveux=f'<path d="M14 22h36M20 22L32 0l12 22" fill="{VIOLET}"/><path d="M20 22h24v-3H20z" fill="{JAUNE}"/>')),

    # ---------- Lot 2 : activités, fêtes, positions ----------
    "musique": (["musique", "music", "chanter", "chante", "chanson", "chansons", "song", "songs", "sing", "singing", "mélodie", "note"],
        f'<path d="M22 46V14l28-6v32" stroke-width="3"/><path d="M22 14l28-6v8l-28 6z" fill="{ENCRE}"/>'
        f'<ellipse cx="16" cy="46" rx="7" ry="5" fill="{ENCRE}"/><ellipse cx="44" cy="40" rx="7" ry="5" fill="{ENCRE}"/>'),
    "nager": (["nager", "nage", "natation", "swim", "swimming", "piscine"],
        f'<path d="M4 44c5-4 10-4 15 0s10 4 15 0 10-4 15 0 10 4 11 0v16H4z" fill="{BLEU_CLAIR}"/>'
        f'<circle cx="18" cy="32" r="6" fill="#f1c7a1"/><path d="M24 36l14-6 14 4" stroke="#f1c7a1" stroke-width="5"/>'
        f'<path d="M12 28c0-4 3-6 6-6s6 2 6 6z" fill="{ROUGE}"/>'),
    "courir": (["courir", "cours", "course", "run", "running", "sprint"],
        f'<circle cx="38" cy="12" r="6" fill="#f1c7a1"/><path d="M34 20l-6 16 10 6-4 16M28 36l-10 10M34 22l10 8 8-4M34 22l-10 2-6 8" stroke="{BLEU}" stroke-width="4"/>'
        '<path d="M4 30h8M2 38h8M6 46h6" stroke-width="2"/>'),
    "danser": (["danser", "danse", "danseuse", "danseur", "dance", "dancing", "ballet"],
        f'<circle cx="32" cy="10" r="6" fill="#f1c7a1"/><path d="M32 16v16M32 22l-14-8M32 22l14-10M32 46l-8 14M32 46l14 6" stroke="#f1c7a1" stroke-width="4"/>'
        f'<path d="M24 30h16l6 16H18z" fill="{ROSE}"/>'),
    "lire": (["lire", "lis", "lecture", "read", "reading"],
        personne(habit=JAUNE, cheveux=f'<path d="M20 26c0-8 6-12 12-12s12 4 12 12c-4-3-8-4-12-4s-8 1-12 4z" fill="{MARRON}"/>', sourire=False,
                 devant=f'<path d="M32 46c-6-4-14-4-18-2v14c4-2 12-2 18 2zM32 46c6-4 14-4 18-2v14c-4-2-12-2-18 2z" fill="{BLANC}"/>')),
    "ecrire": (["écrire", "écris", "écriture", "write", "writing", "rédiger"],
        f'<path d="M8 10h34v46H8z" fill="{BLANC}"/><path d="M14 20h22M14 28h22M14 36h14" stroke-width="2"/>'
        f'<path d="M30 50l22-22 6 6-22 22-8 2z" fill="{JAUNE}"/><path d="M30 50l-2 8 8-2z" fill="{BEIGE}"/>'),
    "theatre": (["théâtre", "theatre", "theater", "masque", "masques", "comédie", "spectacle"],
        f'<path d="M6 10h28v18c0 10-6 16-14 16S6 38 6 28z" fill="{BLANC}"/>' + yeux(14, 26, 20, 2) + '<path d="M13 30c3 4 11 4 14 0"/>'
        f'<path d="M30 22h28v18c0 10-6 16-14 16s-14-6-14-16z" fill="{ROSE}"/>' + yeux(38, 50, 32, 2) + '<path d="M37 46c3-4 11-4 14 0"/>'),
    "nuit": (["nuit", "nuits", "night", "soir", "evening", "dormir", "sleep"],
        f'<rect x="4" y="4" width="56" height="56" rx="10" fill="#2c3e74"/><path d="M38 14a16 16 0 1 0 10 28A14 14 0 0 1 38 14z" fill="{JAUNE}"/>'
        f'<path d="M14 16l1 3 3 1-3 1-1 3-1-3-3-1 3-1z" fill="{BLANC}" stroke="none"/><path d="M20 44l1 2 2 1-2 1-1 2-1-2-2-1 2-1z" fill="{BLANC}" stroke="none"/>'),
    "jour": (["jour", "jours", "day", "days", "journée", "matin", "morning", "midi"],
        f'<rect x="4" y="4" width="56" height="56" rx="10" fill="{BLEU_CLAIR}"/>'
        '<path d="M32 12v6M32 46v6M12 32h6M46 32h6M18 18l4 4M42 42l4 4M18 46l4-4M42 22l4-4" stroke-width="2.5"/>'
        f'<circle cx="32" cy="32" r="10" fill="{JAUNE}"/>'),
    "dans": (["dans", "in", "inside", "à l’intérieur"],
        f'<path d="M18 30h28v26H18z" fill="{MARRON_CLAIR}"/><circle cx="32" cy="30" r="8" fill="{ROUGE}"/>'
        f'<path d="M18 34h28v22H18z" fill="{MARRON_CLAIR}"/><path d="M18 34l-8-8M46 34l8-8" stroke-width="2.5"/>'),
    "sur": (["sur", "on top of", "dessus", "au-dessus"], position((34, 18), carton_avant=False)),
    "sous": (["sous", "under", "below", "dessous", "en dessous"],
        f'<path d="M12 30v26M52 30v26" stroke-width="3"/><path d="M6 24h52v7H6z" fill="{MARRON_CLAIR}"/><circle cx="32" cy="48" r="8" fill="{ROUGE}"/>'),
    "derriere": (["derrière", "behind"], position((46, 22), carton_avant=True)),
    "devant": (["devant", "in front of"], position((26, 54), carton_avant=False)),
    "a-cote": (["à côté de", "à côté", "next to", "beside", "près de"],
        f'<path d="M6 30h28v26H6z" fill="{MARRON_CLAIR}"/><path d="M6 30l6-6h28l-6 6M34 30l6-6v26l-6 6" fill="#e0a65a"/><circle cx="52" cy="48" r="8" fill="{ROUGE}"/>'),
    "entre": (["entre", "between"],
        f'<path d="M2 32h18v24H2zM44 32h18v24H44z" fill="{MARRON_CLAIR}"/><circle cx="32" cy="48" r="8" fill="{ROUGE}"/>'),
    # ---------- Lot 3 : météo, maison, fêtes ----------
    "girouette": (["girouette", "girouettes", "weathervane", "la direction du vent", "direction du vent"],
        f'<path d="M32 60V14" stroke-width="3"/><path d="M14 40h36" stroke-width="2"/>'
        f'<path d="M10 22h34l-6 6H10z" fill="{ENCRE}"/><path d="M44 18l10 7-10 7z" fill="{ROUGE}"/>'
        '<text x="8" y="47" font-size="8" font-family="sans-serif" fill="#2b2d42" stroke="none">O</text><text x="50" y="47" font-size="8" font-family="sans-serif" fill="#2b2d42" stroke="none">E</text>'),
    "anemometre": (["anémomètre", "anémomètres", "anemometer", "la vitesse du vent", "vitesse du vent"],
        f'<path d="M32 60V26" stroke-width="3"/><path d="M32 22L12 14M32 22l20-8M32 22v-16" stroke-width="2"/>'
        f'<path d="M6 12a6 6 0 0 0 12 0z" fill="{BLEU}"/><path d="M46 12a6 6 0 0 0 12 0z" fill="{BLEU}"/><path d="M26 6a6 6 0 0 0 12 0z" fill="{BLEU}"/>'
        f'<circle cx="32" cy="22" r="3" fill="{GRIS}"/>'),
    "pluviometre": (["pluviomètre", "pluviomètres", "rain gauge", "la quantité de pluie", "quantité de pluie"],
        f'<path d="M14 6h36l-10 14H24z" fill="{GRIS_CLAIR}"/><rect x="24" y="20" width="16" height="38" rx="2" fill="{BLANC}"/>'
        f'<rect x="24" y="40" width="16" height="18" rx="2" fill="{BLEU_CLAIR}"/><path d="M40 28h-5M40 36h-5M40 44h-5M40 52h-5" stroke-width="1.6"/>'
        f'<path d="M50 2v4M56 6v4M8 4v4" stroke="{BLEU}" stroke-width="2"/>'),
    "barometre": (["baromètre", "baromètres", "barometer", "hygromètre", "hygromètres", "hygrometer", "la pression de l’air", "pression de l’air", "l’humidité de l’air", "humidité de l’air", "manomètre"],
        f'<circle cx="32" cy="32" r="24" fill="{MARRON_CLAIR}"/><circle cx="32" cy="32" r="18" fill="{BLANC}"/>'
        '<path d="M18 32h3M43 32h3M32 18v3M22 22l2 2M42 22l-2 2" stroke-width="1.8"/>'
        f'<path d="M32 32l9-9" stroke="{ROUGE}" stroke-width="2.5"/><circle cx="32" cy="32" r="2.5" fill="{ENCRE}"/>'),
    "refrigerateur": (["réfrigérateur", "réfrigérateurs", "frigo", "frigidaire", "fridge", "congélateur", "freezer"],
        f'<rect x="16" y="4" width="32" height="56" rx="4" fill="{BLANC}"/><path d="M16 24h32"/>'
        '<path d="M22 12v6M22 30v10" stroke-width="3"/>'),
    "videoprojecteur": (["vidéoprojecteur", "vidéoprojecteurs", "projecteur", "projector", "lanterne magique"],
        f'<path d="M28 30L58 14v32z" fill="{JAUNE}" stroke="none" opacity=".6"/>'
        f'<rect x="4" y="22" width="28" height="18" rx="3" fill="{GRIS_CLAIR}"/><circle cx="30" cy="31" r="6" fill="{BLEU_CLAIR}"/>'
        '<path d="M10 40v6M26 40v6"/>'),
    "machine-a-laver": (["machine à laver", "machines à laver", "lave-linge", "washing machine", "lessive"],
        f'<rect x="10" y="6" width="44" height="52" rx="4" fill="{BLANC}"/><path d="M10 16h44"/>'
        f'<circle cx="32" cy="38" r="13" fill="{GRIS_CLAIR}"/><circle cx="32" cy="38" r="9" fill="{BLEU_CLAIR}"/>'
        f'<circle cx="18" cy="11" r="2" fill="{ROUGE}"/><path d="M40 11h8"/>'),
    "bougie": (["bougie", "bougies", "chandelle", "chandelles", "candle", "candles", "flamme"],
        f'<rect x="24" y="24" width="16" height="34" rx="2" fill="{BLANC}"/><path d="M32 24v-4"/>'
        f'<path d="M32 4c5 6 6 10 3 14-2 2-4 2-6 0-3-4-2-8 3-14z" fill="{ORANGE}"/><path d="M32 10c2 3 2 6 0 8-2-2-2-5 0-8z" fill="{JAUNE}" stroke="none"/>'),
    "lunettes": (["lunettes", "paire de lunettes", "glasses", "sunglasses", "lunettes de soleil"],
        f'<circle cx="18" cy="34" r="11" fill="{BLEU_CLAIR}"/><circle cx="46" cy="34" r="11" fill="{BLEU_CLAIR}"/>'
        '<path d="M29 33c2-3 4-3 6 0M7 32L2 22M57 32l5-10" stroke-width="3"/>'),
    "bouteille": (["bouteille", "bouteilles", "bottle", "bottles", "bouteille en verre", "bouteille en plastique", "gourde"],
        f'<path d="M27 4h10v12c6 4 9 8 9 14v26c0 2-2 4-4 4H22c-2 0-4-2-4-4V30c0-6 3-10 9-14z" fill="{VERT}" opacity=".85"/>'
        f'<path d="M27 4h10v4H27z" fill="{ENCRE}"/><rect x="20" y="34" width="24" height="12" fill="{BLANC}"/>'),
    "oeuf-de-paques": (["œuf de pâques", "œufs de pâques", "pâques", "easter", "easter egg", "easter eggs"],
        f'<path d="M32 6c-12 0-20 18-20 32 0 12 8 20 20 20s20-8 20-20C52 24 44 6 32 6z" fill="{ROSE}"/>'
        f'<path d="M13 32c6-4 12 4 19 0s13-4 19 0" stroke="{VIOLET}" stroke-width="3"/><path d="M12 44c7 4 13-4 20 0s13 4 20 0" stroke="{BLEU}" stroke-width="3"/>'
        f'<circle cx="26" cy="20" r="2.5" fill="{JAUNE}"/><circle cx="38" cy="22" r="2.5" fill="{JAUNE}"/>'),
    "trefle": (["trèfle", "trèfles", "shamrock", "clover", "saint patrick’s day", "st patrick’s day"],
        f'<path d="M32 30c4 12 8 20 6 30" stroke="{VERT_FONCE}" stroke-width="3"/>'
        + "".join(f'<path d="M32 28c-3-10-22-16-24-3-1 10 15 11 24 3z" fill="{VERT}" transform="rotate({a} 32 28)"/>' for a in (30, 150, 270))),
    "libellule": (["libellule", "libellules", "dragonfly", "dragonflies"],
        f'<path d="M32 10c-6-6-26-8-26 0s20 6 26 2zM32 10c6-6 26-8 26 0s-20 6-26 2zM32 18c-6 0-22 4-20 10s16-2 20-8zM32 18c6 0 22 4 20 10s-16-2-20-8z" fill="{BLEU_CLAIR}" stroke-width="1.8"/>'
        f'<path d="M32 12v46" stroke="{BLEU}" stroke-width="5"/><circle cx="32" cy="8" r="4" fill="{BLEU}"/>'),
    "nenuphar": (["nénuphar", "nénuphars", "water lily", "lotus"],
        f'<ellipse cx="32" cy="46" rx="28" ry="12" fill="{VERT}"/><path d="M32 46l14-10"/>'
        f'<path d="M32 40c-8-2-12-10-10-16 4 2 8 6 10 10 2-4 6-8 10-10 2 6-2 14-10 16z" fill="{ROSE}"/><path d="M32 40c-2-6-2-14 0-20 2 6 2 14 0 20z" fill="{BLANC}"/>'),
}

ENTETE = (
    '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64" fill="none" '
    f'stroke="{ENCRE}" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">'
)


def main() -> None:
    SORTIE.mkdir(parents=True, exist_ok=True)
    mots: dict[str, str] = {}

    for ancien in SORTIE.glob("*.svg"):
        ancien.unlink()

    for nom, (synonymes, dessin) in IMAGIER.items():
        (SORTIE / f"{nom}.svg").write_text(ENTETE + dessin + "</svg>\n", encoding="utf-8")

        for mot in synonymes:
            cle = mot.lower().replace("'", "’")
            if cle in mots and mots[cle] != nom:
                raise SystemExit(f"« {mot} » appelle déjà {mots[cle]} (et {nom}).")
            mots[cle] = nom

    (SORTIE / "mots.json").write_text(json.dumps(dict(sorted(mots.items())), ensure_ascii=False, indent=1) + "\n", encoding="utf-8")
    print(f"{len(IMAGIER)} dessins, {len(mots)} mots → {SORTIE.relative_to(RACINE)}")


if __name__ == "__main__":
    main()
