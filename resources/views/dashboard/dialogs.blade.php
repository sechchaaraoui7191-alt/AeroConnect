<dialog class="db-dialog" id="terminal-dialog" aria-labelledby="terminal-dialog-title">
    <header class="db-dialog-header"><h2 id="terminal-dialog-title">Plan du terminal</h2><button class="db-dialog-close" type="button" data-close-dialog aria-label="Fermer le plan"><x-dashboard.icon name="close" /></button></header>
    <div class="db-dialog-content">
        <p class="db-demo-note">Schéma de démonstration, à remplacer par le plan de votre aéroport.</p>
        <svg class="db-terminal-map" viewBox="0 0 600 300" role="img" aria-label="Plan simplifié : accueil, enregistrement, contrôle et portes d’embarquement">
            <rect x="20" y="20" width="560" height="260" rx="16" fill="#f8fafc" stroke="#d7dce5"/>
            <path d="M80 210H300V100H510" fill="none" stroke="#0057ff" stroke-width="5" stroke-dasharray="8 6"/>
            <g fill="white" stroke="#c4cddd"><rect x="45" y="180" width="115" height="65" rx="8"/><rect x="205" y="180" width="140" height="65" rx="8"/><rect x="235" y="60" width="130" height="65" rx="8"/><rect x="420" y="60" width="130" height="65" rx="8"/></g>
            <g fill="#14243d" font-family="Arial, sans-serif" font-size="15" text-anchor="middle"><text x="102" y="218">Accueil</text><text x="275" y="218">Enregistrement</text><text x="300" y="98">Contrôle</text><text x="485" y="98">Porte A12</text></g>
        </svg>
    </div>
</dialog>





<dialog class="db-dialog" id="traveler-help-dialog" aria-labelledby="traveler-help-title">
    <header class="db-dialog-header"><h2 id="traveler-help-title">Utiliser AeroConnect</h2><button class="db-dialog-close" type="button" data-close-dialog aria-label="Fermer l’aide"><x-dashboard.icon name="close" /></button></header>
    <div class="db-dialog-content">
        <h3>Rechercher un vol</h3>
        <p>Dans « Vols », choisissez le départ, l’arrivée et la date, puis lancez la recherche. Le billet proposé est une simulation téléchargeable.</p>
        <h3>Consulter et publier un avis</h3>
        <p>Dans « Avis », recherchez une destination ou sélectionnez-la sur la carte. Partagez votre expérience avec une note et des photos.</p>
        <h3>Gérer une publication</h3>
        <p>Dans « Publications », signalez un objet perdu ou trouvé. L’onglet « Mes publications » affiche vos signalements. Cliquez sur les trois points en haut à droite de la photo pour choisir « Modifier » ou « Supprimer ». La suppression demande une confirmation.</p>
        @can('viewAny', \App\Models\Announcement::class)
        <h3>Administrer les annonces</h3>
        <p>Dans « Annonces », créez les informations destinées aux voyageurs. Vous pouvez modifier une annonce, gérer ses photos, choisir son état et ses dates de publication, ou la supprimer.</p>
        <h3>Gérer les publications des utilisateurs</h3>
        <p>En tant qu’administrateur, vous pouvez modifier ou supprimer toutes les publications depuis le menu à trois points sur chaque photo. La suppression demande une confirmation.</p>
        @endcan
        <h3>Retrouver les échanges</h3>
        <p>La cloche affiche les notifications des mentions « J’aime » et des commentaires reçus sur vos publications.</p>
        <h3>Modifier votre profil</h3>
        <p>Cliquez sur votre avatar pour modifier votre nom, votre présentation, votre photo ou votre mot de passe.</p>
    </div>
</dialog>
