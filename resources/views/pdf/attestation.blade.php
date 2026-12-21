<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Attestation de catéchèse</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #1f2933; margin: 48px; }
        h1 { text-align: center; font-size: 26px; margin-bottom: 8px; }
        h2 { text-align: center; font-size: 16px; font-weight: normal; margin-top: 0; }
        .meta { margin-top: 36px; line-height: 1.7; font-size: 14px; }
        .footer { margin-top: 64px; font-size: 13px; }
        .stamp { margin-top: 48px; }
    </style>
</head>
<body>
    <h1>Attestation de catéchèse</h1>
    <h2>{{ $parishName }}</h2>

    <div class="meta">
        <p>Nous attestons que <strong>{{ $catechumenName }}</strong>,
            né(e) le {{ $birthDate }} à {{ $birthPlace }},
            a suivi et validé le <strong>niveau 5</strong> de catéchèse
            au cours de l'année <strong>{{ $yearName }}</strong>.</p>
        <p>Classe : {{ $className }} — Site : {{ $siteName }}</p>
        <p>Catéchiste : {{ $catechistName }}</p>
        <p>Numéro d'attestation : {{ $number }}</p>
        <p>Décision finale : Admis</p>
    </div>

    <div class="footer">
        <p>Fait pour servir et valoir ce que de droit.</p>
        <p>Date d'émission : {{ $issuedOn }}</p>
        <div class="stamp">
            <p>Le curé principal</p>
        </div>
    </div>
</body>
</html>
