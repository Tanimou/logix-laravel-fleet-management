<?php

namespace App\Exports;

use App\Models\Driver;
use App\Services\PasswordGenerator;
use App\Services\PhoneNumberService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

class DriversExport implements FromCollection, WithHeadings, WithStyles, WithCustomStartCell, WithColumnWidths
{
    public function collection()
    {
        set_time_limit(0);

        $user = Auth::user();
        $companyAccountId = $user->company_account_id;

        $query = Driver::where('company_account_id', $companyAccountId)
                       ->where('is_active', true);

        if (!$user->is_super_user) {
            $query->whereIn('id', $user->assigned_drivers ?? []);
        }

        $driverData = collect();

        $query->chunkById(150, function ($drivers) use (&$driverData) {
            foreach ($drivers as $driver) {
                $pwd = PasswordGenerator::generate();
                $driver->password_hash = Hash::make($pwd);
                $formattedPhone = PhoneNumberService::verifyAndFormatPhoneNumber($driver->phone_number, 'CI');
                $driver->username = $formattedPhone ?? $driver->username;
                $driver->save();

                $driverData->push([
                    'nom' => $driver->full_name,
                    'login' => $driver->username,
                    'mot_de_passe' => $pwd,
                ]);
            }
        });

        return $driverData;
    }

    public function headings(): array
    {
        return [
            'Nom',
            'Login',
            'Mot de Passe'
        ];
    }

    public function startCell(): string
    {
        return 'A1';
    }

    public function columnWidths(): array
    {
        return [
            'A' => 20,
            'B' => 20,
            'C' => 20,
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            // Style the header row
            1 => [
                'font' => [
                    'bold' => true,
                    'color' => ['argb' => 'FFFFFF'],
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['argb' => '366092'],
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                ],
            ],
        ];
    }
}
