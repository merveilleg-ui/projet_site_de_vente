# JOKEYS

**Stylé de la tête aux clés !**

JOKEYS est une boutique en ligne de porte-clés fictif. Le site propose un catalogue, des comptes clients, un panier et des commandes, ainsi que des fonctions communautaires autour des articles.

## Fonctionnalités

- Consultation du catalogue et des disponibilités
- Inscription, connexion et gestion du compte client
- Panier, commandes, réservations et historique
- Notes, commentaires, questions et réponses sur les articles
- Messagerie entre utilisateurs
- Modération de contenu à partir d'un modèle de poids de mots

## Technologies

- PHP
- MySQL ou MariaDB
- HTML, CSS et JavaScript
- Python avec NumPy et scikit-learn, uniquement pour réentraîner le modèle de modération

## Installation locale avec MAMP

1. Clonez le dépôt dans le dossier `htdocs` de MAMP.
2. Démarrez Apache et MySQL depuis MAMP.
3. Créez une base de données nommée `jokeys` dans phpMyAdmin, puis importez `jokeys.sql`.
4. Vérifiez les paramètres de connexion à MySQL dans `bd.php` et adaptez-les à votre configuration locale.
5. Ouvrez `http://localhost/JOKEYS/` dans votre navigateur. Si le dossier du projet porte un autre nom, adaptez l'URL.

`jokeys.sql` fournit le schéma initial ainsi que des données de démonstration. Pour une base déjà créée qui ne contient pas encore les tables d'interactions, `migration_interactions.sql` est à exécuter une seule fois. Ne l'exécutez pas après une installation neuve ayant déjà importé `jokeys.sql`.

## Modèle de modération

Le site utilise `filtre/poids.json`. Le fichier `filtre/train_tfidf.py` permet de le régénérer à partir des fichiers de `filtre/sampled_train/` et du fichier `annotations_metadata.csv` à la racine du projet. Cette étape est facultative pour lancer le site si le fichier de poids fourni est présent.

Pour réentraîner le modèle depuis la racine du projet :

```powershell
python -m pip install numpy scikit-learn
python filtre/train_tfidf.py
```

## Avant un déploiement

La configuration de `bd.php` est prévue pour le développement local : configurez des identifiants adaptés à l'hébergement. Jokeys utilise un nom de cookie de session dédié; gardez cette configuration cohérente sur tous ses points d'entrée et activez HTTPS en production.

Les comptes et autres enregistrements inclus dans `jokeys.sql` sont des données de démonstration.

