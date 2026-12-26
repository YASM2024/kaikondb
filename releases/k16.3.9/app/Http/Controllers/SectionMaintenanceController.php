<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use App\Models\SectionMaintenance;
use App\Support\SectionMaintenanceGate;
use Management\Services\ReleaseManager;
use Management\Services\WebUpdateStore;
use Throwable;

class SectionMaintenanceController extends Controller
{
    public function index(Request $request): View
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
            'webUpdate' => $request->user()?->isAdmin() ? $this->webUpdateInformation() : null,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'section' => 'required|in:'.implode(',', SectionMaintenanceGate::SECTIONS),
            'message_ja' => 'nullable|string|max:500',
            'message_en' => 'nullable|string|max:500',
        ]);

        SectionMaintenance::query()->updateOrCreate(['section' => $validated['section']], [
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

    public function inspectRelease(Request $request): RedirectResponse
    {
        $input = $request->validate([
            'to' => ['required', 'string', 'max:80', 'regex:/\Ak\d+(?:\.\d+)*\z/'],
            'backup' => ['required', 'string', 'regex:/\A\d{8}_\d{6}_k\d+(?:\.\d+)*_[a-f0-9]{12}\z/', 'max:100'],
        ]);

        return $this->submitReleaseRequest($request, $input + ['action' => 'inspect']);
    }

    public function applyRelease(Request $request): RedirectResponse
    {
        $input = $request->validate([
            'plan' => ['required', 'regex:/\A[a-f0-9]{32}\z/'],
            'compatible' => ['accepted'],
            'switch' => ['accepted'],
            'migrate' => ['sometimes', 'accepted'],
        ]);

        return $this->submitReleaseRequest($request, [
            'action' => 'apply', 'plan' => $input['plan'], 'migrate' => $request->boolean('migrate'),
        ]);
    }

    private function submitReleaseRequest(Request $request, array $input): RedirectResponse
    {
        $store = $this->webUpdateStore();
        abort_unless($store?->enabled(), 503);
        try {
            $store->submit($input + ['actor' => (int) $request->user()->getAuthIdentifier()]);
        } catch (Throwable $error) {
            report($error);

            return redirect()->route('admin.section_maintenance')
                ->withErrors(['web_update' => '申請を受け付けられませんでした。画面の実行状況を確認してください。']);
        }

        return redirect()->route('admin.section_maintenance');
    }

    private function webUpdateStore(): ?WebUpdateStore
    {
        $path = dirname(base_path(), 2).'/management/Services/WebUpdateStore.php';
        if (! is_file($path)) {
            return null;
        }
        require_once $path;

        return new WebUpdateStore(dirname($path, 2).'/web-update');
    }

    private function webUpdateInformation(): array
    {
        try {
            $store = $this->webUpdateStore();
            if (! $store?->enabled()) {
                return ['enabled' => false];
            }
            $root = dirname(base_path(), 2);
            require_once $root.'/management/Services/ReleaseManager.php';
            $releases = new ReleaseManager($root);
            $current = $releases->current();

            return [
                'enabled' => true,
                'state' => $store->state(),
                'request' => $store->request(),
                'current' => $current,
                'targets' => array_filter($releases->versions(), fn ($name) => ReleaseManager::compare($name, $current) > 0),
            ];
        } catch (Throwable $error) {
            report($error);

            return ['enabled' => false, 'unavailable' => true];
        }
    }
}
