<section class="us-card" aria-labelledby="user-statistics-title">
    <header><div><h2 id="user-statistics-title">Activité des utilisateurs</h2><p>Évolution quotidienne de la fréquentation</p></div><span class="us-period">7 derniers jours</span></header>
    <dl class="us-totals"><div><dt>Comptes inscrits</dt><dd>{{ $userStatistics['total'] }}</dd></div><div><dt>Actifs sur 7 jours</dt><dd>{{ $userStatistics['active'] }}</dd></div></dl>
    @php
        $tickCount = min(4, $userStatistics['max']);
        $step = max(1, (int) ceil($userStatistics['max'] / $tickCount));
        $ceiling = $step * $tickCount;
        $points = [];
        foreach ($userStatistics['days'] as $index => $day) {
            $points[] = ['x' => 38 + $index * 68, 'y' => 210 - $day['count'] / $ceiling * 160] + $day;
        }
        $curve = 'M '.$points[0]['x'].' '.$points[0]['y'];
        foreach (array_slice($points, 1) as $index => $point) {
            $previous = $points[$index];
            $midpoint = ($previous['x'] + $point['x']) / 2;
            $curve .= ' C '.$midpoint.' '.$previous['y'].' '.$midpoint.' '.$point['y'].' '.$point['x'].' '.$point['y'];
        }
    @endphp
    <figure class="us-line-chart">
        <svg viewBox="0 0 480 250" role="img" aria-labelledby="activity-chart-title activity-chart-description">
            <title id="activity-chart-title">Évolution des utilisateurs actifs sur sept jours</title>
            <desc id="activity-chart-description">@foreach($points as $point){{ $point['label'] }} : {{ $point['count'] }} utilisateur(s). @endforeach</desc>
            <defs><linearGradient id="activity-area-fill" x1="0" x2="0" y1="0" y2="1"><stop offset="0%" stop-color="#5b8def" stop-opacity=".18"/><stop offset="100%" stop-color="#5b8def" stop-opacity=".01"/></linearGradient></defs>
            <g class="us-legend"><path d="M 38 15 H 66"/><circle cx="52" cy="15" r="4"/><text x="76" y="19">Utilisateurs actifs</text></g>
            @for($tick = 0; $tick <= $tickCount; $tick++)
                <line class="us-grid-line" x1="38" x2="446" y1="{{ 210 - $tick / $tickCount * 160 }}" y2="{{ 210 - $tick / $tickCount * 160 }}"/>
                <text class="us-axis-label" x="25" y="{{ 214 - $tick / $tickCount * 160 }}" text-anchor="end">{{ $tick * $step }}</text>
            @endfor
            <path class="us-axis" d="M 38 50 V 210 H 446"/>
            <path fill="url(#activity-area-fill)" d="{{ $curve }} L 446 210 L 38 210 Z"/>
            <path class="us-curve" d="{{ $curve }}"/>
            @foreach($points as $point)
                <circle class="us-point" cx="{{ $point['x'] }}" cy="{{ $point['y'] }}" r="4.5"><title>{{ $point['label'] }} : {{ $point['count'] }} utilisateur(s)</title></circle>
                @if($point['count'] > 0)<text class="us-value" x="{{ $point['x'] }}" y="{{ $point['y'] - 12 }}" text-anchor="middle">{{ $point['count'] }}</text>@endif
                <text class="us-axis-label" x="{{ $point['x'] }}" y="232" text-anchor="middle">{{ $point['date'] }}</text>
            @endforeach
        </svg>
    </figure>
    <p class="us-note">Chaque utilisateur est compté une seule fois par jour.</p>
</section>
