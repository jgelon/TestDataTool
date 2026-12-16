<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\GeneratorRegistry;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GeneratorController extends Controller
{
    public function __construct(private readonly GeneratorRegistry $registry) {}

    public function index(): View
    {
        Gate::authorize('generators.read');

        return view('generators.index', [
            'generators' => $this->registry->all(),
        ]);
    }

    public function show(Request $request, string $generator): View
    {
        $user = $this->user($request);
        abort_unless($user->canAny(['generators.read', 'generators.create']), 403);

        $selectedGenerator = $this->registry->find($generator);
        abort_if($selectedGenerator === null, 404);

        return view('generators.show', [
            'generator' => $selectedGenerator,
            'settings' => $selectedGenerator->settings(),
            'history' => $user->can('generators.read')
                ? $this->historyFor($user, $selectedGenerator->key())
                : null,
        ]);
    }

    public function generate(Request $request, string $generator): RedirectResponse
    {
        Gate::authorize('generators.create');

        $selectedGenerator = $this->registry->find($generator);
        abort_if($selectedGenerator === null, 404);

        $settingDefinitions = $selectedGenerator->settings();
        $rules = [
            'settings' => $settingDefinitions === []
                ? ['prohibited']
                : ['sometimes', 'array:'.implode(',', array_keys($settingDefinitions))],
        ];

        foreach ($settingDefinitions as $key => $definition) {
            $rules['settings.'.$key] = [
                'required',
                'string',
                Rule::in(array_keys($definition['options'])),
            ];
        }

        $validated = $request->validate($rules);
        $settings = $validated['settings'] ?? [];
        $savedSettings = [];

        foreach ($settingDefinitions as $key => $definition) {
            $savedSettings[$definition['label']] = $definition['options'][$settings[$key]];
        }

        $this->user($request)->generatorHistories()->create([
            'generator' => $selectedGenerator->key(),
            'generator_name' => $selectedGenerator->name(),
            'settings' => $savedSettings,
            'data' => $selectedGenerator->generate($settings),
        ]);

        return to_route('generators.show', $selectedGenerator->key())
            ->with('status', __('Value generated successfully.'));
    }

    public function destroy(Request $request, int $history): RedirectResponse
    {
        Gate::authorize('generators.delete');

        $this->user($request)->generatorHistories()->findOrFail($history)->delete();

        return back()->with('status', __('Generated value deleted successfully.'));
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }

    private function historyFor(User $user, string $generator): LengthAwarePaginator
    {
        return $user->generatorHistories()
            ->where('generator', $generator)
            ->latest('created_at')
            ->latest('id')
            ->paginate(15);
    }
}
