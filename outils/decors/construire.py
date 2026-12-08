"""Écrit resources/views/components/enfant/decors/{univers}.blade.php à partir des modules de dessin.

Usage, depuis la racine du projet : python3 outils/decors/construire.py explorateurs enqueteurs station inventeurs
Chaque module (explorateurs.py…) décrit ses dessins (SYMBOLES) et ses scènes : GAUCHE et DROITE (colonnes
360 × 1000 dans les marges), BANDE (1200 × 220, au pied de la page sur tablette et téléphone), VOL (facultatif).
"""
import importlib
import re
import sys

sys.path.insert(0, str(__import__("pathlib").Path(__file__).resolve().parent))
from pathlib import Path

SORTIE = Path(__file__).resolve().parents[2] / "resources/views/components/enfant/decors"

TRAITS = {
    "explorateurs": "#1F2A28",
    "enqueteurs": "#1D1B24",
    "station": "#16181C",
    "inventeurs": "#F2F5F8",
}

DESCRIPTIONS = {
    "explorateurs": "jungle du carnet de terrain : cocotiers, fougères, monstera, perroquet, singe, papillons et petit avion d’aventurier",
    "enqueteurs": "bureau d’enquête imprimé en riso : loupe, chapeau de détective, empreintes, indices punaisés, lampe et chat noir",
    "station": "espace vu de la station : planète à anneaux, lune, fusée, satellite, astéroïdes, étoiles et comète",
    "inventeurs": "laboratoire sur plan d’atelier : béchers, erlenmeyer, pipette, tubes à essai, ballon chauffé, engrenages et ampoule",
}


def construire(univers):
    module = importlib.import_module(univers)
    trait = TRAITS[univers]
    dessins = {nom: fonction() for nom, fonction in module.SYMBOLES.items()}

    def deplier(contenu):
        """Recopie chaque dessin à sa place : Chrome n'anime pas l'intérieur d'un <use> (palmes, hélice, ailes)."""
        def remplacer(m):
            vue, dessin = dessins[m.group(1)]
            x, y, l, h, extra = m.group(2), m.group(3), m.group(4), m.group(5), m.group(6) or ""
            return (f'<g{extra}><svg x="{x}" y="{y}" width="{l}" height="{h}" viewBox="{vue}" overflow="visible">'
                    f'{dessin}</svg></g>')
        motif = rf'<use href="#{univers}-([\w-]+)" x="([-\d.]+)" y="([-\d.]+)" width="([\d.]+)" height="([\d.]+)"([^/]*)/>'
        return re.sub(motif, remplacer, contenu)

    def scene(classe, vue, contenu, cadrage="xMidYMax meet"):
        return (
            f'<svg class="{classe}" viewBox="{vue}" preserveAspectRatio="{cadrage}" focusable="false" aria-hidden="true">'
            f'<g fill="none" stroke="{trait}" stroke-linejoin="round" stroke-linecap="round">{deplier(contenu)}</g></svg>\n'
        )

    blade = (
        "{{-- Généré : décor de l’univers « " + univers + " » (" + DESCRIPTIONS[univers] + "). "
        "Illustrations originales en SVG, purement décoratives. Voir <x-enfant.decor>. --}}\n"
        + scene("decor-cote decor-cote--gauche", "0 0 360 1000", module.GAUCHE)
        + scene("decor-cote decor-cote--droite", "0 0 360 1000", module.DROITE)
        + (scene("decor-vol", getattr(module, "VUE_VOL", "0 0 290 112"), module.VOL, "xMidYMid meet") if getattr(module, "VOL", None) else "")
        + scene("decor-bande", "0 0 1200 220", module.BANDE, "xMidYMax slice")
    )
    SORTIE.mkdir(parents=True, exist_ok=True)
    (SORTIE / f"{univers}.blade.php").write_text(blade)
    print(univers, len(blade), "octets")


if __name__ == "__main__":
    for univers in sys.argv[1:]:
        construire(univers)
