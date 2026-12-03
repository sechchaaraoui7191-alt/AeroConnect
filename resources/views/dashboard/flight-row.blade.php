<tr data-flight-row data-flight-id="{{ $flight['id'] ?? '' }}" data-status="{{ $flight['status'] ?? '' }}">
    <th scope="row"><button class="db-flight-link" type="button" data-select-flight="{{ $flight['id'] ?? '' }}" data-cell="number" aria-label="Choisir le vol {{ $flight['number'] ?? '' }}">{{ $flight['number'] ?? '' }}</button></th>
    <td data-cell="destination">{{ $flight['destination'] ?? '' }}</td>
    <td><time data-cell="departure" datetime="{{ $flight['departure'] ?? '' }}">{{ $flight['departure'] ?? '' }}</time></td>
    <td data-cell="gate">{{ $flight['gate'] ?? '' }}</td>
    <td data-cell="status">{{ ($flight['status'] ?? '') === 'delayed' ? 'Retard +'.$flight['delay_minutes'].' min' : ($flight['status_label'] ?? '') }}</td>
    <td><button class="db-favorite" type="button" data-favorite="{{ $flight['id'] ?? '' }}" aria-pressed="false" aria-label="Ajouter le vol {{ $flight['number'] ?? '' }} aux favoris"><x-dashboard.icon name="star" /></button></td>
    <td><button class="db-select-flight" type="button" data-select-flight="{{ $flight['id'] ?? '' }}">Choisir<span class="db-sr-only"> le vol {{ $flight['number'] ?? '' }}</span></button></td>
</tr>
