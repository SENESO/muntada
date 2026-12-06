<?php

namespace App\Models;

use App\Services\BbCodeParser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Page extends Model
{
    protected $fillable = ['slug', 'title', 'body', 'section', 'position', 'in_help_index', 'is_system', 'updated_by'];

    protected function casts(): array
    {
        return [
            'in_help_index' => 'boolean',
            'is_system' => 'boolean',
            'position' => 'integer',
        ];
    }

    public function url(): string
    {
        return route('help.show', $this->slug);
    }

    /**
     * The page as blocks: a heading, a paragraph, a list. Blocks are separated
     * by a blank line, and a heading always stands on its own so the block
     * after it starts clean.
     *
     * @return array<int, string>
     */
    public function blocks(): array
    {
        $body = preg_replace('/\[\/h\][ \t]*\n/', "[/h]\n\n", (string) $this->body);
        $blocks = [];

        foreach (preg_split('/\n\s*\n/', trim($body)) as $block) {
            $block = trim($block);
            if ($block !== '') {
                $blocks[] = $block;
            }
        }

        return $blocks;
    }

    /**
     * Rendered page: a heading or a list keeps its markup, and anything else
     * becomes a paragraph. Line breaks inside a paragraph are treated as
     * spaces, so prose flows instead of breaking mid-sentence the way a post
     * would.
     */
    public function html(): string
    {
        $parser = app(BbCodeParser::class);
        $html = '';

        foreach ($this->blocks() as $block) {
            $isBlockMarkup = (bool) preg_match('/^\[(h|list|quote|code)\]/', $block);
            if (str_starts_with($block, '[list]')) {
                // One item per line in the editor, no line breaks in the markup.
                $block = preg_replace('/\s*\n\s*/', '', $block);
            } elseif (! $isBlockMarkup) {
                $block = preg_replace('/\s*\n\s*/', ' ', $block);
            }

            $rendered = trim($parser->render($block));
            $standsAlone = (bool) preg_match('/^<(h2|ul|ol|pre|details|blockquote|table)/', $rendered);
            $html .= ($standsAlone ? $rendered : '<p>'.$rendered.'</p>')."\n";
        }

        return $html;
    }

    /**
     * The first paragraph of the page, for the help index and the related
     * links. It stops at the first block boundary, so a heading further down
     * the page can never be glued onto the sentence.
     */
    public function excerpt(int $length = 130): string
    {
        foreach ($this->blocks() as $block) {
            if (preg_match('/^\[(h|list|quote|code)\]/', $block)) {
                continue;
            }

            $plain = trim(preg_replace('/\s+/', ' ', strip_tags(preg_replace('/\[[^\]]*\]/', ' ', $block))));
            if ($plain !== '') {
                return Str::limit($plain, $length);
            }
        }

        return '';
    }

    public function scopeSection($query, string $section)
    {
        return $query->where('section', $section);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('position')->orderBy('title');
    }
}
