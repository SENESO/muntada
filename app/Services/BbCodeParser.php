<?php

namespace App\Services;

use App\Models\Attachment;
use App\Models\User;

/**
 * Renders the forum markup into safe HTML. The parser is a strict whitelist:
 * anything that is not a known tag is escaped, URLs are scheme-checked, and
 * attachments are resolved against the content they belong to.
 */
class BbCodeParser
{
    protected const KNOWN_TAGS = ['b', 'i', 'h', 'u', 's', 'url', 'img', 'quote', 'code', 'spoiler', 'list', '*', 'color', 'size', 'mention', 'attach', 'plain'];

    protected const COLOR_WHITELIST = [
        'red', 'orange', 'yellow', 'green', 'blue', 'purple', 'pink', 'brown', 'black', 'gray', 'white',
    ];

    /** @var array<int, Attachment> */
    protected array $attachments = [];

    /**
     * @param  array<int, Attachment>  $attachments  attachments owned by the rendered content
     */
    public function render(string $text, array $attachments = []): string
    {
        $this->attachments = collect($attachments)->keyBy('id')->all();

        $root = $this->parse(str_replace(["\r\n", "\r"], "\n", $text));

        $html = $this->renderNodes($root);

        // A newline next to a block element is spacing the block already carries,
        // so it never becomes an empty line inside the message.
        $html = preg_replace('#(?:<br\s*/?>\s*)+(<blockquote)#i', '$1', $html);
        $html = preg_replace('#(</blockquote>)(?:\s*<br\s*/?>)+#i', '$1', $html);

        return $html;
    }

    public function toPlainText(string $text): string
    {
        $root = $this->parse($text);

        return trim($this->plainNodes($root));
    }

    protected function plainNodes(array $nodes): string
    {
        $out = '';
        foreach ($nodes as $node) {
            if ($node['type'] === 'text') {
                $out .= $node['value'];
            } elseif ($node['tag'] === 'quote' || $node['tag'] === 'spoiler') {
                continue;
            } else {
                $out .= $this->plainNodes($node['children']);
            }
        }

        return $out;
    }

    /**
     * Tokenizes the source into a node tree using an explicit stack.
     */
    protected function parse(string $text): array
    {
        $root = ['children' => []];
        $stack = [&$root];
        $length = strlen($text);
        $buffer = '';
        $i = 0;

        while ($i < $length) {
            if ($text[$i] === '[' && preg_match('/\G\[(\/)?([a-zA-Z*]+)(?:=("[^"]*"|[^\]\s]+))?\s*\]/A', $text, $m, 0, $i)) {
                $closing = $m[1] === '/';
                $tag = strtolower($m[2]);
                $attribute = isset($m[3]) ? trim($m[3], '"') : null;

                if (in_array($tag, self::KNOWN_TAGS, true)) {
                    if ($closing) {
                        $position = $this->findOpenTag($stack, $tag);
                        if ($position !== null) {
                            $this->flushText($stack, $buffer);
                            // Implicitly close any tags opened inside the target tag.
                            while (count($stack) - 1 > $position) {
                                $inner = array_pop($stack);
                                $stack[count($stack) - 1]['children'][] = $inner;
                            }
                            $closed = array_pop($stack);
                            $stack[count($stack) - 1]['children'][] = $closed;
                        } else {
                            $buffer .= $m[0];
                        }
                    } elseif ($tag === '*') {
                        $this->flushText($stack, $buffer);
                        // A new item closes the previous open item.
                        if (count($stack) > 1 && $stack[count($stack) - 1]['tag'] === '*') {
                            $previous = array_pop($stack);
                            $stack[count($stack) - 1]['children'][] = $previous;
                        }
                        $stack[] = ['type' => 'tag', 'tag' => '*', 'attribute' => null, 'children' => []];
                    } else {
                        $this->flushText($stack, $buffer);
                        $node = ['type' => 'tag', 'tag' => $tag, 'attribute' => $attribute, 'children' => []];
                        $stack[] = $node;
                    }
                    $i += strlen($m[0]);

                    continue;
                }
            }
            $buffer .= $text[$i];
            $i++;
        }
        $this->flushText($stack, $buffer);

        // Any tags still open are closed implicitly.
        while (count($stack) > 1) {
            $closed = array_pop($stack);
            $stack[count($stack) - 1]['children'][] = $closed;
        }

        return $root['children'];
    }

    protected function findOpenTag(array $stack, string $tag): ?int
    {
        for ($i = count($stack) - 1; $i >= 1; $i--) {
            if ($stack[$i]['tag'] === $tag) {
                return $i;
            }
        }

        return null;
    }

    protected function flushText(array &$stack, string &$buffer): void
    {
        if ($buffer !== '') {
            $stack[count($stack) - 1]['children'][] = ['type' => 'text', 'value' => $buffer];
            $buffer = '';
        }
    }

    protected function renderNodes(array $nodes, bool $escapeAll = false): string
    {
        $html = '';
        foreach ($nodes as $node) {
            if ($node['type'] === 'text') {
                $html .= $escapeAll ? e($node['value']) : $this->renderText($node['value']);

                continue;
            }
            $html .= $this->renderTag($node);
        }

        return $html;
    }

