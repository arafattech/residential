<?php

namespace App\Console\Commands;

use App\Models\Icon;
use App\Models\Project;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * The amenity icons on the reference site are Vue render functions inside lazy JS chunks (nuxt-svgo).
 * This command finds the chunks, converts each render function back to a plain <svg> string,
 * and stores it in the `icons` table under the icon key used by the project data.
 */
class ShantaImportIcons extends Command
{
    protected $signature = 'shanta:import-icons';

    protected $description = 'Import amenity SVG icons used by project data';

    private const SITE = 'https://shantaholdings.com';

    private string $src = '';

    private int $pos = 0;

    public function handle(): int
    {
        $keys = $this->usedKeys();
        $this->info(count($keys).' icon keys used by projects');

        $html = Http::timeout(60)->get(self::SITE.'/projects/feroza')->body();
        preg_match_all('#/_nuxt/[A-Za-z0-9_.-]+\.js#', $html, $m);
        $registry = null;
        foreach (array_unique($m[0]) as $js) {
            $code = Http::timeout(60)->get(self::SITE.$js)->body();
            if (str_contains($code, '"SvgoGym"')) {
                $registry = $code;
                break;
            }
        }
        if (! $registry) {
            $this->error('Icon registry chunk not found.');

            return self::FAILURE;
        }

        preg_match_all('/([\w$]+)=[\w$]+\(\(\)=>[\w$]+\(\(\)=>import\("\.\/([^"]+\.js)"\)/', $registry, $defs, PREG_SET_ORDER);
        $varToChunk = [];
        foreach ($defs as $d) {
            $varToChunk[$d[1]] = $d[2];
        }
        preg_match_all('/\["Svgo(\w+)",([\w$]+)\]/', $registry, $comps, PREG_SET_ORDER);
        $components = [];
        foreach ($comps as $c) {
            if (isset($varToChunk[$c[2]])) {
                $components[$c[1]] = $varToChunk[$c[2]];
            }
        }
        $this->info(count($components).' icon components found');

        $norm = fn (string $s) => strtolower(preg_replace('/[^A-Za-z0-9]/', '', preg_replace('/\.svg$/i', '', str_replace('custom-', '', $s))));
        $byNorm = [];
        foreach ($components as $name => $chunk) {
            $byNorm[$norm($name)] = [$name, $chunk];
        }

        $ok = 0;
        $missing = [];
        foreach ($keys as $key) {
            $n = $norm($key);
            $hit = $byNorm[$n] ?? null;
            if (! $hit) {
                foreach ($byNorm as $cn => $v) {
                    if (strlen($cn) > 8 && str_ends_with($n, $cn)) {
                        $hit = $v;
                        break;
                    }
                }
            }
            if (! $hit) {
                $missing[] = $key;
                Icon::updateOrCreate(['key' => $key], ['label' => $this->label($key)]);

                continue;
            }
            $svg = $this->chunkToSvg(Http::timeout(60)->get(self::SITE.'/_nuxt/'.$hit[1])->body());
            if (! $svg) {
                $missing[] = $key;
                Icon::updateOrCreate(['key' => $key], ['label' => $this->label($key)]);

                continue;
            }
            Icon::updateOrCreate(['key' => $key], ['label' => $this->label($key), 'svg' => $svg]);
            $ok++;
        }
        $this->info("Icons with SVG: $ok / ".count($keys));
        if ($missing) {
            $this->warn('No SVG for: '.implode(', ', $missing));
        }

        return self::SUCCESS;
    }

    private function label(string $key): string
    {
        return Str::title(str_replace(['custom-', '-', '_', '.svg'], ['', ' ', ' ', ''], $key));
    }

    private function usedKeys(): array
    {
        $keys = [];
        $walk = function ($v) use (&$walk, &$keys) {
            if (is_array($v)) {
                foreach ($v as $k => $x) {
                    if ($k === 'icon' && is_string($x) && $x !== '') {
                        $keys[$x] = $x;
                    } else {
                        $walk($x);
                    }
                }
            }
        };
        Project::query()->select('id', 'sections')->each(fn ($p) => $walk($p->sections));

        return array_values($keys);
    }

    // ---------------------------------------------------- tiny JS value parser

