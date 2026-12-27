<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\LabelResource;
use App\Models\Label;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * A project's labels, A–Z.
 */
class LabelController extends Controller
{
    public function index(Project $project): AnonymousResourceCollection
    {
        Gate::authorize('view', $project);

        return LabelResource::collection($project->labels()->get());
    }

    public function store(Request $request, Project $project): LabelResource
    {
        Gate::authorize('contribute', $project);

        $data = $this->validated($request, $project);
        if ($project->labels()->count() >= Label::MAX_PER_PROJECT) {
            throw ValidationException::withMessages(['name' => 'A project can have up to '.Label::MAX_PER_PROJECT.' labels.']);
        }

        return new LabelResource($project->labels()->create($data));
    }

    public function update(Request $request, Label $label): LabelResource
    {
        Gate::authorize('update', $label);

        $label->update($this->validated($request, $label->project, $label));

        return new LabelResource($label);
    }

    public function destroy(Label $label): Response
    {
        Gate::authorize('delete', $label);

        $label->delete(); // and from every task, through the database

        return response()->noContent();
    }

    /**
     * @return array{name?: string, color?: string}
     */
    private function validated(Request $request, Project $project, ?Label $label = null): array
    {
        if (is_string($request->input('name'))) {
            $request->merge(['name' => preg_replace('/\s+/u', ' ', trim($request->input('name')))]);
        }
        $required = $label ? 'sometimes' : 'required';

        $data = $request->validate([
            'name' => [$required, 'string', 'max:30'],
            'color' => [$required, Rule::in(Label::COLORS)],
        ], [
            'name.required' => 'Give the label a name.',
            'name.max' => 'Label names can be up to 30 characters.',
            'color.in' => 'Pick one of the colors.',
        ]);

        // Names are unique within a project, whatever their case
        if (isset($data['name']) && $project->labels()
            ->whereRaw('lower(name) = ?', [mb_strtolower($data['name'])])
            ->when($label, fn ($q) => $q->whereKeyNot($label->id))
            ->exists()) {
            throw ValidationException::withMessages(['name' => 'This project already has a label with that name.']);
        }

        return $data;
    }
}
