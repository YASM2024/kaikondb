<?php

declare(strict_types=1);

namespace App\Support;

use Dom\Element;
use Dom\HTMLDocument;
use Dom\Node;
use Dom\Text;
use Illuminate\Support\HtmlString;

/** HTML is permitted only for expanded page bodies, never for plain text fields. */
final class ExpandedPageHtml
{
    private const ELEMENTS = [
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'br', 'hr', 'div', 'span',
        'strong', 'em', 'b', 'i', 'u', 's', 'small', 'sub', 'sup', 'mark',
        'ul', 'ol', 'li', 'dl', 'dt', 'dd', 'blockquote', 'pre', 'code',
        'table', 'caption', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td',
        'a', 'img', 'figure', 'figcaption', 'ruby', 'rt', 'rp', 'nav', 'button',
    ];

    private static function allowedClasses(): array
    {
        static $classes = null;
        if ($classes === null) {
            // Both themes use this Bootstrap stylesheet. Read selectors only, once per request.
            $css = file_get_contents(resource_path('static/themes/default/css/bootstrap.min.css'));
            $css = preg_replace('~/\*.*?\*/~s', '', $css);
            preg_match_all('/[^{}]+(?=\{)/', $css, $selectors);
            preg_match_all('/\.([a-zA-Z_][\w-]*)/', implode(' ', $selectors[0]), $names);
            // Keep legacy formatting from ExpandedPageSeeder.
            $classes = array_fill_keys([...$names[1], 'text-left', 'ssj'], true);
        }

        return $classes;
    }

    private const DROP_CONTENT = [
        'script', 'style', 'template', 'noscript', 'iframe', 'object', 'embed',
        'form', 'input', 'textarea', 'select', 'title', 'xmp', 'plaintext',
    ];

    public static function render(?string $source): HtmlString
    {
        $document = HTMLDocument::createFromString(
            '<!doctype html><html><body>'.$source.'</body></html>',
            LIBXML_NOERROR,
            'UTF-8'
        );

        $css = new ExpandedPageCss();
        $rules = '';
        $ids = [];
        foreach ($document->body->querySelectorAll('style, [id]') as $element) {
            for ($parent = $element; $parent !== $document->body; $parent = $parent->parentElement) {
                if ($parent->namespaceURI !== 'http://www.w3.org/1999/xhtml'
                    || ($parent !== $element && in_array($parent->localName, self::DROP_CONTENT, true))) {
                    continue 2;
                }
            }
            if ($element->localName === 'style') {
                $rules .= $css->stylesheet($element->textContent);
            } elseif (in_array($element->localName, self::ELEMENTS, true)
                && preg_match('/^[a-zA-Z_][a-zA-Z0-9_-]{0,79}$/D', $element->id)) {
                $ids[$element->id] = 'expanded-'.$element->id;
            }
        }

        $style = $rules === '' ? '' : '<style>'.$rules.'</style>';

        return new HtmlString($style.self::children($document->body, $css, $ids));
    }

    private static function children(Node $parent, ExpandedPageCss $css, array $ids): string
    {
        $result = '';
        foreach ($parent->childNodes as $node) {
            if ($node instanceof Text) {
                $result .= e($node->data);
                continue;
            }
            if (! $node instanceof Element || $node->namespaceURI !== 'http://www.w3.org/1999/xhtml') {
                continue;
            }

            $tag = $node->localName;
            if (in_array($tag, self::DROP_CONTENT, true)) {
                continue;
            }
            if (! in_array($tag, self::ELEMENTS, true)) {
                $result .= self::children($node, $css, $ids);
                continue;
            }
            $attrs = self::attributes($node, $css, $ids);
            if ($tag === 'img' && ! isset($attrs['src'])) {
                $result .= e($attrs['alt'] ?? '');
                continue;
            }

            $result .= '<'.$tag;
            foreach ($attrs as $key => $value) {
                $result .= ' '.$key.'="'.e($value).'"';
            }
            $result .= '>';
            if (! in_array($tag, ['img', 'br', 'hr'], true)) {
                $result .= self::children($node, $css, $ids).'</'.$tag.'>';
            }
        }

        return $result;
    }

