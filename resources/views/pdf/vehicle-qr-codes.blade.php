{{-- ---------------------------------------------------------------------------
 |  PDF – QR-Codes Véhicules
 |  Généré via dompdf (barryvdh/laravel-dompdf).
 |  Option requise dans le contrôleur : ->setOption('isRemoteEnabled', true)
 |--------------------------------------------------------------------------- --}}
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>QR-Codes Véhicules</title>

    <style>
        /* —— Mise en page —— */
        @page  { margin: 18mm 14mm; }
        body   { font-family: DejaVu Sans, sans-serif; font-size: 11pt; color:#222; }

        /* —— Carte —— */
        .card      { width:100%; text-align:center; margin-bottom:38mm; }
        .qr        { width:90mm; height:90mm; border:2px solid #000; object-fit:contain; }
        .title     { font-size:18pt; font-weight:700; margin:0 0 8mm 0; }
        .meta      { margin-top:6mm; line-height:1.4; }
        .strong    { font-weight:700; }

        /* Trois cartes par page */
        .page-break{ page-break-after:always; }
    </style>
</head>
<body>
@foreach($vehicles as $index => $vehicle)
    {{-- ---------- Construction du chemin ---------- --}}
    @php
        // Colonne qr_code peut contenir "AA772AM.png" ou "storage/AA772AM.png"
        $relativePath = Str::of($vehicle->qr_code)->startsWith('storage/')
                        ? $vehicle->qr_code               // déjà préfixé
                        : 'storage/' . ltrim($vehicle->qr_code, '/');

        $absolutePath = public_path($relativePath);        // …/public/storage/AA772AM.png
        $src          = 'file://' . $absolutePath;         // dompdf lit file://
    @endphp

    {{-- -------------------- Carte -------------------- --}}
    <div class="card">
        <p class="title">Code QR Véhicule</p>

        @if(is_file($absolutePath))
            <img src="{{ $src }}" alt="QR {{ $vehicle->plate_number }}" class="qr">
        @else
            <div class="qr" style="display:flex;align-items:center;justify-content:center;">
                <span>QR non trouvé</span>
            </div>
        @endif

        <p class="meta">
            Immat : <span class="strong">{{ $vehicle->plate_number }}</span><br>
            Temp : {{ $vehicle->temporary_plate_number ?? '—' }}<br>
            VIN : {{ $vehicle->vin_number }}<br>
            Propriétaire : {{ $vehicle->owner->name ?? '—' }}
        </p>
    </div>

    {{-- Saut de page après 3 cartes, sauf si dernière carte --}}
    @if(($index + 1) % 3 === 0 && !$loop->last)
        <div class="page-break"></div>
    @endif
@endforeach
</body>
</html>
