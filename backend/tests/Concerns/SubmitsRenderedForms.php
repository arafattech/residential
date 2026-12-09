<?php

namespace Tests\Concerns;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Testing\TestResponse;

/**
 * Posts the form of an admin edit page back to the server, the way a browser does: the values come out of the page's
 * own HTML (so a mismatch between a view and Schema shows up), not from the PHP definition of the fields.
 *
 *   $this->submitEditForm('pages', $page->id, fn (array $input) => ['title' => 'New'] + $input);
 */
trait SubmitsRenderedForms
{
    /**
     * @param  null|callable(array<string, mixed>): array<string, mixed>  $change  receives what the browser would post, returns what to post
     */
    protected function submitEditForm(string $slug, int|string $id, ?callable $change = null): TestResponse
    {
        // A failed save leaves the typed values in the session for the page it redirects to (a browser follows that
        // redirect at once). Start clean, so the form shows what is stored and not what an earlier attempt typed.
        $this->flushSession();
        $html = $this->get("/admin/{$slug}/{$id}/edit")->assertOk()->getContent();
        $input = $this->postedValuesOf($html);
        if ($change) {
            $input = $change($input);
        }

        return $this->put("/admin/{$slug}/{$id}", $input);
    }

    /**
     * Opens the "new record" page and posts its form: what the page shows as defaults is what gets saved.
     *
     * @param  null|callable(array<string, mixed>): array<string, mixed>  $change
     */
    protected function submitCreateForm(string $slug, ?callable $change = null): TestResponse
    {
        $this->flushSession();
        $html = $this->get("/admin/{$slug}/create")->assertOk()->getContent();
        $input = $this->postedValuesOf($html);
        if ($change) {
            $input = $change($input);
        }

        return $this->post("/admin/{$slug}", $input);
    }

    /** The values a browser would post for the form on this page: FormData rules, parts inside <template> left out. */
    protected function postedValuesOf(string $html): array
    {
        libxml_use_internal_errors(true);
        $dom = new DOMDocument;
        $dom->loadHTML('<?xml encoding="utf-8"?>'.$html);
        $xp = new DOMXPath($dom);
        $root = [];

        /** @var DOMElement $el */
        foreach ($xp->query('//form[@id="resource-form"]//*[self::input or self::select or self::textarea][@name][not(ancestor::template)]') as $el) {
            $name = $el->getAttribute('name');
            if (in_array($name, ['_token', '_method', '_form'], true) || $el->hasAttribute('disabled')) {
                continue;
            }
            $type = strtolower($el->getAttribute('type'));

            if ($el->nodeName === 'input') {
                if (in_array($type, ['file', 'submit', 'button', 'image', 'reset'], true)) {
                    continue;
                }
                if (in_array($type, ['checkbox', 'radio'], true) && ! $el->hasAttribute('checked')) {
                    continue;
                }
                $value = $el->hasAttribute('value') ? $el->getAttribute('value') : 'on';
            } elseif ($el->nodeName === 'textarea') {
                $value = preg_replace('/^\n/', '', $el->textContent); // a browser drops the first newline of a textarea
            } else {
                $value = null;
                $first = null;
                foreach ($xp->query('.//option', $el) as $option) {
                    $optionValue = $option->hasAttribute('value') ? $option->getAttribute('value') : $option->textContent;
                    $first ??= $optionValue;
                    if ($option->hasAttribute('selected')) {
                        $value = $optionValue;
                    }
                }
                $value ??= $first ?? '';
            }

            $this->setByPath($root, $this->pathOf($name), (string) $value);
        }

        return $root;
    }

    /** "blocks[i0][data][title]" => ['blocks', 'i0', 'data', 'title'] */
    private function pathOf(string $name): array
    {
        preg_match('/^([^\[]+)(.*)$/', $name, $m);
        preg_match_all('/\[([^\]]*)\]/', $m[2], $parts);

        return array_merge([$m[1]], $parts[1]);
    }

    private function setByPath(array &$container, array $path, string $value): void
    {
        $head = array_shift($path);
        if (! $path) {
            $head === '' ? $container[] = $value : $container[$head] = $value;

            return;
        }
        if ($head === '') {
            $container[] = [];
            $head = array_key_last($container);
        } elseif (! isset($container[$head]) || ! is_array($container[$head])) {
            $container[$head] = [];
        }
        $this->setByPath($container[$head], $path, $value);
    }
}
