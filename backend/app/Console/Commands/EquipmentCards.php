<?php

namespace App\Console\Commands;

use App\Models\Page;
use Illuminate\Console\Command;

/**
 * Turns the plain equipment list on the "Our Equipment" page into picture cards (one card per machine, with the
 * quantity on the picture). Safe to run again: it replaces its own blocks. The pictures live in
 * storage/app/public/pilestone/images/equipment/ (copy that folder to the server too).
 */
class EquipmentCards extends Command
{
    protected $signature = 'pages:equipment-cards {--dry-run : show what would change, save nothing}';

    protected $description = 'Replace the equipment list on the Our Equipment page by picture cards';

    private const FOLDER = 'pilestone/images/equipment/';

    /** title, small label, text, picture file */
    private const CARDS = [
        ['Sunward HSPD', '500 ton', '500 ton capacity — Hydraulic Static Pile Driving Machine.', 'sunward-hspd'],
        ['Zovi HSPD', '460 ton', '460 ton capacity — Hydraulic Static Pile Driving Machine.', 'zovi-hspd'],
        ['MS tripod', '24 sets', 'MS tripod, 8 in × 47 ft, with accessories.', 'ms-tripod'],
        ['Friction winch', '17 sets', 'Single-drum friction mechanical winch, electric / engine driven.', 'friction-winch'],
        ['3-cylinder diesel engine', '30 sets', 'Three-cylinder internal-combustion diesel engine.', 'diesel-engine-3cyl'],
        ['2-cylinder diesel engine', '16 nos', 'Two-cylinder internal-combustion diesel engine.', 'diesel-engine-2cyl'],
        ['1-cylinder diesel engine', '13 nos', 'Single-cylinder internal-combustion diesel engine.', 'diesel-engine-1cyl'],
        ['Mud circulation pump', '45 nos', 'High-pressure mud circulation pump.', 'mud-pump'],
        ['Pile-driving derrick', '8 nos', 'Derrick for driving pre-cast pile.', 'pile-derrick'],
        ['Drop hammer', '8 nos', 'Drop hammer, assorted weights.', 'drop-hammer'],
        ['Water-jetting pump', '7 nos', 'High-pressure water-jetting pump for pre-cast pile.', 'water-jet-pump'],
        ['Diesel generator', '9 nos', 'Diesel-engine generator, assorted capacity.', 'generator'],
        ['Welding transformer', '15 nos', 'Electric welding transformer, assorted capacity.', 'welding-transformer'],
        ['Load-test jack', '9 nos', 'Hydraulic pile-load-test jack, up to 300 MT.', 'load-test-jack'],
        ['Cast-in-situ accessories', '24 sets', 'Cast-in-situ pile accessories: tremie, drill rods, funnel, bucket & hose.', 'pile-accessories'],
        ['Hydraulic machine', '2 sets', 'Hydraulic machine.', 'hydraulic-machine'],
        ['Dump truck', '5 pieces', 'Dump truck.', 'dump-truck'],
        ['Pick-up', '3 pieces', 'Pick-up.', 'pick-up'],
        ['Excavator', '2 pieces', 'Excavator (Sumitomo .5MM).', 'excavator'],
    ];

    public function handle(): int
    {
        $page = Page::where('slug', 'our-equipment')->first();
        if (! $page) {
            $this->error('The page "our-equipment" does not exist.');

            return self::FAILURE;
        }

        $cards = [
            'id' => 'equipment-cards',
            'type' => 'cards',
            'data' => [
                'columns' => 4,
                'items' => array_map(fn (array $c) => [
                    'title' => $c[0],
                    'badge' => $c[1],
                    'text' => '<p>'.htmlspecialchars($c[2], ENT_QUOTES, 'UTF-8', false).'</p>',
                    'image' => ['path' => self::FOLDER.$c[3].'.webp', 'alt' => $c[0], 'width' => 1000, 'height' => 750],
                ], self::CARDS),
            ],
        ];

        // keep the order of the page; the plain list (or an earlier run of this command) is replaced by the cards
        $blocks = [];
        $placed = false;
        foreach ($page->blocks ?? [] as $b) {
            $isList = ($b['type'] ?? '') === 'richtext' && str_contains($b['data']['text'] ?? '', '<li>');
            if ($isList || ($b['id'] ?? '') === 'equipment-cards') {
                if (! $placed) {
                    $blocks[] = $cards;
                    $placed = true;
                }

                continue;
            }
            if (($b['id'] ?? '') === 'equipment-credits') {
                continue; // an older run added a photo-credit paragraph: it is dropped
            }
            $blocks[] = $b;
        }
        if (! $placed) {
            $this->error('No list found on the page and no earlier cards: nothing to replace.');

            return self::FAILURE;
        }

        $this->info(count(self::CARDS).' cards, '.count($blocks).' blocks on the page.');
        if ($this->option('dry-run')) {
            $this->warn('Dry run: nothing saved.');

            return self::SUCCESS;
        }

        $page->blocks = $blocks;
        $page->save();
        $this->info('Saved.');

        return self::SUCCESS;
    }
}
