/**
 * Corrige avec resources/js/demo/correction.js les cas écrits par CorrectionDemoTest (fichier JSON en argument)
 * et renvoie les résultats sur la sortie standard.
 */
import { readFileSync } from 'node:fs';
import { corriger, estRepondu } from '../../../resources/js/demo/correction.js';

const cas = JSON.parse(readFileSync(process.argv[2], 'utf8'));

process.stdout.write(JSON.stringify(cas.map(({ type, payload, solution, reponse }) => ({
    ...corriger(type, payload, solution, reponse),
    repondu: estRepondu(type, payload, reponse),
}))));
