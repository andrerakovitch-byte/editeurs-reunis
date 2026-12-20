# Grammalecte, pour la relecture des fautes en français

Le correcteur grammatical et orthotypographique de Grammalecte (Olivier R., https://grammalecte.net), sous licence
GPL 3 (LICENSE.txt). Il tourne dans le navigateur, dans un *worker* (`assets/js/grammalecte-travail.js`) : le texte
ne quitte pas l'ordinateur. Utilisé par le panneau « Relecture » de l'éditeur (`inc/back-office/relecture.php`,
`assets/js/relecture.js`) pour les articles en français ; LanguageTool relit les autres langues.

Construit le 20 décembre 2026, version 2.3.0, depuis le miroir des sources https://github.com/Pofilo/grammalecte
(commit 08511c222029b3be20bf547563315d10fb48d44b) :

    python3 make.py fr -d -b -js

Le thésaurus (`gc_lang/fr/data/thes_fr.json`) manque au miroir et ne sert pas à la relecture : il a été remplacé
par un dictionnaire vide (`{}`) le temps de la construction. On garde ici les seuls fichiers que charge le
correcteur (ceux de `_build/webext/fr/grammalecte` qu'importe `gce_worker.js`), sans les tests, avec le seul
dictionnaire `fr-allvars` (toutes variantes). Ne pas modifier ces fichiers : les reconstruire.
