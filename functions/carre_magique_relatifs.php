<?php
/**
 * Automatisme : compléter un carré magique de nombres relatifs (cycle 4).
 * Difficulté : MOYEN (range 1.6 - 2.2)
 * Format : une grille 3 × 3 à cases vides, réponse = la grille complétée.
 *
 * Un carré magique additif : chaque ligne, chaque colonne et les deux
 * diagonales ont la même somme, la « somme magique ». C'est l'addition et la
 * soustraction des relatifs mises en situation : pour trouver une case, on
 * ajoute les deux cases connues de sa ligne, puis on retranche à la somme
 * magique.
 *
 * Construction : tout carré magique 3 × 3 s'écrit avec un centre c et deux
 * écarts a et b (forme de Lucas) :
 *     c − b      c + a + b   c − a
 *     c − a + b  c           c + a − b
 *     c + a      c − a − b   c + b
 * La somme magique vaut 3c. On tire c, a, b, puis une des 8 symétries du carré.
 *
 * Les cases cachées sont choisies pour que la grille se résolve PAS À PAS :
 * à chaque étape, une ligne (ou colonne, ou diagonale) n'a plus qu'une case
 * inconnue. Aucune ne demande de raisonner sur deux inconnues à la fois.
 *
 * Trois familles, isolables par l'onglet ?m= de qf_carre_magique_relatifs.php :
 *   a — trois cases à trouver (une ligne est complète)
 *   b — quatre cases à trouver (une ligne est complète)
 *   c — la somme magique est donnée, aucune ligne n'est complète
 */

require_once __DIR__ . '/qf_communs.php';   // np_rep, np_verif, np_enonce…

/** Un relatif dans un calcul : (−7) pour un négatif, 3 pour un positif. */
function cm_nb($x) {
    return $x < 0 ? '(&minus;' . abs($x) . ')' : (string)$x;
}

/** Un relatif écrit seul : −7 ou 7. */
function cm_res($x) {
    return $x < 0 ? '&minus;' . abs($x) : (string)$x;
}

/** Les 8 alignements : 3 lignes, 3 colonnes, 2 diagonales (indices 0..8). */
function cm_alignements() {
    return [
        ['la ligne 1',              [0, 1, 2]],
        ['la ligne 2',              [3, 4, 5]],
        ['la ligne 3',              [6, 7, 8]],
        ['la colonne 1',            [0, 3, 6]],
        ['la colonne 2',            [1, 4, 7]],
        ['la colonne 3',            [2, 5, 8]],
        ['la diagonale ↘',          [0, 4, 8]],
        ['la diagonale ↗',          [6, 4, 2]],
    ];
}

/** Tire un carré magique de relatifs, lisible : valeurs distinctes, de −15 à 15. */
function cm_tirer_carre() {
    do {
        $c = rand(-4, 4);
        $a = rand(1, 9) * (rand(0, 1) ? 1 : -1);
        $b = rand(1, 9) * (rand(0, 1) ? 1 : -1);
        $g = [
            $c - $b,       $c + $a + $b, $c - $a,
            $c - $a + $b,  $c,           $c + $a - $b,
            $c + $a,       $c - $a - $b, $c + $b,
        ];
        $neg = count(array_filter($g, fn($v) => $v < 0));
        $pos = count(array_filter($g, fn($v) => $v > 0));
        $ok = count(array_unique($g)) === 9
           && max(array_map('abs', $g)) <= 15
           && $neg >= 3 && $pos >= 3;
    } while (!$ok);

    // Une des 8 symétries du carré : rotation de 0 à 3 quarts de tour, miroir ou non.
    $rot = rand(0, 3);
    for ($k = 0; $k < $rot; $k++) {
        $g = [$g[6], $g[3], $g[0], $g[7], $g[4], $g[1], $g[8], $g[5], $g[2]];
    }
    if (rand(0, 1)) {
        $g = [$g[2], $g[1], $g[0], $g[5], $g[4], $g[3], $g[8], $g[7], $g[6]];
    }
    return $g;
}

