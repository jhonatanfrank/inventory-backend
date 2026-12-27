<?php

namespace Database\Seeders;

use App\Models\Equipment;
use App\Models\EquipmentCategory;
use App\Services\Equipment\EquipmentAssetTagGenerator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

class EquipmentSeeder extends Seeder
{
    public function run(EquipmentAssetTagGenerator $assetTagGenerator): void
    {
        $products = [
            'impresoras' => [
                ['HP', 'LaserJet Pro M404'],
                ['Canon', 'i-SENSYS LBP243dw'],
                ['Epson', 'EcoTank L3250'],
            ],
            'celulares' => [
                ['Samsung', 'Galaxy A55'],
                ['Apple', 'iPhone 14'],
                ['Motorola', 'Moto G84'],
            ],
            'sim_cards' => [
                ['Claro', 'SIM 4G'],
                ['Movistar', 'SIM 4G'],
                ['Entel', 'SIM 4G'],
            ],
            'laptops' => [
                ['Dell', 'Latitude 5440'],
                ['Lenovo', 'ThinkPad E14'],
                ['HP', 'ProBook 450'],
            ],
            'computadoras_de_escritorio' => [
                ['Dell', 'OptiPlex 7010'],
                ['Lenovo', 'ThinkCentre M70s'],
                ['HP', 'ProDesk 400 G9'],
            ],
            'teclados' => [
                ['Logitech', 'K120'],
                ['Dell', 'KB216'],
                ['Microsoft', 'Wired Keyboard 600'],
            ],
            'audifonos' => [
                ['Jabra', 'Evolve 20'],
                ['Logitech', 'H390'],
                ['Sony', 'MDR-ZX110'],
            ],
            'mouse' => [
                ['Logitech', 'M185'],
                ['Dell', 'MS116'],
                ['Microsoft', 'Basic Optical Mouse'],
            ],
            'otros_accesorios' => [
                ['TP-Link', 'USB Wi-Fi Adapter'],
                ['Anker', 'USB-C Hub'],
                ['APC', 'Surge Protector'],
            ],
        ];

        $states = ['available', 'available', 'available', 'in_maintenance', 'retired', 'lost'];
        $conditions = ['new', 'good', 'good', 'fair', 'poor', 'damaged'];
        $baseCosts = [
            'impresoras' => 180,
            'celulares' => 250,
            'sim_cards' => 5,
            'laptops' => 700,
            'computadoras_de_escritorio' => 600,
            'teclados' => 15,
            'audifonos' => 35,
            'mouse' => 12,
            'otros_accesorios' => 25,
        ];

        $categories = EquipmentCategory::query()
            ->where('active', true)
            ->orderBy('id')
            ->get();

        if ($categories->isEmpty()) {
            throw new RuntimeException('Primero debes crear al menos una categoría activa.');
        }

        $categoryCount = $categories->count();

        foreach (range(1, 15) as $number) {
            $category = $categories[($number - 1) % $categoryCount];
            $categoryName = (string) $category->getAttribute('name');
            $categoryKey = Str::slug($categoryName, '_');
            $variants = $products[$categoryKey] ?? [['Genérico', $categoryName]];
            $variant = $variants[intdiv($number - 1, $categoryCount) % \count($variants)];
            $purchaseDate = now()->subDays(90 + $number * 15);
            $serialNumber = \sprintf('DEMO-SN-%03d', $number);
            $equipment = Equipment::withTrashed()->firstOrNew([
                'serial_number' => $serialNumber,
            ]);
            $assetTag = $equipment->exists
                && str_starts_with((string) $equipment->getAttribute('asset_tag'), $category->code.'-')
                ? $equipment->getAttribute('asset_tag')
                : $assetTagGenerator->generate($category);

            $equipment->fill([
                'asset_tag' => $assetTag,
                'category_id' => $category->getKey(),
                'serial_number' => $serialNumber,
                'brand' => $variant[0],
                'model' => $variant[1],
                'purchase_date' => $purchaseDate->toDateString(),
                'purchase_cost' => ($baseCosts[$categoryKey] ?? 50) + $number * 3.25,
                'warranty_until' => $purchaseDate->copy()->addYears(2)->toDateString(),
                'lifecycle_state' => $states[($number - 1) % \count($states)],
                'physical_condition' => $conditions[($number - 1) % \count($conditions)],
                'notes' => 'Registro de ejemplo para pruebas.',
            ]);
            $equipment->save();

            if ($equipment->trashed()) {
                $equipment->restore();
            }
        }
    }
}
