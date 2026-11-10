<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Admission;
use App\Models\Building;
use App\Models\Course;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\Notice;
use App\Models\Program;
use App\Models\RecycleBinEntry;
use App\Models\Room;
use App\Models\StudentInvoice;
use App\Models\SupportTicket;
use App\Models\SystemSetting;
use App\Models\User;
use Exception;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class RecycleBinService
{
    /**
     * Get the current retention days configured by Super Admin.
     * 0 means Never auto-purge (manual deletion only).
     */
    public function getRetentionDays(): int
    {
        return max(0, (int) SystemSetting::get('recycle_bin_retention_days', 30));
    }

    /**
     * Update Super Admin auto-purge retention setting and recalculate pending purge dates.
     */
    public function updateRetentionDays(int $days, ?User $actor = null): void
    {
        $days = max(0, $days);

        SystemSetting::updateOrCreate(
            ['key' => 'recycle_bin_retention_days'],
            ['value' => (string) $days, 'group' => 'security']
        );

        // Update purge_after_at for all currently binned items
        $entries = RecycleBinEntry::all();
        foreach ($entries as $entry) {
            $entry->update([
                'purge_after_at' => $days > 0
                    ? $entry->deleted_at->copy()->addDays($days)
                    : null,
            ]);
        }

        ActivityLog::create([
            'user_id' => $actor?->id ?? Auth::id(),
            'action' => 'recycle_bin_policy_updated',
            'module' => 'Recycle Bin',
            'description' => $days > 0
                ? "Auto-purge retention policy set to {$days} days."
                : 'Auto-purge disabled (manual deletion only).',
            'ip_address' => request()?->ip(),
            'user_agent' => request()?->userAgent(),
        ]);
    }

    /**
     * Move any supported entity to the Recycle Bin instead of hard deleting.
     * Immediately disables active operations, logins, cards, and removes from public views.
     */
    public function moveToRecycleBin(Model $model, ?User $actor = null, ?string $reason = null): RecycleBinEntry
    {
        return DB::transaction(function () use ($model, $actor, $reason) {
            $actor = $actor ?? Auth::user();
            $days = $this->getRetentionDays();

            [$typeLabel, $category, $title, $subtitle, $previousState] = $this->extractMetadataAndStopOperations($model);

            // Soft delete the model
            $model->delete();

            // Record in centralized Recycle Bin Registry
            $entry = RecycleBinEntry::create([
                'item_type' => $typeLabel,
                'model_class' => get_class($model),
                'item_id' => $model->getKey(),
                'item_title' => $title,
                'item_subtitle' => $subtitle,
                'category' => $category,
                'previous_state' => $previousState,
                'deleted_by' => $actor?->id,
                'reason' => $reason ?? 'Moved to Recycle Bin by administrator',
                'deleted_at' => now(),
                'purge_after_at' => $days > 0 ? now()->addDays($days) : null,
            ]);

            ActivityLog::create([
                'user_id' => $actor?->id,
                'action' => 'moved_to_recycle_bin',
                'module' => 'Recycle Bin',
                'description' => "Moved {$typeLabel} '{$title}' (#{$model->getKey()}) to Recycle Bin. " . ($reason ? "Reason: {$reason}" : ''),
                'ip_address' => request()?->ip(),
                'user_agent' => request()?->userAgent(),
                'properties' => [
                    'item_type' => $typeLabel,
                    'item_id' => $model->getKey(),
                    'purge_after_at' => $entry->purge_after_at?->toIso8601String(),
                ],
            ]);

            return $entry;
        });
    }

    /**
     * Capture previous state and halt all live functionality immediately.
     */
    protected function extractMetadataAndStopOperations(Model $model): array
    {
        $previousState = [];

        if ($model instanceof User) {
            $previousState = [
                'status' => $model->status,
                'card_active' => $model->digitalIdCard?->is_active ?? false,
            ];

            // Halt all user operations immediately
            $model->update(['status' => 'deleted']);
            if ($model->digitalIdCard) {
                $model->digitalIdCard->update(['is_active' => false]);
            }
            // Kill all active web sessions immediately
            DB::table('sessions')->where('user_id', $model->id)->delete();

            return [
                'User Account',
                'users',
                $model->name,
                "{$model->email} • {$model->system_id} (" . ucfirst($model->account_type) . ")",
                $previousState,
            ];
        }

        if ($model instanceof Admission) {
            $previousState = ['status' => $model->status];
            return [
                'Admission Record',
                'admissions',
                $model->applicant_name,
                "{$model->application_number} • {$model->email}",
                $previousState,
            ];
        }

        if ($model instanceof Course) {
            $previousState = ['status' => $model->status];
            $model->update(['status' => 'archived']);
            return [
                'Course',
                'academics',
                "{$model->code} - {$model->title}",
                "{$model->credit_hours} Credits • Dept #" . ($model->department_id ?? '-'),
                $previousState,
            ];
        }

        if ($model instanceof Department) {
            $previousState = ['status' => $model->status];
            $model->update(['status' => 'inactive']);
            return [
                'Department',
                'academics',
                $model->name,
                "Code: {$model->code}",
                $previousState,
            ];
        }

        if ($model instanceof Program) {
            $previousState = ['status' => $model->status];
            $model->update(['status' => 'inactive']);
            return [
                'Degree Program',
                'academics',
                $model->name,
                "Code: {$model->code} • {$model->total_credits} Credits",
                $previousState,
            ];
        }

        if ($model instanceof Faculty) {
            $previousState = ['status' => $model->status];
            $model->update(['status' => 'inactive']);
            return [
                'Faculty',
                'academics',
                $model->name,
                "Code: {$model->code}",
                $previousState,
            ];
        }

        if ($model instanceof Building) {
            $previousState = ['status' => $model->status];
            $model->update(['status' => 'closed']);
            return [
                'Campus Building',
                'facilities',
                $model->name,
                "Code: {$model->code} • {$model->total_floors} Floors",
                $previousState,
            ];
        }

        if ($model instanceof Room) {
            $previousState = ['status' => $model->status];
            $model->update(['status' => 'closed']);
            return [
                'Campus Room',
                'facilities',
                "Room {$model->room_number} ({$model->name})",
                "Capacity: {$model->capacity} • Type: {$model->room_type}",
                $previousState,
            ];
        }

        if ($model instanceof Notice) {
            $previousState = ['is_published' => $model->is_published];
            $model->update(['is_published' => false]);
            return [
                'University Notice',
                'communication',
                $model->title,
                "Audience: " . ucfirst($model->target_audience),
                $previousState,
            ];
        }

        if ($model instanceof StudentInvoice) {
            $previousState = ['status' => $model->status];
            $model->update(['status' => 'cancelled']);
            return [
                'Fee Invoice',
                'finance',
                $model->invoice_number,
                "Payable: " . number_format((float) $model->payable_amount, 2),
                $previousState,
            ];
        }

        if ($model instanceof SupportTicket) {
            $previousState = ['status' => $model->status];
            $model->update(['status' => 'closed']);
            return [
                'Support Ticket',
                'support',
                $model->ticket_number . ' - ' . $model->subject,
                "Priority: " . ucfirst($model->priority),
                $previousState,
            ];
        }

        return [
            class_basename($model),
            'system',
            (string) ($model->name ?? $model->title ?? '#' . $model->getKey()),
            'System Entity #' . $model->getKey(),
            $previousState,
        ];
    }

    /**
     * Restore a binned record back to active system operation.
     */
    public function restore(RecycleBinEntry $entry, ?User $actor = null): void
    {
        DB::transaction(function () use ($entry, $actor) {
            $model = $entry->resolveModel();
            if ($model) {
                $model->restore();
                $prev = $entry->previous_state ?? [];

                if ($model instanceof User) {
                    $restoredStatus = ($prev['status'] ?? 'active');
                    if ($restoredStatus === 'deleted') {
                        $restoredStatus = 'active';
                    }
                    $model->update(['status' => $restoredStatus]);
                    if (!empty($prev['card_active']) && $model->digitalIdCard) {
                        $model->digitalIdCard->update(['is_active' => true]);
                    }
                } elseif (isset($prev['status']) && in_array('status', $model->getFillable())) {
                    $model->update(['status' => $prev['status']]);
                } elseif ($model instanceof Notice && isset($prev['is_published'])) {
                    $model->update(['is_published' => (bool) $prev['is_published']]);
                }
            }

            ActivityLog::create([
                'user_id' => $actor?->id ?? Auth::id(),
                'action' => 'restored_from_recycle_bin',
                'module' => 'Recycle Bin',
                'description' => "Restored {$entry->item_type} '{$entry->item_title}' from Recycle Bin.",
                'ip_address' => request()?->ip(),
                'user_agent' => request()?->userAgent(),
            ]);

            $entry->delete();
        });
    }

    /**
     * Permanently wipe an entry and its underlying database record.
     */
    public function permanentlyDelete(RecycleBinEntry $entry, ?User $actor = null): void
    {
        DB::transaction(function () use ($entry, $actor) {
            $model = $entry->resolveModel();
            $title = $entry->item_title;
            $type = $entry->item_type;

            if ($model) {
                if ($model instanceof User) {
                    // Clean up logs / non-cascading optional links safely before permanent purge
                    DB::table('sessions')->where('user_id', $model->id)->delete();
                }
                $model->forceDelete();
            }

            $entry->delete();

            ActivityLog::create([
                'user_id' => $actor?->id ?? Auth::id(),
                'action' => 'permanently_deleted',
                'module' => 'Recycle Bin',
                'description' => "Permanently purged {$type} '{$title}' from database.",
                'ip_address' => request()?->ip(),
                'user_agent' => request()?->userAgent(),
            ]);
        });
    }

    /**
     * Automatically permanently delete all expired items past configured retention days.
     */
    public function purgeExpired(?User $actor = null): int
    {
        $days = $this->getRetentionDays();
        if ($days <= 0) {
            return 0; // Manual retention configured
        }

        $expiredEntries = RecycleBinEntry::where(function ($q) use ($days) {
            $q->where('purge_after_at', '<=', now())
              ->orWhere(function ($q2) use ($days) {
                  $q2->whereNull('purge_after_at')
                     ->where('deleted_at', '<=', now()->subDays($days));
              });
        })->get();

        $count = 0;
        foreach ($expiredEntries as $entry) {
            try {
                $this->permanentlyDelete($entry, $actor);
                $count++;
            } catch (Exception $e) {
                report($e);
            }
        }

        return $count;
    }
}

