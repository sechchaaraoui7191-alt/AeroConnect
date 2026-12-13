<section class="us-card" aria-labelledby="user-statistics-title">
    <header><span class="us-eyebrow">Administration</span><h2 id="user-statistics-title">Activité des utilisateurs</h2><p>Utilisateurs actifs par jour · 7 derniers jours</p></header>
    <dl class="us-totals"><div><dt>Comptes inscrits</dt><dd>{{ $userStatistics['total'] }}</dd></div><div><dt>Actifs sur 7 jours</dt><dd>{{ $userStatistics['active'] }}</dd></div></dl>
    <div class="us-chart" role="list" aria-label="Nombre d’utilisateurs actifs par jour">
        @foreach($userStatistics['days'] as $day)
            <div class="us-column" role="listitem" aria-label="{{ $day['label'] }} : {{ $day['count'] }} utilisateur(s) actif(s)">
                <div class="us-track"><div class="us-bar" style="height: {{ $day['count'] / $userStatistics['max'] * 100 }}%"><span>{{ $day['count'] }}</span></div></div><span class="us-date">{{ $day['date'] }}</span>
            </div>
        @endforeach
    </div>
    <p class="us-note">Une personne est comptée une fois par jour. Suivi disponible depuis le 13/12/2026.</p>
</section>
