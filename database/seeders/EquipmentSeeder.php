<?php

namespace Database\Seeders;

use App\Models\Equipment;
use App\Models\EquipmentCategory;
use Illuminate\Database\Seeder;
use RuntimeException;

class EquipmentSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            'printer' => [
                ['HP', 'LaserJet Pro M404'],
                ['Canon', 'i-SENSYS LBP243dw'],
                ['Epson', 'EcoTank L3250'],
            ],
            'cellphone' => [
                ['Samsung', 'Galaxy A55'],
                ['Apple', 'iPhone 14'],
                ['Motorola', 'Moto G84'],
            ],
            'sim' => [
                ['Claro', 'SIM 4G'],
                ['Movistar', 'SIM 4G'],
                ['Entel', 'SIM 4G'],
            ],
            'laptop' => [
                ['Dell', 'Latitude 5440'],
                ['Lenovo', 'ThinkPad E14'],
                ['HP', 'ProBook 450'],
            ],
            'desktop_pc' => [
                ['Dell', 'OptiPlex 7010'],
                ['Lenovo', 'ThinkCentre M70s'],
                ['HP', 'ProDesk 400 G9'],
            ],
            'keyboard' => [
                ['Logitech', 'K120'],
                ['Dell', 'KB216'],
                ['Microsoft', 'Wired Keyboard 600'],
            ],
            'headphones' => [
                ['Jabra', 'Evolve 20'],
                ['Logitech', 'H390'],
                ['Sony', 'MDR-ZX110'],
            ],
            'mouse' => [
                ['Logitech', 'M185'],
                ['Dell', 'MS116'],
                ['Microsoft', 'Basic Optical Mouse'],
            ],
            'accessory' => [
                ['TP-Link', 'USB Wi-Fi Adapter'],
                ['Anker', 'USB-C Hub'],
                ['APC', 'Surge Protector'],
            ],
        ];

        $states = ['available', 'available', 'available', 'in_maintenance', 'retired', 'lost'];
        $conditions = ['new', 'good', 'good', 'fair', 'poor', 'damaged'];
        $baseCosts = [
            'printer' => 180,
            'cellphone' => 250,
            'sim' => 5,
            'laptop' => 700,
            'desktop_pc' => 600,
            'keyboard' => 15,
            'headphones' => 35,
            'mouse' => 12,
            'accessory' => 25,
        ];

        $categories = EquipmentCategory::query()
            ->where('active', true)
            ->orderBy('id')
            ->get();

        if ($categories->isEmpty()) {
            throw new RuntimeException('Primero debes crear al menos una categoría activa.');
        }

        $categoryCount = $categories->count();

        foreach (range(1, 666) as $number) {
            $category = $categories[($number - 1) % $categoryCount];
            $categoryCode = (string) $category->getAttribute('code');
            $categoryName = (string) $category->getAttribute('name');
            $variants = $products[$categoryCode] ?? [['Genérico', $categoryName]];
            $variant = $variants[intdiv($number - 1, $categoryCount) % \count($variants)];
            $purchaseDate = now()->subDays(90 + $number * 15);

            $equipment = Equipment::withTrashed()->updateOrCreate(
                ['asset_tag' => \sprintf('DEMO-EQ-%03d', $number)],
                [
                    'category_id' => $category->getKey(),
                    'serial_number' => \sprintf('DEMO-SN-%03d', $number),
                    'brand' => $variant[0],
                    'model' => $variant[1],
                    'purchase_date' => $purchaseDate->toDateString(),
                    'purchase_cost' => ($baseCosts[$categoryCode] ?? 50) + $number * 3.25,
                    'warranty_until' => $purchaseDate->copy()->addYears(2)->toDateString(),
                    'lifecycle_state' => $states[($number - 1) % \count($states)],
                    'physical_condition' => $conditions[($number - 1) % \count($conditions)],
                    'notes' => 'Registro de ejemplo para pruebas.',
                ]
            );

            if ($equipment->trashed()) {
                $equipment->restore();
            }
        }
    }
}
