#!/usr/bin/env python3
"""
Transforme les fiches de questions (sources/*.txt) en fichiers PHP lus par
ContenuSeeder (contenu/*.php). Format d'une fiche :

    @nom Sciences
    @slug sciences
    @onglet ciel
    @description Le corps humain…

    # Titre du quiz | slug-du-quiz | Description du quiz

    Q: Énoncé ?
    = Bonne réponse
    - Mauvaise réponse
    - Mauvaise réponse
    - Mauvaise réponse
    E: Explication (stylo vert).
    I: Indice (post-it).
    IMG: drapeaux/bj.svg | Texte alternatif qui ne donne pas la réponse

Un « vrai ou faux » a deux choix : « = Vrai » et « - Faux » (ou l'inverse).
Usage : python3 generer.py   (depuis n'importe où)
"""
import pathlib, re, sys

ICI = pathlib.Path(__file__).resolve().parent
SORTIE = ICI.parent / 'contenu'


def php(s):
    return "'" + s.replace('\\', '\\\\').replace("'", "\\'") + "'"


def lire(fichier):
    m = {'quiz': []}
    quiz = q = None
    for n, ligne in enumerate(fichier.read_text(encoding='utf-8').splitlines(), 1):
        ligne = ligne.rstrip()
        if not ligne.strip() or ligne.startswith('//'):
            continue
        ou = f'{fichier.name}:{n}'
        if ligne.startswith('@'):
            cle, _, val = ligne[1:].partition(' ')
            m[cle] = val.strip()
        elif ligne.startswith('# '):
            parts = [p.strip() for p in ligne[2:].split('|')]
            if len(parts) != 3:
                sys.exit(f'{ou} : titre | slug | description attendus')
            quiz = {'titre': parts[0], 'slug': parts[1], 'description': parts[2], 'questions': []}
            m['quiz'].append(quiz)
        elif ligne.startswith('Q: '):
            q = {'enonce': ligne[3:].strip(), 'choix': [], 'juste': None}
            quiz['questions'].append(q)
        elif ligne.startswith('= '):
            if q['juste'] is not None:
                sys.exit(f'{ou} : deux bonnes réponses')
            q['juste'] = ligne[2:].strip()
        elif ligne.startswith('- '):
            q['choix'].append(ligne[2:].strip())
        elif ligne.startswith('E: '):
            q['explication'] = ligne[3:].strip()
        elif ligne.startswith('I: '):
            q['indice'] = ligne[3:].strip()
        elif ligne.startswith('IMG: '):
            src, _, alt = ligne[5:].partition('|')
            q['image'] = (src.strip(), alt.strip())
        else:
            sys.exit(f'{ou} : ligne incomprise : {ligne}')
    return m


def verifier(m, nom):
    for cle in ('nom', 'slug', 'onglet', 'description'):
        if cle not in m:
            sys.exit(f'{nom} : @{cle} manquant')
    for quiz in m['quiz']:
        for q in quiz['questions']:
            ou = f"{nom} / {quiz['titre']} / {q['enonce']}"
            if q['juste'] is None:
                sys.exit(f'{ou} : pas de bonne réponse')
            n = len(q['choix']) + 1
            if n not in (2, 4):
                sys.exit(f'{ou} : {n} choix')
            if len({q['juste'], *q['choix']}) != n:
                sys.exit(f'{ou} : choix en double')
            if 'explication' not in q or 'indice' not in q:
                sys.exit(f'{ou} : explication ou indice manquant')


def ecrire(m, fichier):
    o = ['<?php', '', '// Fichier généré par database/seeders/sources/generer.py depuis ' + fichier.name + ' : modifier la fiche, pas ce fichier.',
         '// Le premier choix de chaque question est le bon : l\'ordre est mélangé à l\'affichage.', 'return [']
    for cle in ('nom', 'slug', 'description', 'onglet'):
        o.append(f"    '{cle}' => {php(m[cle])},")
    o.append("    'quiz' => [")
    for quiz in m['quiz']:
        o.append('        [')
        for cle in ('titre', 'slug', 'description'):
            o.append(f"            '{cle}' => {php(quiz[cle])},")
        o.append("            'questions' => [")
        for q in quiz['questions']:
            choix = ', '.join(php(c) for c in [q['juste'], *q['choix']])
            ligne = f"                [{php(q['enonce'])}, [{choix}],\n                    {php(q['explication'])}, {php(q['indice'])}"
            if 'image' in q:
                ligne += f", ['image' => {php(q['image'][0])}, 'alt' => {php(q['image'][1])}]"
            o.append(ligne + '],')
        o.append('            ],')
        o.append('        ],')
    o.append('    ],')
    o.append('];')
    (SORTIE / (fichier.stem + '.php')).write_text('\n'.join(o) + '\n', encoding='utf-8')


total = 0
for f in sorted(ICI.glob('*.txt')):
    m = lire(f)
    verifier(m, f.name)
    ecrire(m, f)
    n = sum(len(z['questions']) for z in m['quiz'])
    total += n
    print(f"{f.stem:28} {len(m['quiz']):3} quiz {n:4} questions")
print(f"{'total':28} {total:4} questions")
