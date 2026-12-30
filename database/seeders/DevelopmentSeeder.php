<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Category;
use App\Models\Material;
use Illuminate\Database\Seeder;
use LogicException;

class DevelopmentSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new LogicException('The development catalogue must not be seeded outside local and testing environments.');
        }

        foreach ([
            'HO-SHJ' => 'Sharjah Head Office',
            'SHJ' => 'Sharjah',
            'AJM' => 'Ajman',
            'JRF' => 'Jurf',
            'AIN' => 'Al Ain',
            'AUH' => 'Abu Dhabi',
            'AQZ' => 'Al Quoz',
            'RSH' => 'Rashidiya',
        ] as $code => $name) {
            Branch::firstOrCreate(['code' => $code], ['name' => $name]);
        }

        $catalogue = [
            'Stationery' => [
                ['PEN-BLU', 'Blue Ballpoint Pen', 'Piece'],
                ['PEN-BLK', 'Black Ballpoint Pen', 'Piece'],
                ['PEN-RED', 'Red Ballpoint Pen', 'Piece'],
                ['PENCIL', 'Pencil', 'Piece'],
                ['ERASER', 'Eraser', 'Piece'],
                ['HIGHLIGHTER', 'Highlighter', 'Piece'],
                ['MARKER-PERM', 'Permanent Marker', 'Piece'],
                ['MARKER-WB', 'Whiteboard Marker', 'Piece'],
                ['NOTEBOOK', 'Notebook', 'Piece'],
                ['NOTES-STICKY', 'Sticky Notes', 'Pack'],
            ],
            'Printing Supplies' => [
                ['PAPER-A4', 'A4 Printing Paper', 'Ream'],
                ['PAPER-A3', 'A3 Printing Paper', 'Ream'],
                ['TONER', 'Printer Toner', 'Piece'],
                ['CARTRIDGE', 'Printer Cartridge', 'Piece'],
            ],
            'Filing and Documentation' => [
                ['BOX-FILE', 'Box File', 'Piece'],
                ['DOC-FOLDER', 'Document Folder', 'Piece'],
                ['ENVELOPE', 'Envelope', 'Piece'],
            ],
            'Office Accessories' => [
                ['STAPLER', 'Stapler', 'Piece'],
                ['STAPLES', 'Stapler Pins', 'Box'],
                ['PAPER-CLIPS', 'Paper Clips', 'Box'],
                ['BINDER-CLIPS', 'Binder Clips', 'Box'],
                ['CALCULATOR', 'Calculator', 'Piece'],
            ],
            'General Consumables' => [
                ['TISSUE', 'Tissue Box', 'Box'],
            ],
            'Cleaning Supplies' => [
                ['HAND-WASH', 'Hand Wash', 'Bottle'],
            ],
            'Other Materials' => [],
        ];

        foreach ($catalogue as $categoryName => $materials) {
            $category = Category::firstOrCreate(['name' => $categoryName]);

            foreach ($materials as $index => [$code, $name, $unit]) {
                Material::firstOrCreate(['code' => $code], [
                    'category_id' => $category->id,
                    'name' => $name,
                    'unit' => $unit,
                    'display_order' => $index + 1,
                ]);
            }
        }

        $this->call(CatalogueImageSeeder::class);
    }
}