/**
 * Résout pas à pas. $connues : indice => valeur. $S : somme magique si elle est
 * donnée, null sinon. Renvoie [étapes, résolu ?]. Une étape :
 *   ['somme', nom, indices]          la somme magique lue sur un alignement complet
 *   ['case',  nom, indices, indice]  une case trouvée, seule inconnue de son alignement
 */
function cm_resoudre(array $grille, array $connues, $S) {
    $etapes = [];
    $al = cm_alignements();
    if ($S === null) {
        foreach ($al as [$nom, $idx]) {
            if (count(array_intersect($idx, array_keys($connues))) === 3) {
                $S = $grille[$idx[0]] + $grille[$idx[1]] + $grille[$idx[2]];
                $etapes[] = ['somme', $nom, $idx];
                break;
            }
        }
        if ($S === null) return [$etapes, false];
    }
    $progres = true;
    while (count($connues) < 9 && $progres) {
        $progres = false;
        foreach ($al as [$nom, $idx]) {
            $inconnues = array_values(array_diff($idx, array_keys($connues)));
            if (count($inconnues) === 1) {
                $i = $inconnues[0];
                $connues[$i] = $grille[$i];
                $etapes[] = ['case', $nom, $idx, $i];
                $progres = true;
                break;   // on repart du début : la correction suit l'ordre le plus simple
            }
        }
    }
    return [$etapes, count($connues) === 9];
}

/**
 * La grille en HTML, styles EN LIGNE : elle s'affiche à l'identique sur la page
 * QF, dans la session DNB et dans son PDF, qui n'ont pas la même feuille de style.
 * $trous : indice => numéro d'étape. Énoncé : cases vides. Correction : cases
 * trouvées en vert, numérotées dans l'ordre de la correction.
 */
function cm_grille_html(array $grille, array $trous, $montrer = false) {
    $td = 'width:2.6em;height:2.6em;border:2px solid #1d4e89;text-align:center;'
        . 'vertical-align:middle;font-size:1.4em;font-weight:bold;position:relative;';
    $h = '<table class="cm-grille" role="presentation" '
       . 'style="border-collapse:collapse;margin:.6em auto 1em;"><tbody>';
    for ($l = 0; $l < 3; $l++) {
        $h .= '<tr>';
        for ($col = 0; $col < 3; $col++) {
            $i = 3 * $l + $col;
            if (isset($trous[$i])) {
                $h .= $montrer
                    ? '<td class="cm-trouvee" style="' . $td . 'background:#eef8ee;color:#1e7a3c;">'
                      . '<span class="cm-num" style="position:absolute;top:1px;left:4px;font-size:.5em;'
                      . 'font-weight:normal;color:#777;">' . $trous[$i] . '</span>'
                      . cm_res($grille[$i]) . '</td>'
                    : '<td class="cm-trou" style="' . $td . 'background:#fdeceb;"></td>';
            } else {
                $h .= '<td style="' . $td . 'background:#fff;">' . cm_res($grille[$i]) . '</td>';
            }
        }
        $h .= '</tr>';
    }
    return $h . '</tbody></table>';
}

