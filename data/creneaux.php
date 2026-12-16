<?php
// Instruments proposés lors d'une inscription à une séance de pratique.
$instruments = ['Guitare', 'Basse', 'Piano', 'Batterie', 'Chant', 'Violon', 'Autre'];

/** Transforme une date au format AAAA-MM-JJ en date lisible en français. */
function dateEnFrancais(string $date): string {
    $jours = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];
    $mois  = ['', 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];

    $t = strtotime($date);
    return $jours[date('w', $t)] . ' ' . date('j', $t) . ' ' . $mois[(int) date('n', $t)] . ' ' . date('Y', $t);
}
