
<?php
$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $nom = htmlspecialchars(trim($_POST["nom"]));
    $matricule = htmlspecialchars(trim($_POST["matricule"]));
    $montant = filter_var(
        $_POST["montant"],
        FILTER_VALIDATE_FLOAT
    );
    $mode = htmlspecialchars($_POST["mode"]);

    if (!empty($nom) && !empty($matricule)
        && $montant !== false && $montant > 0
        && !empty($mode)) {

        $message = "Paiement enregistré avec succès !";
    } else {
        $message = "Veuillez vérifier les informations.";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Paiement étudiant</title>
</head>
<body>

<h2>Formulaire de paiement</h2>

<form method="POST" action="">

    <label>Nom de l'étudiant :</label>
    <input type="text" name="nom" required>
    <br><br>

    <label>Matricule :</label>
    <input type="text" name="matricule" required>
    <br><br>

    <label>Montant (FCFA) :</label>
    <input type="number" name="montant" min="1" required>
    <br><br>

    <label>Mode de paiement :</label>
    <select name="mode" required>
        <option value="">Choisir</option>
        <option value="Espèces">Espèces</option>
        <option value="Virement">Virement bancaire</option>
        <option value="Mobile Money">Mobile Money</option>
    </select>
    <br><br>

    <button type="submit">Valider le paiement</button>

</form>

<p><?php echo $message; ?></p>

</body>
</html>