    private static function attributes(Element $element, ExpandedPageCss $css, array $ids): array
    {
        $names = match ($element->localName) {
            'a' => ['href', 'title'],
            'img' => ['src', 'alt', 'title', 'width', 'height'],
            'td', 'th' => ['colspan', 'rowspan'],
            default => [],
        };

        $attrs = [];
        // Keep complementary mobile and desktop layouts from appearing together.
        $tokens = iterator_to_array($element->classList);
        $allowed = self::allowedClasses();
        $classes = array_filter($tokens, static fn (string $class): bool => isset($allowed[$class]));
        if ($classes !== []) {
            $attrs['class'] = implode(' ', $classes);
        }
        $custom = array_intersect($tokens, array_keys($css->classes));
        if ($custom !== []) {
            $attrs['data-expanded-class'] = implode(' ', $custom);
        }
        if (isset($ids[$element->id])) {
            $attrs['id'] = $ids[$element->id];
        }
        $style = ExpandedPageCss::declarations($element->getAttribute('style') ?? '');
        if ($style !== '') {
            $attrs['style'] = $style;
        }
        foreach ($names as $name) {
            $value = $element->getAttribute($name);
            if ($value === null) {
                continue;
            }
            $allowed = match ($name) {
                'src', 'href' => self::allowedUrl($value, $name === 'href'),
                'width', 'height', 'colspan', 'rowspan' => preg_match('/^[1-9][0-9]{0,3}\z/', $value),
                default => true,
            };
            if ($allowed) {
                if ($name === 'href' && str_starts_with($value, '#') && isset($ids[substr($value, 1)])) {
                    $value = '#'.$ids[substr($value, 1)];
                }
                $attrs[$name] = $value;
            }
        }

        self::addControls($element, $ids, $attrs);

        return $attrs;
    }

    private static function addControls(Element $element, array $ids, array &$attrs): void
    {
        if ($element->localName === 'button') {
            $attrs['type'] = 'button';
            if ($element->hasAttribute('disabled')) {
                $attrs['disabled'] = 'disabled';
            }
        }
        $role = $element->getAttribute('role');
        if (in_array($role, ['tablist', 'tab', 'tabpanel', 'button', 'presentation', 'region'], true)) {
            $attrs['role'] = $role;
        }
        foreach (['aria-selected', 'aria-expanded', 'aria-disabled'] as $name) {
            $value = $element->getAttribute($name);
            if (in_array($value, ['true', 'false'], true)) {
                $attrs[$name] = $value;
            }
        }
        foreach (['aria-controls', 'aria-labelledby'] as $name) {
            $id = $element->getAttribute($name);
            if ($id !== null && isset($ids[$id])) {
                $attrs[$name] = $ids[$id];
            }
        }

        // Bootstrap resolves selectors globally. Only emit references to IDs in this body.
        $parent = $element->getAttribute('data-bs-parent') ?? $element->getAttribute('data-parent') ?? '';
        if (str_starts_with($parent, '#') && isset($ids[substr($parent, 1)])) {
            $attrs['data-bs-parent'] = '#'.$ids[substr($parent, 1)];
        }
        $toggle = $element->getAttribute('data-bs-toggle') ?? $element->getAttribute('data-toggle');
        $target = $element->getAttribute('data-bs-target') ?? $element->getAttribute('data-target')
            ?? $element->getAttribute('href') ?? '';
        if (in_array($toggle, ['tab', 'pill', 'list', 'collapse'], true)
            && str_starts_with($target, '#') && isset($ids[substr($target, 1)])) {
            $attrs['data-bs-toggle'] = $toggle;
            $attrs['data-bs-target'] = '#'.$ids[substr($target, 1)];
        }
    }

    private static function allowedUrl(string $url, bool $link): bool
    {
        if ($url === '' || preg_match('/[\x00-\x20\x7f\\\\]/', $url) || str_starts_with($url, '//')) {
            return false;
        }
        if (! preg_match('~^[^/?#]*:~', $url)) {
            return true;
        }
        if ($link && str_starts_with($url, 'mailto:')) {
            return filter_var(substr($url, 7), FILTER_VALIDATE_EMAIL) !== false;
        }

        return preg_match('~^https?://~i', $url) && filter_var($url, FILTER_VALIDATE_URL) !== false;
    }
}
