<?php

declare(strict_types=1);

namespace App\Support;

/** Rebuild only layout rules. Never copy an unparsed selector or declaration. */
final class ExpandedPageCss
{
    private const VALUES = [
        'display' => 'none|block|inline|inline-block|flex|inline-flex|grid|inline-grid|table|table-row|table-cell',
        'visibility' => 'hidden|visible',
        'flex-direction' => 'row|column|row-reverse|column-reverse',
        'flex-wrap' => 'wrap|nowrap|wrap-reverse',
        'justify-content' => 'start|end|center|flex-start|flex-end|space-between|space-around|space-evenly',
        'align-items' => 'start|end|center|flex-start|flex-end|stretch|baseline',
        'text-align' => 'left|right|center|justify|start|end',
        'object-fit' => 'contain|cover|fill|none|scale-down',
        'order' => '-?[0-9]{1,3}',
    ];

    public array $classes = [];

    public static function declarations(string $source): string
    {
        $result = [];
        foreach (explode(';', strtolower($source)) as $part) {
            if (! preg_match('/^\s*([a-z-]+)\s*:\s*([a-z0-9.%-]+)\s*(!\s*important)?\s*$/D', $part, $match)) {
                continue;
            }
            [, $property, $value] = $match;
            $pattern = self::VALUES[$property] ?? null;
            if (preg_match('/^(?:(?:min|max)-)?(?:width|height)$|^(?:gap|row-gap|column-gap)$/D', $property)) {
                $pattern = 'auto|0|[0-9]{1,4}(?:\.[0-9]{1,3})?(?:px|%|rem|em|vw|vh)';
            }
            if ($pattern !== null && preg_match('/^(?:'.$pattern.')$/D', $value)) {
                $result[] = $property.':'.$value.(isset($match[3]) ? '!important' : '');
            }
        }

        return implode(';', $result);
    }

    public function stylesheet(string $source): string
    {
        $source = preg_replace('~/\*.*?\*/~s', ' ', $source) ?? '';
        $result = '';
        $media = false;
        $offset = 0;
        while ($offset < strlen($source)) {
            if (! $media && preg_match('/\G\s*@media\s*(?:screen\s+and\s*)?\(\s*(min|max)-width\s*:\s*([0-9]{1,5}(?:\.[0-9]+)?(?:px|em|rem))\s*\)\s*\{/i', $source, $m, 0, $offset)) {
                $result .= '@media ('.$m[1].'-width:'.$m[2].'){';
                $media = true;
            } elseif ($media && preg_match('/\G\s*\}/', $source, $m, 0, $offset)) {
                $result .= '}';
                $media = false;
            } elseif (preg_match('/\G\s*([^{};]+)\{([^{}]*)\}/', $source, $m, 0, $offset)) {
                $declarations = self::declarations($m[2]);
                if ($declarations !== '') {
                    foreach (explode(',', $m[1]) as $selector) {
                        $selector = $this->selector(trim($selector));
                        if ($selector !== null) {
                            $result .= '[data-expanded-body] '.$selector.'{'.$declarations.'}';
                        }
                    }
                }
            } elseif (preg_match('/\G\s*[^{};]*;/', $source, $m, 0, $offset)) {
                // Skip standalone at-rules, including imports.
            } else {
                break;
            }
            $offset += strlen($m[0]);
        }

        return $result.($media ? '}' : '');
    }

    private function selector(string $selector): ?string
    {
        // Only simple type, class and ID selectors joined by whitespace or >.
        $parts = preg_split('/(\s*>\s*|\s+)/', $selector, -1, PREG_SPLIT_DELIM_CAPTURE);
        foreach ($parts as $index => $part) {
            if ($index % 2 === 1) {
                $parts[$index] = trim($part) === '>' ? '>' : ' ';
            } elseif (preg_match('/^([.#])([a-zA-Z_][a-zA-Z0-9_-]{0,79})$/D', $part, $m)) {
                if ($m[1] === '.') {
                    $this->classes[$m[2]] = true;
                    $parts[$index] = '[data-expanded-class~="'.$m[2].'"]';
                } else {
                    $parts[$index] = '#expanded-'.$m[2];
                }
            } elseif (! preg_match('/^[a-z][a-z0-9]*$/D', $part)) {
                return null;
            }
        }

        return implode('', $parts);
    }
}
