<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Illuminate\Support\Str;
use Throwable;

class QRCodeService
{
    /**
     * Génère un QR-Code et l’enregistre via le disque Laravel.
     *
     * @param  array|string  $data      Données à encoder (sera json_encode si array)
     * @param  string|null   $filename  Nom de fichier sans extension (.png ajouté)
     * @param  string|null   $disk      Disque Laravel (default: 'public' ou 'gcs' selon .env)
     * @return string|null              Chemin ou URL du fichier – null si erreur
     */
    public function generateQrCode(array|string $data, ?string $filename = null, string $disk = "public"): ?string
    {
        $filename ??= $data["plate_number"]; // Utiliser le numéro de plaque ou un random
        $path       = "{$filename}.png";

        try {
            // 1) Génération de l'image en buffer
            $pngData = QrCode::format('png')
                ->errorCorrection('L')
                ->size(300)
                ->generate(is_array($data) ? json_encode($data) : (string) $data);

            // 2) Sauvegarde via le Storage Laravel
            Storage::disk($disk)->put($path, $pngData);

            // // 3) Retourner l’URL ou le chemin en fonction du disque
            // if ($disk === 'gcs') {
            //     // URL signée ou publique selon vos ACL
            //     return Storage::disk('gcs')->url($path);
            // }

            // disque local/public : renvoyer une URL accessible
            return $path;   // ex. /storage/qr-codes/abc.png
        } catch (Throwable $e) {
            report($e);
            return null;
        }
    }
}
