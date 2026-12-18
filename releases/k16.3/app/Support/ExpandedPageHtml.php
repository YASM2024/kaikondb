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
        'a', 'img', 'figure', 'figcaption', 'ruby', 'rt', 'rp',
    ];

    // Retain the formatting used by ExpandedPageSeeder.
    private const CLASSES = [
        'row', 'img-fluid', 'table', 'table-responsive',
        'container', 'py-2', 'text-left', 'bg-light', 'p-3', 'p-sm-5', 'mb-4', 'rounded',
        'pb-0', 'pb-sm-0', 'px-3', 'px-sm-5', 'ssj', 'mt-3', 'px-md-0', 'h5',
    ];

    private const DROP_CONTENT = [
        'script', 'style', 'template', 'noscript', 'iframe', 'object', 'embed',
        'form', 'button', 'input', 'textarea', 'select', 'title', 'xmp', 'plaintext',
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
        $classes = array_filter($tokens, static fn (string $class): bool =>
            in_array($class, self::CLASSES, true)
            || preg_match('/^(?:m[xytebs]?|p[xytebs]?|gap|g[xy]?)(?:-(?:sm|md|lg|xl|xxl))?-[0-5]$/D', $class)
            || preg_match('/^d-(?:(?:sm|md|lg|xl|xxl)-)?(?:none|block|inline|inline-block|flex|inline-flex|grid|table|table-row|table-cell)$/D', $class)
            || preg_match('/^col(?:-(?:sm|md|lg|xl|xxl))?(?:-(?:auto|[1-9]|1[0-2]))?$/D', $class)
        );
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

        return $attrs;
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
