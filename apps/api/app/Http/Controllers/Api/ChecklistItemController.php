<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ChecklistItemResource;
use App\Models\Activity;
use App\Models\ChecklistItem;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * A task's checklist. The steps come with the task (GET /tasks/{id}); these
 * change them. Ticking the last open step records task.checklist_completed.
 */
class ChecklistItemController extends Controller
{
    public function store(Request $request, Task $task): ChecklistItemResource
    {
        Gate::authorize('update', $task);

        $body = $this->validBody($request, true);
        if ($task->checklistItems()->count() >= ChecklistItem::MAX_PER_TASK) {
            throw ValidationException::withMessages(['body' => 'A checklist can have up to '.ChecklistItem::MAX_PER_TASK.' steps.']);
        }

        return new ChecklistItemResource($task->checklistItems()->create([
            'body' => $body,
            'position' => (int) $task->checklistItems()->max('position') + 1,
        ]));
    }

    public function update(Request $request, ChecklistItem $checklistItem): ChecklistItemResource
    {
        $task = $checklistItem->task;
        Gate::authorize('update', $task);

        $data = $request->validate(['done' => ['sometimes', 'boolean']]);
        if ($request->has('body')) {
            $data['body'] = $this->validBody($request, true);
        }

        $checklistItem->fill($data);
        $ticked = $checklistItem->isDirty('done') && $checklistItem->done;
        $checklistItem->save();

        // The last open step was just ticked
        if ($ticked && ! $task->checklistItems()->where('done', false)->exists()) {
            Activity::record($request->user(), $task->project, 'task.checklist_completed', $task, [
                'steps' => $task->checklistItems()->count(),
            ]);
        }

        return new ChecklistItemResource($checklistItem);
    }

    public function destroy(ChecklistItem $checklistItem): Response
    {
        Gate::authorize('update', $checklistItem->task);

        $checklistItem->delete();

        return response()->noContent();
    }

    /**
     * Put the steps in a new order: `ids` lists every step of the task.
     */
    public function reorder(Request $request, Task $task): AnonymousResourceCollection
    {
        Gate::authorize('update', $task);

        $ids = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['integer', 'distinct'],
        ])['ids'];

        $current = $task->checklistItems()->pluck('id')->all();
        if (count($ids) !== count($current) || array_diff($ids, $current)) {
            throw ValidationException::withMessages(['ids' => 'The checklist changed meanwhile. Reload it and try again.']);
        }

        DB::transaction(function () use ($task, $ids) {
            foreach ($ids as $position => $id) {
                $task->checklistItems()->whereKey($id)->update(['position' => $position + 1]);
            }
        });

        return ChecklistItemResource::collection($task->checklistItems()->get());
    }

    private function validBody(Request $request, bool $required): string
    {
        $request->merge(['body' => trim((string) $request->input('body'))]);

        return $request->validate([
            'body' => [$required ? 'required' : 'sometimes', 'string', 'max:'.ChecklistItem::MAX_LENGTH],
        ], [
            'body.required' => 'Write the step first.',
            'body.max' => 'Steps can be up to '.ChecklistItem::MAX_LENGTH.' characters.',
        ])['body'];
    }
}
