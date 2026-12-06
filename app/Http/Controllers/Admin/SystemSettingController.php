<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApprovalRule;
use App\Models\SystemSetting;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SystemSettingController extends Controller
{
    public function __construct(
        protected AuditService $auditService
    ) {}

    public function index(): View
    {
        $settings = SystemSetting::orderBy('group')->orderBy('key')->get();
        $approvalRules = ApprovalRule::orderBy('module_type')->orderBy('step_order')->get();
        $submissionDeadline = SystemSetting::getValue('ppmp_submission_deadline', '2026-12-15');

        return view('admin.settings.index', compact('settings', 'approvalRules', 'submissionDeadline'));
    }

    public function updateDeadline(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ppmp_submission_deadline' => ['required', 'date'],
        ]);

        $setting = SystemSetting::updateOrCreate(
            ['key' => 'ppmp_submission_deadline'],
            [
                'value' => $validated['ppmp_submission_deadline'],
                'value_type' => 'string',
                'group' => 'procurement',
                'description' => 'Official institutional deadline for End-User Unit PPMP submissions.',
                'updated_by_user_id' => $request->user()->id,
            ]
        );

        $this->auditService->log('setting.deadline_updated', $setting, null, ['deadline' => $validated['ppmp_submission_deadline']]);

        return back()->with('status', 'PPMP submission deadline updated to '.$validated['ppmp_submission_deadline'].'.');
    }

    public function downloadBackup(Request $request): BinaryFileResponse|StreamedResponse
    {
        $this->auditService->log('system.backup_downloaded', null, null, [
            'driver' => config('database.default'),
            'timestamp' => now()->toIso8601String(),
        ]);

        $timestamp = now()->format('Ymd_His');
        $sqlitePath = database_path('database.sqlite');

        if (config('database.default') === 'sqlite' && file_exists($sqlitePath)) {
            return response()->download($sqlitePath, "wpprms_backup_{$timestamp}.sqlite");
        }

        $filename = "wpprms_backup_{$timestamp}.json";

        return response()->streamDownload(function (): void {
            echo json_encode([
                'system' => 'WPPRMS',
                'exported_at' => now()->toIso8601String(),
                'settings' => SystemSetting::all()->toArray(),
            ], JSON_PRETTY_PRINT);
        }, $filename, ['Content-Type' => 'application/json']);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'settings' => ['required', 'array'],
            'settings.*' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $validated) {
            foreach ($validated['settings'] as $key => $value) {
                $setting = SystemSetting::where('key', $key)->first();
                if (! $setting || $setting->value === $value) {
                    continue;
                }

                $old = ['key' => $key, 'value' => $setting->value];
                $setting->update([
                    'value' => $value,
                    'updated_by_user_id' => $request->user()->id,
                ]);

                $this->auditService->log('setting.updated', $setting, $old, ['key' => $key, 'value' => $value]);
            }
        });

        return redirect()->route('admin.settings.index')
            ->with('status', 'System settings updated successfully.');
    }
}
