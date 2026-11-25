<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use App\Models\SectionMaintenance;
use App\Models\User;
use App\Support\SectionMaintenanceGate;

class SectionMaintenanceController extends Controller
{
    public function index(): View
    {
        $stored = SectionMaintenance::query()->get()->keyBy('section');

        $sections = collect(SectionMaintenanceGate::SECTIONS)->map(
            function (string $section) use ($stored): array {
                $row = $stored->get($section);

                return [
                    'key' => $section,
                    'label' => SectionMaintenanceGate::label($section),
                    'configKey' => SectionMaintenanceGate::CONFIG_KEYS[$section],
                    'featureEnabled' => SectionMaintenanceGate::isFeatureEnabled($section),
                    'enabled' => (bool) ($row?->enabled ?? false),
                    'message_ja' => $row?->message_ja,
                    'message_en' => $row?->message_en,
                    'updated_at' => $row?->updated_at,
                ];
            }
        );

        return view('kaikon::admin.section-maintenance', [
            'sections' => $sections,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'section' => 'required|in:'.implode(',', SectionMaintenanceGate::SECTIONS),
            'message_ja' => 'nullable|string|max:500',
            'message_en' => 'nullable|string|max:500',
        ]);

        $record = SectionMaintenance::query()
            ->where('section', $validated['section'])
            ->firstOrFail();

        $record->update([
            'enabled' => $request->boolean('enabled'),
            'message_ja' => $validated['message_ja'] ?? null,
            'message_en' => $validated['message_en'] ?? null,
            'updated_by' => Auth::user()->id,
        ]);

        SectionMaintenanceGate::clearCache();

        return redirect()
            ->route('admin.section_maintenance')
            ->with('status', __('messages.section_maintenance_updated'));
    }
}