function generer_carre_magique_relatifs($famille = '') {

    $toutes = ['a', 'b', 'c'];
    if (in_array($famille, $toutes, true)) {
        $type = $famille;
    } else {
        if (empty($_SESSION['carre_magique_pool'])) {
            $_SESSION['carre_magique_pool'] = $toutes;
            shuffle($_SESSION['carre_magique_pool']);
        }
        $type = array_shift($_SESSION['carre_magique_pool']);
    }

    $nb_trous    = ['a' => 3, 'b' => 4, 'c' => 4][$type];
    $somme_donnee = ($type === 'c');

    // On tire grille et cases cachées jusqu'à obtenir une grille qui se résout
    // pas à pas. En famille c, AUCUN alignement ne doit rester complet : c'est
    // la somme donnée, et elle seule, qui ouvre la résolution.
    do {
        $g = cm_tirer_carre();
        $S = $g[0] + $g[4] + $g[8];
        $idx = range(0, 8);
        shuffle($idx);
        $caches = array_slice($idx, 0, $nb_trous);
        sort($caches);
        $connues = [];
        foreach (range(0, 8) as $i) {
            if (!in_array($i, $caches, true)) $connues[$i] = $g[$i];
        }
        $complet = false;
        foreach (cm_alignements() as [, $al]) {
            if (count(array_intersect($al, $caches)) === 0) { $complet = true; break; }
        }
        [$etapes, $ok] = cm_resoudre($g, $connues, $somme_donnee ? $S : null);
        if ($somme_donnee && $complet) $ok = false;
    } while (!$ok);

    // Chaque case vide reçoit, dans la correction, le numéro de l'étape qui la trouve.
    $trous = [];
    $n = 0;
    foreach ($etapes as $e) {
        if ($e[0] === 'case') $trous[$e[3]] = ++$n;
    }

    // ── Énoncé ──
    $consigne = $somme_donnee
        ? 'Ce carré est magique : chaque ligne, chaque colonne et chaque diagonale a pour somme '
          . '<strong>' . cm_res($S) . '</strong>.'
        : 'Ce carré est magique : chaque ligne, chaque colonne et chaque diagonale a la même somme.';
    $q = '<p class="np-phrase">' . $consigne . '</p>'
       . cm_grille_html($g, $trous)
       . '<p class="np-demande">Complète les ' . count($trous) . ' cases vides.</p>';

    // ── Correction ──
    $lignes = [];
    $verif  = [];
    foreach ($etapes as $e) {
        if ($e[0] === 'somme') {
            [, $nom, $al] = $e;
            $lignes[] = '<li><strong>La somme magique.</strong> ' . ucfirst($nom) . ' est complète : '
                      . cm_nb($g[$al[0]]) . ' + ' . cm_nb($g[$al[1]]) . ' + ' . cm_nb($g[$al[2]])
                      . ' = <strong>' . cm_res($S) . '</strong>.</li>';
            $verif[] = [$g[$al[0]], $g[$al[1]], $g[$al[2]], $S];
        } else {
            [, $nom, $al, $i] = $e;
            $autres = array_values(array_diff($al, [$i]));
            $k = $g[$autres[0]] + $g[$autres[1]];
            $lignes[] = '<li><strong>Case ' . $trous[$i] . '</strong>, il ne manque qu’elle dans ' . $nom . ' : '
                      . cm_nb($g[$autres[0]]) . ' + ' . cm_nb($g[$autres[1]]) . ' = ' . cm_res($k)
                      . ', donc elle vaut ' . cm_res($S) . ' &minus; ' . cm_nb($k)
                      . ' = <strong>' . cm_res($g[$i]) . '</strong>.</li>';
            $verif[] = [$g[$autres[0]], $g[$autres[1]], $k, $S, $g[$i]];
        }
    }
    $a_ = cm_grille_html($g, $trous, true)
        . '<p>On cherche à chaque fois une ligne, une colonne ou une diagonale où il ne manque '
        . '<strong>qu’une seule case</strong> : on ajoute les deux nombres connus, puis on retranche '
        . 'ce résultat à la somme magique.</p>'
        . '<p>Les numéros des cases vertes suivent l’ordre de la correction.</p>'
        . '<ul class="cm-etapes">' . implode('', $lignes) . '</ul>'
        . np_verif('chaque ligne, chaque colonne et chaque diagonale fait bien ' . cm_res($S) . ' ✔')
        . '<p>💡 Retrancher un négatif, c’est ajouter son opposé : 4 &minus; (&minus;3) = 4 + 3 = 7.</p>';

    return [
        'type'          => 'carre_magique_relatifs',
        'famille'       => $type,
        'difficulte_id' => ['a' => 1.6, 'b' => 1.9, 'c' => 2.2][$type],
        'question'      => $q,
        'reponse'       => $a_,
        // Clés muettes pour les vérificateurs : la grille, les cases cachées, la
        // somme magique, et chaque égalité imprimée sous forme de nombres.
        'verif'         => ['grille' => $g, 'trous' => $trous, 'S' => $S, 'etapes' => $verif],
    ];
}