    protected function renderText(string $text): string
    {
        $escaped = e($text);
        $escaped = preg_replace_callback(
            '#(?<!["\'>=\]])(https?://[^\s<]+)#i',
            fn ($m) => '<a href="'.e($m[1]).'" rel="nofollow ugc" target="_blank">'.e($m[1]).'</a>',
            $escaped
        );

        return nl2br($escaped, false);
    }

    protected function renderTag(array $node): string
    {
        $inner = $this->renderNodes($node['children']);
        $rawInner = trim($this->plainNodes($node['children']));
        $attribute = $node['attribute'] ?? null;

        return match ($node['tag']) {
            'b' => '<strong>'.$inner.'</strong>',
            'h' => '<h2 class="pageBody-heading">'.$inner.'</h2>',
            'i' => '<em>'.$inner.'</em>',
            'u' => '<u>'.$inner.'</u>',
            's' => '<s>'.$inner.'</s>',
            'url' => $this->renderUrl($attribute, $inner, $rawInner),
            'img' => $this->renderImage($rawInner),
            'quote' => $this->renderQuote($attribute, $inner),
            'code' => '<pre class="bbCodeBlock bbCodeBlock--code"><code>'.e($rawInner).'</code></pre>',
            'plain' => e($rawInner),
            'spoiler' => '<details class="bbCodeBlock bbCodeBlock--spoiler"><summary>'.e($attribute ?: 'Spoiler').'</summary><div class="bbCodeSpoiler-content">'.$inner.'</div></details>',
            'list' => '<ul class="bbCodeList">'.$inner.'</ul>',
            '*' => '<li>'.$inner.'</li>',
            'color' => $this->renderColor($attribute, $inner),
            'size' => $this->renderSize($attribute, $inner),
            'mention' => $this->renderMention($rawInner),
            'attach' => $this->renderAttachment($attribute),
            default => e($rawInner),
        };
    }

    protected function renderUrl(?string $attribute, string $inner, string $rawInner): string
    {
        $href = $attribute ?: $rawInner;
        if (! $this->isSafeUrl($href)) {
            return e($rawInner);
        }

        return '<a href="'.e($href).'" rel="nofollow ugc" target="_blank">'.$inner.'</a>';
    }

    protected function renderImage(string $src): string
    {
        if (! $this->isSafeUrl($src) && ! str_starts_with($src, '/attachments/')) {
            return e($src);
        }

        return '<img src="'.e($src).'" class="bbImage" alt="'.e(basename($src)).'" loading="lazy">';
    }

    protected function renderQuote(?string $attribute, string $inner): string
    {
        $header = '';
        if ($attribute) {
            $author = $attribute;
            $postId = null;
            if (preg_match('/^"?([^",]+?)"?,\s*post:\s*(\d+)$/i', $attribute, $m)) {
                $author = $m[1];
                $postId = (int) $m[2];
            }
            $author = e($author);
            $header = '<div class="bbCodeQuote-title">'
                .($postId ? '<a href="'.e(url('/posts/'.$postId)).'">'.$author.' said:</a>' : $author.' said:')
                .'</div>';
        }

        $inner = preg_replace('/(?:\s|<br\s*\/?>)+$/i', '', $inner);

        return '<blockquote class="bbCodeBlock bbCodeBlock--quote">'.$header.'<div class="bbCodeQuote-content">'.$inner.'</div></blockquote>';
    }

    protected function renderColor(?string $attribute, string $inner): string
    {
        $color = strtolower((string) $attribute);
        if (! in_array($color, self::COLOR_WHITELIST, true) && ! preg_match('/^#[0-9a-f]{6}$/', $color)) {
            return $inner;
        }

        return '<span style="color: '.$color.'">'.$inner.'</span>';
    }

    protected function renderSize(?string $attribute, string $inner): string
    {
        $size = (int) $attribute;
        if ($size < 1 || $size > 7) {
            return $inner;
        }
        $map = [1 => '0.75em', 2 => '0.875em', 3 => '1em', 4 => '1.15em', 5 => '1.35em', 6 => '1.7em', 7 => '2.1em'];

        return '<span style="font-size: '.$map[$size].'">'.$inner.'</span>';
    }

    protected function renderMention(string $username): string
    {
        $username = ltrim($username, '@');
        $user = User::where('username', $username)->first();
        if (! $user) {
            return '@'.e($username);
        }

        return '<a href="'.e(route('members.show', ['user' => $user->id, 'slug' => $user->username])).'" class="mention">@'.e($user->username).'</a>';
    }

    protected function renderAttachment(?string $attribute): string
    {
        $id = (int) $attribute;
        $attachment = $this->attachments[$id] ?? null;
        if (! $attachment) {
            return '';
        }
        if ($attachment->is_image) {
            return '<a href="'.e($attachment->url()).'" class="bbAttachedImage" target="_blank"><img src="'.e($attachment->url()).'" alt="'.e($attachment->filename).'" loading="lazy"></a>';
        }

        return '<a href="'.e($attachment->url()).'" class="bbAttachment" download>📎 '.e($attachment->filename).'</a>';
    }

    protected function isSafeUrl(string $url): bool
    {
        return (bool) preg_match('#^(https?://|mailto:)#i', $url);
    }
}
