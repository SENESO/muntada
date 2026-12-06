<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminLog;
use App\Models\Template;
use App\Services\TemplateRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class TemplateController extends Controller
{
    public function __construct(protected TemplateRepository $templates)
    {
    }

    public function index(Request $request)
    {
        $this->templates->sync();

        $search = trim((string) $request->query('q'));
        $keys = $this->templates->keys();

        if ($search !== '') {
            $keys = array_values(array_filter($keys, fn (string $key) => Str::contains($key, $search, true)));
        }

        $modified = Template::with('editor')->get()->keyBy('key');

        return view('admin.templates.index', [
            'keys' => $keys,
            'modified' => $modified,
            'search' => $search,
            'total' => count($this->templates->keys()),
        ]);
    }

    public function edit(string $key)
    {
        $this->templates->sync();

        abort_unless(in_array($key, $this->templates->keys(), true), 404);

        return view('admin.templates.edit', [
            'key' => $key,
            'content' => $this->templates->content($key),
            'original' => $this->templates->original($key),
            'modified' => $this->templates->isModified($key),
            'record' => Template::with('editor')->where('key', $key)->first(),
        ]);
    }

    public function update(Request $request, string $key)
    {
        abort_unless(in_array($key, $this->templates->keys(), true), 404);

        $validated = $request->validate([
            'content' => ['required', 'string', 'max:200000'],
        ]);

        $this->templates->save($key, $validated['content'], $request->user()->id);

        AdminLog::record('template.updated', 'Edited the '.$key.' template');

        return redirect()
            ->route('admin.templates.edit', $key)
            ->with('success', 'Template saved. Every page that uses it now renders your version.');
    }

    public function revert(string $key)
    {
        abort_unless(in_array($key, $this->templates->keys(), true), 404);

        $this->templates->revert($key);

        AdminLog::record('template.reverted', 'Reverted the '.$key.' template');

        return redirect()
            ->route('admin.templates.edit', $key)
            ->with('success', 'Template reverted to the shipped version.');
    }
}
