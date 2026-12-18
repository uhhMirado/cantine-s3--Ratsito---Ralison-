# NOTES du binôme

## Le binôme

|            | Nom et prénom           | Numéro d'étudiant | Identifiant GitHub ou GitLab |
| ---------- | ----------------------- | ----------------- | ---------------------------- |
| Étudiant A | Ratsito Oelirivo Mirado | ETU004892         | uhhMirado                    |
| Étudiant B | Ralison Mamitiana Kenza | ETU004646         | kenzarls                     |

Adresse du dépôt public :
https://github.com/uhhMirado/cantine-s3--Ratsito---Ralison-.git

---

## Aide-mémoire

### Flight : lire un formulaire et réafficher la page

```php
Flight::route('POST /reserver', function () {
    $donnees = Flight::request()->data->getData();   // tableau : nom du champ => valeur
    $client = $donnees['client'] ?? '';              // '' si le champ est absent

    // ... contrôles, enregistrement ...

    Flight::render('accueil', [
        // mêmes clés que dans la route GET / : reservations, menus, message, type, saisie, dateJour
    ]);
});

Flight::route('POST /annuler/@id', function (string $id) {
    // $id vient de l'adresse : /annuler/6 donne '6'
});
```

### PDO : requête préparée

```php
$pdo = Database::connexion();

$stmt = $pdo->prepare('SELECT prix FROM menus WHERE code = :code');
$stmt->execute([':code' => $menu]);
$prix = $stmt->fetchColumn();        // false si aucune ligne

$stmt = $pdo->prepare('SELECT * FROM reservations WHERE id = :id');
$stmt->execute([':id' => $id]);
$ligne = $stmt->fetch();             // tableau, ou false si aucune ligne
```

- `INSERT` et `UPDATE` : même principe, avec `execute([...])`. `$pdo->lastInsertId()` donne le numéro créé.
- `SUM(colonne)` additionne, `COALESCE(SUM(colonne), 0)` donne 0 quand il n'y a aucune ligne.
- Les dates `AAAA-MM-JJ` se comparent comme du texte : `'2026-03-10' <= '2026-03-12'` est vrai, en PHP comme en SQL.

### Dates en PHP

```php
// Écart en jours entre deux dates (négatif si la seconde est avant la première)
$a = new DateTime('2026-03-02');
$b = new DateTime('2026-03-10');
$ecart = (int) $a->diff($b)->format('%r%a');      // 8

// Vérifier qu'une date existe vraiment
$d = DateTime::createFromFormat('!Y-m-d', $texte);
$valide = $d !== false && $d->format('Y-m-d') === $texte;   // 2026-02-30 : faux

// Passer au jour suivant
$jour = new DateTime('2026-03-10');
$jour->modify('+1 day');                           // 2026-03-11
```

### Argent : entiers seulement

```php
$dixPourCent = intdiv($montant * 10, 100);   // division entière : pas de virgule
```

Pour l'arrondi à la centaine supérieure, les résultats à obtenir sont : 4 950 → 5 000, 5 000 → 5 000, 5 001 → 5 100.
Cherchez une méthode avec `intdiv` ou avec `%` (le reste de la division), puis vérifiez-la sur ces trois valeurs.

---

## Nos décisions

(Écrivez ici les choix du binôme : où se trouve chaque règle, pourquoi, les difficultés.)

---

## Réponses aux questions de réflexion

### Niveau 1

1. Un navigatuer ou un champ nombre peut etre contourne: on peut envoyer la requete directement par example avec curl. Suel le controle cote serveur, seul le controle cote serveur dans src/calidation.php garanti que la regle est applique

2. La règle est appliquée dans la requête de Validation::r4, avec statut = 'confirmee'. Sans cette condition, les places d'une réservation annulée resteraient bloquées : Mme Hanta refuserait des demandes qu'elle pourrait servir.

3. Un ordre fixe rend le message prévisible, avec une seule raison affichée. Par exemple, couverts = 51 avec un début le jour même viole R1 et R3 : c'est le message R1 qui s'affiche, car R1 est vérifiée en premier.

### Niveau 2

1. In PHP, 0.1 + 0.2 == 0.3 actually returns false because floats are stored in binary, and 0.1 can't be represented precisely. When dealing with Ariary, even tiny rounding errors can throw off totals by a few Ar. Using integers avoids all that mess since they stay exact, and intdiv lets you divide cleanly without decimals.

2. If we deleted the row, we'd lose track of the original amount and when it was canceled. Keeping it lets us easily check how much was refunded and the exact cancellation date.

3. Using a fixed date keeps our tests consistent—they'll give the exact same result today or tomorrow. Edge cases like "starts in 2 days" won't randomly break, and it's much easier to reproduce bugs reliably.
