<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Node;
use App\Models\ThreadPrefix;
use App\Services\ThreadService;
use Illuminate\Http\Request;

class NodeController extends Controller
{
    public function index()
    {
        $nodes = Node::orderBy('display_order')->get();

        return view('admin.nodes.index', [
            'tree' => app(\App\Http\Controllers\ForumController::class)->buildTree($nodes),
        ]);
    }

    public function create(Request $request)
    {
        return view('admin.nodes.edit', [
            'node' => new Node(['node_type' => $request->input('type', 'forum'), 'parent_id' => $request->integer('parent') ?: null]),
            'parents' => Node::orderBy('display_order')->get(),
            'prefixes' => ThreadPrefix::orderBy('display_order')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $node = Node::create($this->validateNode($request));
        $node->prefixes()->sync($request->input('prefix_ids', []));

        return redirect()->route('admin.nodes.index')->with('success', 'Node created.');
    }

    public function edit(Node $node)
    {
        return view('admin.nodes.edit', [
            'node' => $node,
            'parents' => Node::where('id', '!=', $node->id)->orderBy('display_order')->get(),
            'prefixes' => ThreadPrefix::orderBy('display_order')->get(),
        ]);
    }

    public function update(Request $request, Node $node)
    {
        $node->update($this->validateNode($request));
        $node->prefixes()->sync($request->input('prefix_ids', []));
        app(ThreadService::class)->recountNode($node);

        return redirect()->route('admin.nodes.index')->with('success', 'Node updated.');
    }

    public function destroy(Node $node)
    {
        abort_if($node->threads()->exists(), 422, 'Move or delete the threads in this node first.');
        $node->delete();

        return redirect()->route('admin.nodes.index')->with('success', 'Node deleted.');
    }

    public function reorder(Request $request)
    {
        $validated = $request->validate([
            'order' => ['required', 'array'],
            'order.*' => ['integer', 'exists:nodes,id'],
        ]);

        foreach ($validated['order'] as $position => $nodeId) {
            Node::where('id', $nodeId)->update(['display_order' => ($position + 1) * 10]);
        }

        return response()->json(['ok' => true]);
    }

    protected function validateNode(Request $request): array
    {
        return $request->validate([
            'parent_id' => ['nullable', 'integer', 'exists:nodes,id'],
            'node_type' => ['required', 'in:category,forum,link'],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'link_url' => ['nullable', 'url', 'max:255'],
            'display_order' => ['required', 'integer', 'min:0'],
            'private_node' => ['nullable', 'boolean'],
            'moderate_threads' => ['nullable', 'boolean'],
            'moderate_posts' => ['nullable', 'boolean'],
        ]) + [
            'private_node' => $request->boolean('private_node'),
            'moderate_threads' => $request->boolean('moderate_threads'),
            'moderate_posts' => $request->boolean('moderate_posts'),
        ];
    }
}
