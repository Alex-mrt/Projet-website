<?php
// =====================================================================
//  MODÈLES : toutes les requêtes SQL du site (requêtes préparées = pas
//  d'injection SQL possible)
// =====================================================================

/** Signale que la connexion à la base de données est impossible. */
class BaseIndisponible extends RuntimeException {}

/** Ouvre la connexion MySQL et la réutilise pendant toute la requête. */
function db(): PDO {
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }
    try {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (Throwable $e) {
        error_log('[BDA] Connexion MySQL impossible : ' . $e->getMessage());
        throw new BaseIndisponible('Base de données indisponible.');
    }
    return $pdo;
}

/** Retourne la date et l'heure actuelles au format SQL. */
function maintenant(): string {
    return date('Y-m-d H:i:s');
}

// ---------- UTILISATEURS ----------

/** Cherche un compte avec son adresse e-mail. */
function utilisateurParEmail(string $email): ?array {
    $q = db()->prepare('SELECT * FROM utilisateurs WHERE email = ?');
    $q->execute([$email]);
    return $q->fetch() ?: null;
}

/** Cherche les informations publiques d'un compte à partir de son identifiant. */
function utilisateurParId(int $id): ?array {
    $q = db()->prepare('SELECT id, email, prenom, nom, role, verifie_le FROM utilisateurs WHERE id = ?');
    $q->execute([$id]);
    return $q->fetch() ?: null;
}

/** Change le rôle d'un compte, par exemple de « eleve » à « admin ». */
function definirRoleUtilisateur(int $id, string $role): void {
    $q = db()->prepare('UPDATE utilisateurs SET role = ? WHERE id = ?');
    $q->execute([$role, $id]);
}

/** Crée un compte et enregistre uniquement le hash du mot de passe. */
function creerUtilisateur(string $email, string $prenom, string $nom, string $motDePasse): int {
    $q = db()->prepare('INSERT INTO utilisateurs (email, prenom, nom, mot_de_passe) VALUES (?, ?, ?, ?)');
    $q->execute([$email, $prenom, $nom, password_hash($motDePasse, PASSWORD_DEFAULT)]);
    return (int) db()->lastInsertId();
}

/** Remplace le hash du mot de passe d'un compte. */
function majHashMotDePasse(int $id, string $motDePasse): void {
    $q = db()->prepare('UPDATE utilisateurs SET mot_de_passe = ? WHERE id = ?');
    $q->execute([password_hash($motDePasse, PASSWORD_DEFAULT), $id]);
}

// ---------- VÉRIFICATION E-MAIL ----------

/** Crée un lien de confirmation et ne stocke que son hash en base. */
function creerTokenVerification(int $utilisateurId): string {
    db()->prepare('DELETE FROM verifications_email WHERE utilisateur_id = ?')->execute([$utilisateurId]);

    $token = bin2hex(random_bytes(32));
    $expire = date('Y-m-d H:i:s', time() + DUREE_LIEN_CONFIRMATION_HEURES * 3600);
    $q = db()->prepare('INSERT INTO verifications_email (utilisateur_id, token_hash, expire_le) VALUES (?, ?, ?)');
    $q->execute([$utilisateurId, hash('sha256', $token), $expire]);
    return $token;
}

/**
 * Vérifie puis consomme un lien de confirmation.
 * Retourne l'identifiant du compte, ou null si le lien est invalide ou expiré.
 */
function consommerTokenVerification(string $token): ?int {
    $q = db()->prepare('SELECT id, utilisateur_id, expire_le FROM verifications_email WHERE token_hash = ?');
    $q->execute([hash('sha256', $token)]);
    $ligne = $q->fetch();
    if (!$ligne) {
        return null;
    }
    db()->prepare('DELETE FROM verifications_email WHERE id = ?')->execute([$ligne['id']]);
    if ($ligne['expire_le'] < maintenant()) {
        return null;
    }
    db()->prepare('UPDATE utilisateurs SET verifie_le = ? WHERE id = ? AND verifie_le IS NULL')
        ->execute([maintenant(), $ligne['utilisateur_id']]);
    return (int) $ligne['utilisateur_id'];
}

// ---------- TOKENS DE CONNEXION (30 jours glissants) ----------

