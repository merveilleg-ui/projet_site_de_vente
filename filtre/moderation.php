<?php

function contenuAutoriseParIA(string $contenu): ?bool
{
    $cheminPoids = __DIR__ . '/poids.json';
    $cheminScores = __DIR__ . '/score_map.json';
    $cheminModele = is_file($cheminPoids) ? $cheminPoids : $cheminScores;

    if (!is_file($cheminModele) || !is_readable($cheminModele)) {
        return null;
    }

    $donnees = file_get_contents($cheminModele);
    if ($donnees === false) {
        return null;
    }

    $scores = json_decode($donnees, true);
    if (!is_array($scores) || !$scores) {
        return null;
    }

    $poidsValides = 0;
    foreach ($scores as $poids) {
        if (is_numeric($poids)) {
            $poidsValides++;
        }
    }
    if ($poidsValides === 0) {
        return null;
    }

    $normalise = function_exists('mb_strtolower')
        ? mb_strtolower($contenu, 'UTF-8')
        : strtolower($contenu);
    $normalise = strtr($normalise, [
        'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
        'à' => 'a', 'â' => 'a', 'ä' => 'a',
        'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'ö' => 'o',
        'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ç' => 'c'
    ]);
    $mots = preg_split('/[^a-z0-9]+/', $normalise, -1, PREG_SPLIT_NO_EMPTY);

    $score = 0.0;
    foreach ($mots as $index => $mot) {
        if (
            $mot === 'made'
            && in_array($mots[$index + 1] ?? '', ['of', 'from'], true)
        ) {
            continue;
        }

        if (isset($scores[$mot]) && is_numeric($scores[$mot])) {
            $score += (float) $scores[$mot];
        }
    }

    return $score >= 0;
}

function longueurTexte(string $texte): int
{
    return function_exists('mb_strlen')
        ? mb_strlen($texte, 'UTF-8')
        : strlen($texte);
}
