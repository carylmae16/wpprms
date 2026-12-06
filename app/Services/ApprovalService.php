<?php

namespace App\Services;

use App\Models\ApprovalLog;
use App\Models\ApprovalRule;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class ApprovalService
{
    public function __construct(
        protected AuditService $auditService
    ) {}

    /**
     * Get active configured approval steps for a module and optional amount.
     */
    public function getRulesFor(string $moduleType, ?float $amount = null): Collection
    {
        return ApprovalRule::query()
            ->where('module_type', $moduleType)
            ->where('is_active', true)
            ->when($amount !== null, function ($query) use ($amount) {
                $query->where(function ($q) use ($amount) {
                    $q->whereNull('min_amount')->orWhere('min_amount', '<=', $amount);
                })->where(function ($q) use ($amount) {
                    $q->whereNull('max_amount')->orWhere('max_amount', '>=', $amount);
                });
            })
            ->orderBy('step_order')
            ->get();
    }

    /**
     * Record an immutable approval/rejection decision with Maker-Checker verification.
     */
    public function recordDecision(
        Model $subject,
        User $approver,
        string $permissionSlug,
        string $decision,
        ?int $creatorUserId = null,
        ?string $remarks = null,
        int $stepOrder = 1
    ): ApprovalLog {
        if (! $approver->canApproveRecord($permissionSlug, $creatorUserId)) {
            throw ValidationException::withMessages([
                'authorization' => 'You are not authorized to approve this transaction, or you cannot approve a transaction you created.',
            ]);
        }

        $log = ApprovalLog::create([
            'approvable_type' => $subject::class,
            'approvable_id' => $subject->getKey(),
            'step_order' => $stepOrder,
            'approver_user_id' => $approver->id,
            'decision' => $decision,
            'remarks' => $remarks,
            'decided_at' => now(),
        ]);

        $this->auditService->log('approval.'.$decision, $subject, null, [
            'permission' => $permissionSlug,
            'step_order' => $stepOrder,
            'remarks' => $remarks,
        ], $approver);

        return $log;
    }
}
