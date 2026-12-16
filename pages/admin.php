<h1>Administration</h1>
<p>Gère les créneaux et consulte les élèves inscrits.</p>

<form method="post" action="index.php?page=admin">
    <?= champCsrf() ?>
    <input type="hidden" name="action" value="ajouter-creneau">

    <h2 class="mois-titre">Ajouter un créneau</h2>
    <label for="type">Type</label>
    <select id="type" name="type" required>
        <option value="cours">Cours en groupe</option>
        <option value="pratique">Pratique libre</option>
    </select>

    <label for="date">Date</label>
    <input type="date" id="date" name="date" min="<?= date('Y-m-d') ?>" required>

    <label for="heure">Heure</label>
    <input type="time" id="heure" name="heure" required>

    <label for="organisateur">Organisateur</label>
    <input type="text" id="organisateur" name="organisateur" maxlength="100" required>

    <label for="places">Nombre de places</label>
    <input type="number" id="places" name="places" min="1" max="200" value="10" required>

    <button type="submit" class="btn btn-plein">Ajouter au planning</button>
</form>

<h2 class="mois-titre">Créneaux à venir (<?= count($creneaux) ?>)</h2>

<?php foreach ($creneaux as $creneau): ?>
    <?php $inscrits = reservationsParCreneau($creneau['id']); ?>
    <section class="carte carte-creneau">
        <div class="infos">
            <span class="tag tag-<?= e($creneau['type']) ?>"><?= $creneau['type'] === 'cours' ? 'Cours en groupe' : 'Pratique libre' ?></span>
            <h3><?= dateEnFrancais($creneau['date']) ?> à <?= e($creneau['heure']) ?></h3>
            <p>Organisateur : <strong><?= e($creneau['organisateur']) ?></strong></p>
            <p><?= count($inscrits) ?> / <?= (int) $creneau['places'] ?> inscrits</p>

            <?php if ($inscrits): ?>
                <details>
                    <summary>Voir les inscrits</summary>
                    <ul>
                        <?php foreach ($inscrits as $inscrit): ?>
                            <li>
                                <?= e($inscrit['prenom']) ?> <?= e($inscrit['nom']) ?>
                                (<?= e($inscrit['classe']) ?>)
                                <?php if ($inscrit['instrument']): ?> - <?= e($inscrit['instrument']) ?><?php endif; ?>
                                · <a href="mailto:<?= e($inscrit['email']) ?>"><?= e($inscrit['email']) ?></a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </details>
            <?php endif; ?>
        </div>

        <form method="post" action="index.php?page=admin" class="form-inline"
              data-confirmer="Supprimer ce créneau et ses <?= count($inscrits) ?> réservation(s) ?">
            <?= champCsrf() ?>
            <input type="hidden" name="action" value="supprimer-creneau">
            <input type="hidden" name="id" value="<?= e($creneau['id']) ?>">
            <button type="submit" class="btn btn-secondaire">Supprimer</button>
        </form>
    </section>
<?php endforeach; ?>

<?php if (!$creneaux): ?>
    <div class="message">Aucun créneau à venir.</div>
<?php endif; ?>
