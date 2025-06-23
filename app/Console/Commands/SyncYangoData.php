<?php

namespace App\Console\Commands;

use App\Models\CompanyAccount;
use App\Models\CompanyAccountSettings;
use App\Models\TripData;
use App\Models\TripVendorCompany;
use App\Models\Vehicle;
use Carbon\Carbon;
use GuzzleHttp\Client;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class SyncYangoData extends Command
{
    /** @var string */
    protected $signature = 'sync:yango-trips {--hours=1 : Fenêtre temporelle (x dernières heures)}';

    /** @var string */
    protected $description = 'Synchronise les trajets Yango et alimente la table trip_data';

    /* ----------------------------------------------------------------- */
    /*  Paramètres globaux                                               */
    /* ----------------------------------------------------------------- */

    private const YANGO_LIMIT   = 500;   // nombre d’ordres par appel
    private string $apiEndpoint; // Config::YANGO_API_URL
    private const LOG_CHANNEL   = 'yango_trip'; // configurez-le dans logging.php

    /** @var Client */
    private Client $http;

    public function __construct()
    {
        parent::__construct();
        $this->http = new Client(['timeout' => 20]);
        $this->apiEndpoint = config('services.yango.api_url');
    }

    /* ----------------------------------------------------------------- */
    /*  Méthode principale                                               */
    /* ----------------------------------------------------------------- */

    public function handle(): int
    {
        $hours        = (int) $this->option('hours');
        $periodTo     = Carbon::now();
        $periodFrom   = Carbon::now()->subHours($hours);

        /* Log » console + fichier */
        $log = Log::channel(self::LOG_CHANNEL);

        $log->info('--- Lancement synchronisation Yango', [
            'from' => $periodFrom->toIso8601String(),
            'to'   => $periodTo->toIso8601String(),
        ]);

        /** @var Collection<int,CompanyAccount> $companies */
        $companies = CompanyAccount::query()->get();

        foreach ($companies as $company) {

            /** Récupération des paramètres Yango pour cette société */
            $settings = CompanyAccountSettings::query()
                ->where('company_account_id', $company->id)
                ->first();

            if (! $settings?->settings['yango_params'] ?? null) {
                // Yango non configuré → on ignore
                $log->info('Skip company (no Yango params)', [
                    'company_id' => $company->id,
                ]);
                continue;
            }

            $yango = $settings->settings['yango_params'];

            $orders = $this->fetchOrders(
                $yango['yango_api_key'],
                $yango['yango_client_id'],
                $yango['yango_partner_id'],
                $periodFrom,
                $periodTo
            );

            if ($orders->isEmpty()) {
                $log->info('No orders for company', ['company_id' => $company->id]);
                continue;
            }

            [$matched, $unmatched] = $this->processOrders($orders, $company);

            $log->info('Sync summary', [
                'company_id'   => $company->id,
                'saved_count'  => $matched->count(),
                'unknown_veh.' => $unmatched->values()->all(),
            ]);
        }

        return Command::SUCCESS;
    }

    /* ----------------------------------------------------------------- */
    /*  Récupération API Yango                                           */
    /* ----------------------------------------------------------------- */

    /**
     * @return Collection<int, array>
     */
    private function fetchOrders(
        string  $apiKey,
        string  $clientId,
        string  $partnerId,
        Carbon  $from,
        Carbon  $to
    ): Collection {
        $cursor     = null;
        $loop       = 0;
        $aggregated = collect();

        do {
            $body = [
                'limit'  => self::YANGO_LIMIT,
                'offset' => 0,
                'query'  => [
                    'park' => [
                        'id'      => $partnerId,
                        'order'   => [
                            'booked_at' => [
                                'from' => $from->toIso8601ZuluString(),
                                'to'   => $to->toIso8601ZuluString(),
                            ],
                        ],
                        'statuses' => ['complete'],
                    ],
                    'text' => 'string',
                ],
            ];

            if ($cursor) {
                $body['cursor'] = $cursor;
            }
            $response = $this->http->post($this->apiEndpoint, [
                'headers' => [
                    'X-API-Key'     => $apiKey,
                    'X-Client-ID'   => $clientId,
                    'Accept-Language' => 'en',
                ],
                'json' => $body,
            ])->getBody()->getContents();

            $data   = json_decode($response, true);
            $orders = collect($data['orders'] ?? []);
            $aggregated = $aggregated->concat($orders);

            $cursor = $data['cursor'] ?? null;
            $loop++;

            // garde-fou 5 000 requêtes / heure
            if ($loop >= 4_998) {
                break;
            }
        } while ($cursor);

        return $aggregated;
    }

    /* ----------------------------------------------------------------- */
    /*  Traitement & persistance                                         */
    /* ----------------------------------------------------------------- */

    /**
     * @param Collection<int,array> $orders
     * @return array{Collection<int,TripData>, Collection<int,string>} [matchés, plaques inconnues]
     */
    private function processOrders(Collection $orders, CompanyAccount $company): array
    {
        $vendor      = TripVendorCompany::query()->firstWhere('name', 'yango');
        $vehicles    = Vehicle::where('company_account_id', $company->id)->get();
        $matched     = collect();
        $unmatched   = collect();

        $already = TripData::pluck('external_id')->flip(); // O(1) lookup

        foreach ($orders as $order) {

            if ($already->has($order['id'])) {
                continue;                             // déjà importé
            }

            $plateYango = $this->normalize(
                $order['car']['license']['number']   ?? ''
            );
            $callSign   = $this->normalize(
                $order['car']['callsign']            ?? ''
            );

            /** @var null|Vehicle $vehicle */
            $vehicle = $vehicles->first(function (Vehicle $v) use ($plateYango, $callSign) {
                $plateDb   = $this->normalize($v->plate_number);
                $tempPlate = $this->normalize($v->temporary_plate_number);

                return in_array($plateYango, [$plateDb, $tempPlate], true)
                    || in_array($callSign,   [$plateDb, $tempPlate], true);
            });

            if (! $vehicle) {
                $unmatched->push($plateYango ?: $callSign ?: '[VIDE]');
                continue;
            }

            $trip = $this->mapTripData($order, $vehicle, $company, $vendor);
            $trip->save();
            $matched->push($trip);
        }

        return [$matched, $unmatched];
    }

    /* ----------------------------------------------------------------- */
    /*  Helpers                                                          */
    /* ----------------------------------------------------------------- */

    private function mapTripData(
        array $order,
        Vehicle $vehicle,
        CompanyAccount $company,
        ?TripVendorCompany $vendor
    ): TripData {
        $route     = $order['route_points'] ?? [];
        $endPoint  = end($route) ?: [];

        return new TripData([
            'external_id'   => $order['id'],
            'vehicle_id'    => $vehicle->id,
            'driver_name'   => $order['driver_profile']['name'] ?? '',
            'start_time'    => $order['booked_at'] ?? null,
            'end_time'      => $order['ended_at']  ?? null,
            'start_location'=> $order['address_from']['address'] ?? '',
            'end_location'  => $endPoint['address'] ?? '',
            'end_latitude'  => (float) ($endPoint['lat'] ?? 0),
            'end_longitude' => (float) ($endPoint['lon'] ?? 0),
            'distance'      => (float) ($order['mileage'] ?? 0),
            'cost'          => (float) ($order['price']   ?? 0),
            'payment_method'=> $order['payment_method'] ?? '',
            'status'        => $order['status'] ?? '',
            'booked_at'     => $order['booked_at'] ?? null,
            'created_at'    => $order['created_at'] ?? now(),
            'vendor_id'     => $vendor?->id,
            'company_account_id' => $company->id,
        ]);
    }

    private function normalize(?string $value): string
    {
        return Str::upper(preg_replace('/\s+/', '', $value ?? ''));
    }
}