    private function chunkToSvg(string $code): ?string
    {
        if (! preg_match('/const \w+=(\{xmlns:[^}]*\})/', $code, $m)) {
            return null;
        }
        $this->src = $m[1];
        $this->pos = 0;
        $attrs = $this->value();

        if (! preg_match('/\[\.\.\.\w+\[0\]\|\|\(\w+\[0\]=(\[)/', $code, $mm, PREG_OFFSET_CAPTURE)) {
            return null;
        }
        $start = $mm[1][1];
        $this->src = $code;
        $this->pos = $start;
        try {
            $children = $this->value();
        } catch (\Throwable $e) {
            return null;
        }
        if (! is_array($children)) {
            return null;
        }
        $inner = '';
        foreach ($children as $c) {
            $inner .= $this->toXml($c);
        }

        return '<svg'.$this->attrString($attrs).'>'.$inner.'</svg>';
    }

    private function attrString($props): string
    {
        if (! is_array($props)) {
            return '';
        }
        $s = '';
        foreach ($props as $k => $v) {
            if ($v === null || is_array($v)) {
                continue;
            }
            $s .= ' '.$k.'="'.htmlspecialchars((string) $v, ENT_QUOTES).'"';
        }

        return $s;
    }

    private function toXml($node): string
    {
        if (! is_array($node) || ! isset($node['__el'])) {
            return '';
        }
        $kids = '';
        foreach (($node['children'] ?? []) as $c) {
            $kids .= $this->toXml($c);
        }
        $tag = $node['__el'];

        return "<$tag".$this->attrString($node['props'] ?? null).($kids === '' ? '/>' : ">$kids</$tag>");
    }

    private function ws(): void
    {
        while ($this->pos < strlen($this->src) && ctype_space($this->src[$this->pos])) {
            $this->pos++;
        }
    }

    private function value()
    {
        $this->ws();
        $c = $this->src[$this->pos];
        if ($c === '"' || $c === "'") {
            return $this->string();
        }
        if ($c === '{') {
            return $this->object();
        }
        if ($c === '[') {
            return $this->arrayLit();
        }
        if ($c === '-' || ctype_digit($c)) {
            preg_match('/\G-?\d+(\.\d+)?/', $this->src, $m, 0, $this->pos);
            $this->pos += strlen($m[0]);

            return $m[0] + 0;
        }
        // identifier or call
        preg_match('/\G[A-Za-z_$][\w$]*/', $this->src, $m, 0, $this->pos);
        $id = $m[0];
        $this->pos += strlen($id);
        if (($this->src[$this->pos] ?? '') === '(') {
            $this->pos++;
            $args = [];
            while (true) {
                $this->ws();
                if ($this->src[$this->pos] === ')') {
                    $this->pos++;
                    break;
                }
                $args[] = $this->value();
                $this->ws();
                if ($this->src[$this->pos] === ',') {
                    $this->pos++;
                }
            }
            if (isset($args[0]) && is_string($args[0])) {
                return ['__el' => $args[0], 'props' => $args[1] ?? null, 'children' => is_array($args[2] ?? null) ? $args[2] : []];
            }

            return null;
        }

        return match ($id) {
            'true' => true, 'false' => false, default => null,
        };
    }

    private function string(): string
    {
        $q = $this->src[$this->pos++];
        $out = '';
        while ($this->src[$this->pos] !== $q) {
            if ($this->src[$this->pos] === '\\') {
                $this->pos++;
                $e = $this->src[$this->pos];
                $out .= match ($e) {'n' => "\n", 't' => "\t", default => $e};
            } else {
                $out .= $this->src[$this->pos];
            }
            $this->pos++;
        }
        $this->pos++;

        return $out;
    }

    private function object(): array
    {
        $this->pos++; // {
        $o = [];
        while (true) {
            $this->ws();
            if ($this->src[$this->pos] === '}') {
                $this->pos++;
                break;
            }
            if ($this->src[$this->pos] === '"') {
                $k = $this->string();
            } else {
                preg_match('/\G[A-Za-z_$][\w$-]*/', $this->src, $m, 0, $this->pos);
                $k = $m[0];
                $this->pos += strlen($k);
            }
            $this->ws();
            $this->pos++; // :
            $o[$k] = $this->value();
            $this->ws();
            if ($this->src[$this->pos] === ',') {
                $this->pos++;
            }
        }

        return $o;
    }

    private function arrayLit(): array
    {
        $this->pos++; // [
        $a = [];
        while (true) {
            $this->ws();
            if ($this->src[$this->pos] === ']') {
                $this->pos++;
                break;
            }
            $a[] = $this->value();
            $this->ws();
            if ($this->src[$this->pos] === ',') {
                $this->pos++;
            }
        }

        return $a;
    }
}
