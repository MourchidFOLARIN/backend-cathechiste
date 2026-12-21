<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Bulletin de catéchèse</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #1f2933; margin: 36px; font-size: 12px; }
        h1 { text-align: center; font-size: 22px; margin-bottom: 4px; }
        h2 { text-align: center; font-size: 14px; font-weight: normal; margin-top: 0; }
        h3 { font-size: 14px; margin-top: 22px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #cbd2d9; padding: 6px; text-align: left; }
        th { background: #f5f7fa; }
        .meta p { margin: 4px 0; }
    </style>
</head>
<body>
    <h1>Bulletin de catéchèse</h1>
    <h2>{{ $parishName }}</h2>

    <div class="meta">
        <p><strong>Catéchumène :</strong> {{ $bulletin['catechumen']['last_name'] ?? '' }} {{ $bulletin['catechumen']['first_names'] ?? '' }}</p>
        <p><strong>Année :</strong> {{ $bulletin['year']['name'] ?? '' }}</p>
        <p><strong>Classe :</strong> {{ $bulletin['class']['name'] ?? '' }} — {{ $bulletin['class']['site_name'] ?? '' }} — {{ $bulletin['class']['level_name'] ?? '' }}</p>
        <p><strong>Catéchiste :</strong> {{ $bulletin['class']['catechist_name'] ?? 'Non renseigné' }}</p>
        <p><strong>Moyenne :</strong> {{ $bulletin['weighted_average'] ?? '—' }} / 20
            (seuil {{ $bulletin['thresholds']['min_average'] ?? '—' }})</p>
        <p><strong>Assiduité :</strong> {{ $bulletin['attendance_rate'] ?? '—' }} %
            (seuil {{ $bulletin['thresholds']['min_attendance_rate'] ?? '—' }} %)</p>
        <p><strong>Décision finale :</strong> {{ $bulletin['decision_finale'] ?? $bulletin['decision_automatique'] ?? 'En attente' }}</p>
    </div>

    <h3>Notes et évaluations</h3>
    <table>
        <thead>
            <tr>
                <th>Évaluation</th>
                <th>Note</th>
                <th>Coefficient</th>
                <th>Statut</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($bulletin['grades'] ?? [] as $grade)
                <tr>
                    <td>{{ $grade['title'] ?? '' }}</td>
                    <td>{{ $grade['score'] ?? '—' }}</td>
                    <td>{{ $grade['coefficient'] ?? '' }}</td>
                    <td>{{ $grade['status'] ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="4">Aucune note enregistrée.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h3>Présences aux séances</h3>
    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Thème</th>
                <th>Statut</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($bulletin['attendances']['sessions'] ?? [] as $session)
                <tr>
                    <td>{{ $session['held_on'] ?? '' }}</td>
                    <td>{{ $session['theme'] ?? '' }}</td>
                    <td>{{ $session['status'] ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="3">Aucune séance.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h3>Présences aux messes</h3>
    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Libellé</th>
                <th>Statut</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($bulletin['attendances']['masses'] ?? [] as $mass)
                <tr>
                    <td>{{ $mass['held_on'] ?? '' }}</td>
                    <td>{{ $mass['label'] ?? '' }}</td>
                    <td>{{ $mass['status'] ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="3">Aucune messe.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
