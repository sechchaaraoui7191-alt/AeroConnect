# Installer AeroConnect avec les publications et annonces

La branche `integration/auth-complete` contient les trois publications, l'annonce Royal Air Maroc et leurs dix images dans `database/presentation`.

Préparer un fichier `.env` à partir de `.env.example`, puis renseigner la connexion à une base locale dédiée. Pour une nouvelle installation, définir également `PRESENTATION_ADMIN_PASSWORD` avec un mot de passe personnel respectant les règles du formulaire. Ce mot de passe reste dans le fichier `.env` local et ne doit pas être partagé sur GitHub.

```sh
composer install
npm ci
php artisan key:generate
php artisan optimize:clear
php artisan migrate
php artisan db:seed --class=PresentationSeeder
npm run build
php artisan serve
```

Ouvrir http://127.0.0.1:8000/connexion#login et se connecter avec `souadechchaaraoui2007@gmail.com` et le mot de passe choisi pour cette installation.

Sur une installation existante, conserver `.env`, `APP_KEY` et la base. Ne pas relancer `key:generate`. Sauvegarder la base avant un import. L'import conserve le mot de passe du compte propriétaire existant et ne remplace pas les contenus déjà présents portant le même titre et le même auteur. Il applique le seeder d'administratrice unique.

La recherche de vols et l'envoi de courriels nécessitent les paramètres des services correspondants dans `.env`. GitHub présente le code et les images ; l'interface de l'application s'ouvre après installation et lancement du serveur.
