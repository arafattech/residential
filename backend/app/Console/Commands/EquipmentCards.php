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

    /** Pictures that are not our own: card title => [author, licence, page of the picture]. */
    private const CREDITS = [
        'Zovi HSPD' => ['AlfvanBeem', 'CC0', 'https://commons.wikimedia.org/wiki/File:Caterpillar_385C_L_with_Junttan_pile_driver_(owner_Cofra)_p1.JPG'],
        'MS tripod' => ['Fletcher', 'CC BY 4.0', 'https://commons.wikimedia.org/wiki/File:ABI_TM_13-16_SL_Pile_Driver,_June_2021.jpg'],
        'Friction winch' => ['Leo Miregalitheo', 'CC BY-SA 4.0', 'https://commons.wikimedia.org/wiki/File:Elektrische_Baustellenwinde_mit_Seilneigungsb%C3%BCgel,_Steuereinheit.jpg'],
        '3-cylinder diesel engine' => ['Norbert Schnitzler', 'CC BY-SA 2.0', 'https://commons.wikimedia.org/wiki/File:2010_09_27_Hannover_160032_(8600773420).jpg'],
        '2-cylinder diesel engine' => ['Wutsje', 'CC BY-SA 4.0', 'https://commons.wikimedia.org/wiki/File:20140913_Gemaal_Hamersweg_Peizermade_Dr_NL_(2).jpg'],
        '1-cylinder diesel engine' => ['Pulakhandams', 'CC BY-SA 4.0', 'https://commons.wikimedia.org/wiki/File:Diesel_Pump_water_supplier.jpg'],
        'Mud circulation pump' => ['Hammelmann Oelde', 'CC BY-SA 3.0', 'https://commons.wikimedia.org/wiki/File:High_pressure_pump_500_kW.jpg'],
        'Pile-driving derrick' => ['Zanched', 'CC BY-SA 3.0', 'https://commons.wikimedia.org/wiki/File:Berminghammer_B6505_Diesel_Impact_Hammer_Driving_30-in_Pipe_Piles.jpg'],
        'Drop hammer' => ['AlfvanBeem', 'CC0', 'https://commons.wikimedia.org/wiki/File:Caterpillar_385C_L_with_Junttan_pile_driver_(owner_Cofra)_p3.JPG'],
        'Water-jetting pump' => ['Hammelmann Oelde', 'CC BY-SA 3.0', 'https://commons.wikimedia.org/wiki/File:High_pressure_pump_250_kW.jpg'],
        'Diesel generator' => ['Andrey Butko', 'CC BY-SA 3.0', 'https://commons.wikimedia.org/wiki/File:2018-05-09._%D0%94%D0%B5%D0%BD%D1%8C_%D0%9F%D0%BE%D0%B1%D0%B5%D0%B4%D1%8B_%D0%B2_%D0%94%D0%BE%D0%BD%D0%B5%D1%86%D0%BA%D0%B5_f319.jpg'],
        'Welding transformer' => ['Just a Man', 'CC BY 4.0', 'https://commons.wikimedia.org/wiki/File:Soldadora_inverter_L%C3%BCsqtoff_Iron-100_(1).jpg'],
        'Load-test jack' => ['MHM55', 'CC BY-SA 4.0', 'https://commons.wikimedia.org/wiki/File:20160526-LancyPontRouge-18h40.jpg'],
        'Hydraulic machine' => ['Daniel Schwen', 'CC BY-SA 4.0', 'https://commons.wikimedia.org/wiki/File:Extrication_hydraulic_pump.jpg'],
        'Dump truck' => ['Globetrotter19', 'CC BY-SA 4.0', 'https://commons.wikimedia.org/wiki/File:M%C3%A1ty%C3%A1s_kir%C3%A1ly_Stra%C3%9Fe,_Volvo_FM_420,_2026_Szombathely.jpg'],
        'Pick-up' => ['Just a Man', 'CC BY 4.0', 'https://commons.wikimedia.org/w/index.php?curid=178760596'],
        'Excavator' => ['Judgefloro', 'CC0', 'https://commons.wikimedia.org/wiki/File:556Siena_Saint_Peter_Santo_Domingo_Quezon_City_24.jpg'],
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

        $credits = [];
        foreach (self::CREDITS as $title => [$by, $licence, $url]) {
            $credits[] = '<a href="'.$url.'" target="_blank" rel="noopener noreferrer">'.htmlspecialchars($title, ENT_QUOTES, 'UTF-8', false).'</a> — '.htmlspecialchars($by, ENT_QUOTES, 'UTF-8', false).', '.$licence;
        }
        $creditBlock = [
            'id' => 'equipment-credits',
            'type' => 'richtext',
            'data' => ['text' => '<p><small>Some pictures show machines of the same type, not our own units. Photos from Wikimedia Commons: '.implode('; ', $credits).'.</small></p>'],
        ];

        // keep the order of the page; the plain list (or an earlier run of this command) is replaced by the cards
        $blocks = [];
        $placed = false;
        foreach ($page->blocks ?? [] as $b) {
            $isList = ($b['type'] ?? '') === 'richtext' && str_contains($b['data']['text'] ?? '', '<li>') && ($b['id'] ?? '') !== 'equipment-credits';
            if ($isList || ($b['id'] ?? '') === 'equipment-cards') {
                if (! $placed) {
                    $blocks[] = $cards;
                    $placed = true;
                }

                continue;
            }
            if (($b['id'] ?? '') === 'equipment-credits') {
                continue;
            }
            $blocks[] = $b;
        }
        if (! $placed) {
            $this->error('No list found on the page and no earlier cards: nothing to replace.');

            return self::FAILURE;
        }
        $blocks[] = $creditBlock;

        $this->info(count(self::CARDS).' cards, '.count(self::CREDITS).' picture credits, '.count($blocks).' blocks on the page.');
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
