<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Illuminate\Support\Str;
use Throwable;
use Illuminate\Support\Facades\Log;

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

        // Ajoute id et plate_number dans le contenu QR si possible
        if (is_array($data)) {
            if (isset($data['id'])) {
            $qrcode_content['id'] = str_replace('"', "'", $data['id']);
            }
            if (isset($data['plate_number'])) {
            $qrcode_content['plate_number'] = $data['plate_number'];
            }
        } else {
            $qrcode_content = [
            'id' => null,
            'plate_number' => $filename,
            ];
        }
        try {
            // 1) Génération de l'image en buffer
            $pngData = QrCode::format('png')
                ->size(300)
                ->generate("{'id': '{$qrcode_content['id']}', 'plate_number': '{$qrcode_content['plate_number']}'}");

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
