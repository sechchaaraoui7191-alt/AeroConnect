# Avis voyageurs

La rubrique `/avis` est réservée aux comptes connectés (voyageurs et administrateurs). Le lien Avis de la navigation ouvre cette page.

- Carte mondiale Leaflet 1.9.4 occupant tout l’écran sous la navigation, palette adoucie et décor de voyage discret. Recherche flottante et panneau de destination refermable ; sur mobile, ce panneau apparaît en bas de la carte. Zoom, déplacement et sélection au clic. Chaque repère indique la note moyenne ; son survol et son intitulé accessible indiquent le nombre d’avis.
- Recherche mondiale de villes, pays et autres lieux par Photon/OpenStreetMap. Les suggestions sont distinguées par pays, le premier résultat est sélectionné automatiquement. Un pays regroupe les avis publiés dans ses villes.
- Les expériences et le formulaire de partage s’ouvrent dans deux onglets du panneau, sans quitter la carte. Avis avec auteur, note de 1 à 5, texte de 10 à 5 000 caractères, date automatique et jusqu’à 5 photos JPEG/PNG/WebP de 5 Mo chacune. Photos privées, accessibles uniquement après connexion ; galerie horizontale, visualisation en grand et aperçu des photos avant publication.
- Moyenne et nombre d’avis calculés sur la destination sélectionnée, indépendamment de la pagination.
- Les lieux issus du géocodage sont vérifiés par un jeton chiffré valable 7 jours. La destination est enregistrée lors du premier avis, jamais lors d’une simple recherche.
- Le clic utilise le géocodage inverse filtré sur la couche `city`, dans un rayon de 100 km. Les rues/commerces ne sont pas utilisés comme destinations ; dans une zone sans ville, un message invite à choisir un autre point. Les recherches textuelles utilisent les couches `city` et `country`. Les différents objets OSM d’une même ville sont rapprochés des avis existants par pays, nom et proximité géographique.

## Installation après récupération

```sh
composer install
npm ci
php artisan migrate
php artisan config:clear
php artisan view:clear
npm run build
```

Aucune clé API supplémentaire n’est nécessaire avec les fournisseurs par défaut. Le fichier `.env` de chaque développeur reste personnel.

## Services géographiques

Le thème par défaut utilise une carte nocturne NASA GIBS (composite VIIRS City Lights 2012, historique) avec contours Natural Earth embarqués. Les repères dorés représentent uniquement des destinations ayant de vrais avis. Les arcs sont des liens décoratifs entre ces destinations, pas des vols proposés ni des trajets attribués aux utilisateurs. La couverture du panneau reprend une photo réellement partagée dans les avis affichés.

La vue détaillée OpenStreetMap est proposée par un bouton et s’active automatiquement au-delà du zoom 8. Elle sert également de repli si les tuiles NASA échouent. `REVIEWS_NIGHT_TILE_URL` permet de changer le fournisseur nocturne compatible. Les attributions des couches affichées restent visibles. Les contours des pays proviennent de Natural Earth (domaine public), voir `public/media/maps/README.txt`.

Par défaut, les tuiles proviennent de `https://tile.openstreetmap.org/{z}/{x}/{y}.png` et le géocodage de `https://photon.komoot.io`. Les deux nécessitent Internet. Les fournisseurs sont configurables via `REVIEWS_TILE_URL`, `REVIEWS_TILE_ATTRIBUTION` et `REVIEWS_GEOCODER_URL` (ce dernier doit être compatible avec l’API Photon).

Les recherches sont limitées à 20 par minute par compte/session réseau et mises en cache un jour. Il n’y a ni téléchargement massif ni préchargement des tuiles. L’attribution OpenStreetMap reste visible et la politique de référent de la page autorise l’envoi de l’origine vers le serveur de tuiles. Les services publics sont sans garantie de disponibilité ; pour un trafic élevé, choisir un fournisseur adapté. Si la carte ou le géocodage échoue, les avis enregistrés et les sélections existantes restent consultables.

Documentation : https://leafletjs.com/reference-1.9.4.html · https://photon.komoot.io/ · https://operations.osmfoundation.org/policies/tiles/

## Validation

`tests/Feature/TravelerReviewsTest.php` couvre l’authentification, les coordonnées, le géocodage simulé et son cache, les notes et moyennes par ville/pays, la publication, les jetons expirés/falsifiés, les cinq photos privées et une panne du fournisseur. Ces tests utilisent SQLite en mémoire et n’appellent pas le service externe.
