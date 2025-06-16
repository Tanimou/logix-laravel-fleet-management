<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Maatwebsite\Excel\Facades\Excel;
use App\Models\VehicleType;
use App\Models\VehicleBrand;
use App\Models\VehicleModel;
use App\Enums\VehicleCategoryEnum;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Enum;

class ImportVehicleMetadata extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'import:vehicle-metadata {filepath : The path to the CSV/Excel file} {--category= : The category to assign (VTC, Truck)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Imports vehicle types, brands, and models from a CSV/Excel file for a specific category.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $filepath = $this->argument('filepath');
        $categoryInput = $this->option('category');

        $validator = Validator::make(
            ['category' => $categoryInput],
            ['category' => ['required', new Enum(VehicleCategoryEnum::class)]]
        );

        if ($validator->fails()) {
            $availableCategories = array_map(fn($case) => $case->value, VehicleCategoryEnum::cases());
            $this->error('Invalid category provided. Available categories: ' . implode(', ', $availableCategories));
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }
            return 1;
        }

        $category = VehicleCategoryEnum::from($categoryInput);

        if (!file_exists($filepath)) {
            $this->error("File not found at path: {$filepath}");
            return 1;
        }

        $this->info("Starting import for category: {$category->value} from file: {$filepath}");

        // Define a simple import class for Maatwebsite/Excel
        $import = new class($category, $this) implements \Maatwebsite\Excel\Concerns\ToCollection, \Maatwebsite\Excel\Concerns\WithHeadingRow
        {
            private $category;
            private $command;
            public $importedCount = 0;
            public $skippedCount = 0;

            public function __construct(VehicleCategoryEnum $category, Command $command)
            {
                $this->category = $category;
                $this->command = $command;
            }

            public function collection(\Illuminate\Support\Collection $rows)
            {
                foreach ($rows as $row) {
                    $typeName = trim($row['typename'] ?? $row['type'] ?? null);
                    $brandName = trim($row['brandname'] ?? $row['brand'] ?? null);
                    $modelName = trim($row['modelname'] ?? $row['model'] ?? null);

                    if (empty($typeName) || empty($brandName) || empty($modelName)) {
                        $this->command->warn("Skipping row due to missing data: Type='{$typeName}', Brand='{$brandName}', Model='{$modelName}'");
                        $this->skippedCount++;
                        continue;
                    }

                    try {
                        // 1. Vehicle Type
                        $vehicleType = VehicleType::updateOrCreate(
                            ['name' => $typeName, 'category' => $this->category->value],
                            ['description' => $typeName] // Add description or other fields if available
                        );

                        // 2. Vehicle Brand
                        // Assuming type_id in vehiclebrand links to vehicletype.id
                        $vehicleBrand = VehicleBrand::updateOrCreate(
                            ['name' => $brandName, 'type_id' => $vehicleType->id, 'category' => $this->category->value],
                            ['description' => $brandName]
                        );

                        // 3. Vehicle Model
                        // Assuming brand_id in vehiclemodel links to vehiclebrand.id
                        // And type_id might also be present if it's a direct link (as per existing structure)
                        $vehicleModel = VehicleModel::updateOrCreate(
                            ['name' => $modelName, 'brand_id' => $vehicleBrand->id, 'type_id' => $vehicleType->id, 'category' => $this->category->value],
                            ['description' => $modelName]
                        );
                        $this->importedCount++;
                    } catch (\Exception $e) {
                        $this->command->error("Error processing row: Type='{$typeName}', Brand='{$brandName}', Model='{$modelName}'. Error: " . $e->getMessage());
                        $this->skippedCount++;
                    }
                }
            }
        };

        try {
            Excel::import($import, $filepath);
            $this->info("Import completed. Imported records: {$import->importedCount}, Skipped records: {$import->skippedCount}");
        } catch (\Exception $e) {
            $this->error("An error occurred during the import process: " . $e->getMessage());
            return 1;
        }

        return 0;
    }
}
