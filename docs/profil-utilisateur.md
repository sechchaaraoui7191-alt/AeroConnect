# Profil utilisateur

Un clic sur l’avatar du menu ouvre directement `/profil`, sans afficher de fiche intermédiaire. Les voyageurs et administrateurs connectés peuvent modifier leur propre nom, une présentation facultative de 500 caractères et leur photo. L’email reste affiché comme identifiant de connexion et n’est pas modifié par ce formulaire. La fiche et la sécurité sont à gauche ; les informations et la photo disposent de cartes et de formulaires séparés à droite. Les boutons œil basculent l’affichage des mots de passe. Les photos remplissent leur avatar sans fond ou contour bleu.

Les photos JPG, PNG ou WebP sont limitées à 2 Mo et 4 096 pixels par côté, validées côté serveur puis stockées dans le disque privé `local`. La route authentifiée `/membres/{member}/photo` sert uniquement la photo du membre. Les anciennes photos sont retirées après un remplacement ou une suppression réussie ; l’initiale du nom est utilisée en l’absence de photo. Les avatars sont partagés dans la navigation, les posts, les commentaires et les avis.

Le changement du mot de passe nécessite le mot de passe actuel et une confirmation du nouveau. La politique du projet s’applique : au moins huit caractères, majuscule, minuscule, chiffre et symbole. Le formulaire n’accepte ni mot de passe identique ni valeur trop longue pour le hachage bcrypt. Après succès, le jeton de connexion persistante est renouvelé, les codes 2FA en attente et les liens de réinitialisation sont invalidés. Avec le pilote de sessions `database`, les autres sessions de ce compte sont supprimées ; les sessions des autres comptes restent intactes. La session courante est renouvelée et conservée.

Installation après récupération :

```sh
php artisan migrate --path=database/migrations/2026_12_13_100000_add_profile_fields_to_users_table.php
php artisan config:clear
php artisan route:clear
php artisan view:clear
npm run build
```

Les tests de `tests/Feature/ProfileTest.php` utilisent uniquement une base SQLite en mémoire et un disque de fichiers simulé. Ils ne changent aucun compte réel.