/** Crée un token de connexion aléatoire et retourne ses deux parties. */
function creerTokenConnexion(int $utilisateurId): array {
    $selecteur  = bin2hex(random_bytes(12));
    $validateur = bin2hex(random_bytes(32));
    $expire = date('Y-m-d H:i:s', time() + DUREE_TOKEN_JOURS * 86400);
    $q = db()->prepare('INSERT INTO tokens_connexion (utilisateur_id, selecteur, validateur_hash, expire_le) VALUES (?, ?, ?, ?)');
    $q->execute([$utilisateurId, $selecteur, hash('sha256', $validateur), $expire]);
    return [$selecteur, $validateur];
}

/** Cherche un token de connexion avec sa partie publique. */
function trouverTokenConnexion(string $selecteur): ?array {
    $q = db()->prepare('SELECT * FROM tokens_connexion WHERE selecteur = ?');
    $q->execute([$selecteur]);
    return $q->fetch() ?: null;
}

/** Repousse la date d'expiration d'un token de connexion. */
function prolongerTokenConnexion(int $tokenId): void {
    $expire = date('Y-m-d H:i:s', time() + DUREE_TOKEN_JOURS * 86400);
    db()->prepare('UPDATE tokens_connexion SET expire_le = ? WHERE id = ?')->execute([$expire, $tokenId]);
}

/** Supprime un token de connexion à partir de son sélecteur. */
function supprimerTokenConnexion(string $selecteur): void {
    db()->prepare('DELETE FROM tokens_connexion WHERE selecteur = ?')->execute([$selecteur]);
}

/** Nettoie les tokens de connexion qui ont expiré. */
function supprimerTokensExpires(): void {
    db()->prepare('DELETE FROM tokens_connexion WHERE expire_le < ?')->execute([maintenant()]);
}

// ---------- ANTI-BRUTEFORCE ----------

/** Indique si l'adresse ou l'adresse IP a dépassé la limite d'essais. */
function tropDEssais(string $email, string $ip): bool {
    $depuis = date('Y-m-d H:i:s', time() - 15 * 60);
    $q = db()->prepare('SELECT COUNT(*) FROM essais_connexion WHERE (email = ? OR ip = ?) AND essaye_le > ?');
    $q->execute([$email, $ip, $depuis]);
    return (int) $q->fetchColumn() >= MAX_ESSAIS_CONNEXION;
}

/** Enregistre une tentative de connexion échouée. */
function noterEssaiRate(string $email, string $ip): void {
    db()->prepare('INSERT INTO essais_connexion (email, ip) VALUES (?, ?)')->execute([$email, $ip]);
}

/** Efface les échecs enregistrés après une connexion réussie. */
function effacerEssais(string $email): void {
    db()->prepare('DELETE FROM essais_connexion WHERE email = ?')->execute([$email]);
}

// ---------- RÉSERVATIONS ----------

/** Liste les créneaux à venir avec le nombre d'inscrits. */
function listerCreneaux(): array {
    $q = db()->prepare(
        "SELECT c.id, c.type, DATE_FORMAT(c.date, '%Y-%m-%d') AS date,
                TIME_FORMAT(c.heure, '%H:%i') AS heure, c.organisateur, c.places,
                (SELECT COUNT(*) FROM reservations r WHERE r.creneau_id = c.id) AS inscrits
         FROM creneaux c WHERE c.date >= ? ORDER BY c.date, c.heure"
    );
    $q->execute([date('Y-m-d')]);
    return $q->fetchAll();
}

/** Cherche un créneau à venir avec le nombre d'inscrits. */
function trouverCreneau(string $id): ?array {
    $q = db()->prepare(
        "SELECT c.id, c.type, DATE_FORMAT(c.date, '%Y-%m-%d') AS date,
                TIME_FORMAT(c.heure, '%H:%i') AS heure, c.organisateur, c.places,
                (SELECT COUNT(*) FROM reservations r WHERE r.creneau_id = c.id) AS inscrits
         FROM creneaux c WHERE c.id = ? AND c.date >= ?"
    );
    $q->execute([$id, date('Y-m-d')]);
    return $q->fetch() ?: null;
}

