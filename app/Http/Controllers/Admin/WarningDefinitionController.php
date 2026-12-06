<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WarningDefinition;
use Illuminate\Http\Request;

class WarningDefinitionController extends Controller
{
    public function index()
    {
        return view('admin.warnings.index', ['definitions' => WarningDefinition::all()]);
    }

    public function create()
    {
        return view('admin.warnings.edit', ['definition' => new WarningDefinition()]);
    }

    public function store(Request $request)
    {
        WarningDefinition::create($this->validateDefinition($request));

        return redirect()->route('admin.warning-definitions.index')->with('success', 'Warning definition created.');
    }

    public function edit(WarningDefinition $warningDefinition)
    {
        return view('admin.warnings.edit', ['definition' => $warningDefinition]);
    }

    public function update(Request $request, WarningDefinition $warningDefinition)
    {
        $warningDefinition->update($this->validateDefinition($request));

        return redirect()->route('admin.warning-definitions.index')->with('success', 'Warning definition updated.');
    }

    public function destroy(WarningDefinition $warningDefinition)
    {
        $warningDefinition->delete();

        return redirect()->route('admin.warning-definitions.index')->with('success', 'Warning definition deleted.');
    }

    protected function validateDefinition(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:100'],
            'points_default' => ['required', 'integer', 'min:0', 'max:100'],
            'expiry_days' => ['required', 'integer', 'min:0', 'max:3650'],
        ]) + ['is_enabled' => $request->boolean('is_enabled')];
    }
}
