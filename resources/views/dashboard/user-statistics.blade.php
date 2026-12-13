<section class="us-card" aria-labelledby="user-statistics-title" data-user-statistics>
    <header><div><h2 id="user-statistics-title">Activité des utilisateurs</h2><p>Évolution quotidienne de la fréquentation</p></div><span class="us-period">7 derniers jours</span></header>
    <dl class="us-totals"><div><dt>Comptes inscrits</dt><dd>{{ $userStatistics['total'] }}</dd></div><div><dt>Actifs sur 7 jours</dt><dd>{{ $userStatistics['active'] }}</dd></div></dl>
    @php
        $tickCount = min(4, $userStatistics['max']);
        $step = max(1, (int) ceil($userStatistics['max'] / $tickCount));
        $ceiling = $step * $tickCount;
        $series = [
            ['key' => 'total', 'label' => 'Tous les utilisateurs'],
            ['key' => 'active', 'label' => 'Utilisateurs actifs'],
            ['key' => 'inactive', 'label' => 'Utilisateurs inactifs'],
        ];
        foreach ($series as &$line) {
            $line['points'] = [];
            $line['curve'] = '';
            $previous = null;
            foreach ($userStatistics['days'] as $index => $day) {
                $value = $day[$line['key']];
                if ($value === null) {
                    $previous = null;
                    continue;
                }
                $point = ['x' => 50 + $index * (640 / 6), 'y' => 240 - $value / $ceiling * 190, 'value' => $value, 'index' => $index] + $day;
                if ($previous === null) {
                    $line['curve'] .= ' M '.$point['x'].' '.$point['y'];
                } else {
                    $mid = ($previous['x'] + $point['x']) / 2;
                    $line['curve'] .= ' C '.$mid.' '.$previous['y'].' '.$mid.' '.$point['y'].' '.$point['x'].' '.$point['y'];
                }
                $line['points'][] = $point;
                $previous = $point;
            }
        }
        unset($line);
    @endphp
    <ul class="us-series-legend" aria-label="Légende du graphique">
        @foreach($series as $line)<li class="us-series-{{ $line['key'] }}"><span aria-hidden="true"></span>{{ $line['label'] }}</li>@endforeach
    </ul>
    <figure class="us-line-chart">
        <svg viewBox="0 0 740 290" role="img" aria-labelledby="activity-chart-title activity-chart-description">
            <title id="activity-chart-title">Utilisateurs inscrits, actifs et inactifs sur les sept derniers jours</title>
            <desc id="activity-chart-description">@foreach($userStatistics['days'] as $day){{ $day['label'] }} : {{ $day['total'] }} comptes ; @if($day['active'] === null)activité non suivie.@else{{ $day['active'] }} actifs, {{ $day['inactive'] }} inactifs.@endif @endforeach</desc>
            @for($tick = 0; $tick <= $tickCount; $tick++)
                <line class="us-grid-line" x1="50" x2="690" y1="{{ 240 - $tick / $tickCount * 190 }}" y2="{{ 240 - $tick / $tickCount * 190 }}"/>
                <text class="us-axis-label" x="35" y="{{ 244 - $tick / $tickCount * 190 }}" text-anchor="end">{{ $tick * $step }}</text>
            @endfor
            <path class="us-axis" d="M 50 50 V 240 H 690"/>
            @foreach($series as $line)
                <g class="us-series-{{ $line['key'] }}" data-chart-series>
                    @if(count($line['points']) > 1)<path class="us-curve" data-chart-line pathLength="1" d="{{ $line['curve'] }}"/>@endif
                    @foreach($line['points'] as $point)
                        <circle class="us-point" data-chart-point="{{ $point['index'] }}" cx="{{ $point['x'] }}" cy="{{ $point['y'] }}" r="4" tabindex="0" aria-label="{{ $line['label'] }}, {{ $point['label'] }} : {{ $point['value'] }}"><title>{{ $line['label'] }} · {{ $point['label'] }} : {{ $point['value'] }}</title></circle>
                    @endforeach
                </g>
            @endforeach
            @foreach($userStatistics['days'] as $index => $day)
                <text class="us-axis-label" x="{{ 50 + $index * (640 / 6) }}" y="266" text-anchor="middle">{{ $day['weekday'] }}</text>
            @endforeach
        </svg>
    </figure>
    <p class="us-note">Actifs : au moins une activité dans la journée. Inactifs : comptes sans activité ce jour-là. Le suivi commence le 13/12/2026 ; les jours précédents n’ont pas de données d’activité.</p>
</section>
