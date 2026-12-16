<?php

/** Retourne l'administrateur connecté ou redirige les autres visiteurs. */
function exigerAdmin(): array {
    $utilisateur = exigerConnexion('index.php?page=admin');
    if (($utilisateur['role'] ?? '') !== 'admin') {
        flash('erreur', "Cette page est réservée à l'administrateur.");
        rediriger('index.php?page=home');
    }
    return $utilisateur;
}

/** Vérifie le rôle admin puis traite l'ajout ou la suppression d'un créneau. */
function traiterActionAdmin(string $action): void {
    exigerAdmin();

    if ($action === 'supprimer-creneau') {
        $id = $_POST['id'] ?? '';
        if (!is_string($id) || $id === '' || !supprimerCreneau($id)) {
            flash('erreur', 'Ce créneau est introuvable.');
        } else {
            flash('succes', 'Créneau supprimé avec ses réservations.');
        }
        rediriger('index.php?page=admin');
    }

    $type = $_POST['type'] ?? '';
    $date = $_POST['date'] ?? '';
    $heure = $_POST['heure'] ?? '';
    $organisateur = trim(is_string($_POST['organisateur'] ?? null) ? $_POST['organisateur'] : '');
    $placesBrutes = $_POST['places'] ?? '';
    $places = is_string($placesBrutes) ? filter_var($placesBrutes, FILTER_VALIDATE_INT) : false;

    $dateValide = is_string($date) && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date)
        ? DateTime::createFromFormat('!Y-m-d', $date)
        : false;
    $heureValide = is_string($heure) && preg_match('/^\d{2}:\d{2}$/D', $heure)
        ? DateTime::createFromFormat('!H:i', $heure)
        : false;

    $erreur = null;
    if (!is_string($type) || !in_array($type, ['cours', 'pratique'], true)) {
        $erreur = 'Type de créneau invalide.';
    } elseif (!$dateValide || $dateValide->format('Y-m-d') !== $date) {
        $erreur = 'Date invalide.';
    } elseif ($date < date('Y-m-d')) {
        $erreur = 'La date ne peut pas être dans le passé.';
    } elseif (!$heureValide || $heureValide->format('H:i') !== $heure) {
        $erreur = 'Heure invalide.';
    } elseif ($organisateur === '' || mb_strlen($organisateur) > 100) {
        $erreur = "Le nom de l'organisateur est obligatoire (100 caractères max).";
    } elseif ($places === false || $places < 1 || $places > 200) {
        $erreur = 'Le nombre de places doit être compris entre 1 et 200.';
    }

    if ($erreur !== null) {
        flash('erreur', $erreur);
    } else {
        ajouterCreneau($type, $date, $heure, $organisateur, $places);
        flash('succes', 'Créneau ajouté au planning.');
    }
    rediriger('index.php?page=admin');
}
