<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\CompanyAccount;
use App\Models\Vehicle;
use App\Services\QRCodeService;

class RegenerateVehicleQrCodesCommand extends Command
{
    protected $signature = 'vehicles:regenerate-qrcodes {--companyaccount= : ID of a specific company (optional)}';
    protected $description = 'Regenerate QR codes for all vehicles of each company';

    public function handle(QRCodeService $qrCodeService)
    {
        $companyId = $this->option('companyaccount');
        $companies = $companyId
            ? CompanyAccount::where('id', $companyId)->get()
            : CompanyAccount::all();

        $total = 0;
        foreach ($companies as $company) {
            $this->info("Processing company: {$company->name} ({$company->id})");
            $vehicles = $company->vehicles()->get();
            foreach ($vehicles as $vehicle) {
                $qrPath = $qrCodeService->generateQrCode($vehicle->toArray());
                if ($qrPath) {
                    $vehicle->qr_code = $qrPath;
                    $vehicle->save();
                    $this->line("  [OK] Vehicle {$vehicle->id} ({$vehicle->plate_number}): $qrPath");
                    $total++;
                } else {
                    $this->error("  [FAIL] Vehicle {$vehicle->id} ({$vehicle->plate_number})");
                }
            }
        }
        $this->info("Done. QR codes regenerated for $total vehicles.");
        return 0;
    }
}