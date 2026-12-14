<?php

namespace App\Http\Controllers;

use App\Models\AiSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Settings / AI Model Settings: which Gemini models read uploaded documents, and in what order. .env (GEMINI_MODEL) comes last. */
class AiModelSettingController extends Controller
{
    public function edit(): View
    {
        $models = config('services.gemini.models', []);
        $chosen = AiSetting::scanModels();

        // Chosen models first, in their order, then the others as listed in the config.
        $rows = collect($chosen)->merge(array_diff(array_keys($models), $chosen))
            ->map(fn (string $id) => ['id' => $id, 'chosen' => in_array($id, $chosen, true)] + $models[$id]);

        return view('pages.ai-settings.edit', [
            'rows' => $rows,
            'fallbackModel' => config('services.gemini.model'),
            'fallbackLabel' => $models[config('services.gemini.model')]['label'] ?? config('services.gemini.model'),
            'hasKey' => filled(config('services.gemini.key')),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'scan_models' => ['nullable', 'array'],
            'scan_models.*' => ['string', 'distinct', Rule::in(array_keys(config('services.gemini.models', [])))],
        ]);

        // The form sends the ticked models in the order they are shown.
        AiSetting::current()->fill(['scan_models' => array_values($validated['scan_models'] ?? [])])->save();

        return redirect()->route('ai-settings.edit')->with('success', __('AI model settings saved.'));
    }
}