/** Ajoute un nouveau créneau avec un identifiant unique. */
function ajouterCreneau(string $type, string $date, string $heure, string $organisateur, int $places): void {
    $id = 'c' . bin2hex(random_bytes(12));
    $q = db()->prepare(
        'INSERT INTO creneaux (id, type, date, heure, organisateur, places) VALUES (?, ?, ?, ?, ?, ?)'
    );
    $q->execute([$id, $type, $date, $heure, $organisateur, $places]);
}

/** Liste les élèves inscrits à un créneau. */
function reservationsParCreneau(string $creneauId): array {
    $q = db()->prepare(
        'SELECT i.classe, i.instrument, u.prenom, u.nom, u.email
         FROM reservations i JOIN utilisateurs u ON u.id = i.utilisateur_id
         WHERE i.creneau_id = ? ORDER BY u.nom, u.prenom'
    );
    $q->execute([$creneauId]);
    return $q->fetchAll();
}

/** Supprime un créneau et ses réservations dans une transaction. */
function supprimerCreneau(string $id): bool {
    $pdo = db();
    $nomVerrou = 'resa_' . $id;
    $verrou = $pdo->prepare('SELECT GET_LOCK(?, 5)');
    $verrou->execute([$nomVerrou]);
    if ((int) $verrou->fetchColumn() !== 1) {
        throw new RuntimeException('Impossible de verrouiller ce créneau pour sa suppression.');
    }

    try {
        $pdo->beginTransaction();
        $q = $pdo->prepare('SELECT id FROM creneaux WHERE id = ? FOR UPDATE');
        $q->execute([$id]);
        if (!$q->fetch()) {
            $pdo->commit();
            return false;
        }

        $pdo->prepare('DELETE FROM reservations WHERE creneau_id = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM creneaux WHERE id = ?')->execute([$id]);
        $pdo->commit();
        return true;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    } finally {
        $pdo->prepare('SELECT RELEASE_LOCK(?)')->execute([$nomVerrou]);
    }
}

/**
 * Réserve une place sans dépasser la capacité du créneau.
 * Retourne « ok », « complet », « deja », « invalide » ou « verrouille ».
 */
function reserverCreneau(int $utilisateurId, array $creneau, string $classe, ?string $instrument): string {
    $pdo = db();
    $nomVerrou = 'resa_' . $creneau['id'];
    $verrou = $pdo->prepare('SELECT GET_LOCK(?, 5)');
    $verrou->execute([$nomVerrou]);
    if ((int) $verrou->fetchColumn() !== 1) {
        return 'verrouille';
    }

    try {
        $pdo->beginTransaction();
        $q = $pdo->prepare('SELECT places FROM creneaux WHERE id = ? AND date >= ? FOR UPDATE');
        $q->execute([$creneau['id'], date('Y-m-d')]);
        $places = $q->fetchColumn();
        if ($places === false) {
            $pdo->rollBack();
            return 'invalide';
        }

        $q = $pdo->prepare('SELECT COUNT(*) FROM reservations WHERE creneau_id = ?');
        $q->execute([$creneau['id']]);
        if ((int) $q->fetchColumn() >= (int) $places) {
            $resultat = 'complet';
        } else {
            $ins = $pdo->prepare('INSERT IGNORE INTO reservations (utilisateur_id, creneau_id, classe, instrument) VALUES (?, ?, ?, ?)');
            $ins->execute([$utilisateurId, $creneau['id'], $classe, $instrument]);
            $resultat = $ins->rowCount() === 1 ? 'ok' : 'deja';
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    } finally {
        $pdo->prepare('SELECT RELEASE_LOCK(?)')->execute([$nomVerrou]);
    }
    return $resultat;
}

/** Liste les réservations d'un utilisateur. */
function reservationsUtilisateur(int $utilisateurId): array {
    $q = db()->prepare('SELECT * FROM reservations WHERE utilisateur_id = ? ORDER BY creneau_id');
    $q->execute([$utilisateurId]);
    return $q->fetchAll();
}

/** Annule la réservation d'un utilisateur pour un créneau. */
function annulerReservation(int $utilisateurId, string $creneauId): void {
    db()->prepare('DELETE FROM reservations WHERE utilisateur_id = ? AND creneau_id = ?')->execute([$utilisateurId, $creneauId]);
}
