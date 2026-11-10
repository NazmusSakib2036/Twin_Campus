<?php

namespace App\Http\Controllers;

use App\Models\RecycleBinEntry;
use App\Services\RecycleBinService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RecycleBinController extends Controller
{
    protected RecycleBinService $recycleBin;

    public function __construct(RecycleBinService $recycleBin)
    {
        $this->recycleBin = $recycleBin;
    }

    /**
     * Centralized Recycle Bin listing & Retention Policy Console
     */
    public function index(Request $request)
    {
        // Auto-purge expired items based on Super Admin's retention setting
        $autoPurgedCount = $this->recycleBin->purgeExpired();

        $category = $request->query('category', 'all');
        $search = $request->query('search');

        $query = RecycleBinEntry::with('deleter')->latest('deleted_at');

        if ($category !== 'all') {
            $query->where('category', $category);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('item_title', 'like', "%{$search}%")
                  ->orWhere('item_subtitle', 'like', "%{$search}%")
                  ->orWhere('item_type', 'like', "%{$search}%");
            });
        }

        $entries = $query->paginate(15);

        $counts = [
            'all' => RecycleBinEntry::count(),
            'users' => RecycleBinEntry::where('category', 'users')->count(),
            'academics' => RecycleBinEntry::where('category', 'academics')->count(),
            'admissions' => RecycleBinEntry::where('category', 'admissions')->count(),
            'facilities' => RecycleBinEntry::where('category', 'facilities')->count(),
            'communication' => RecycleBinEntry::where('category', 'communication')->count(),
            'finance' => RecycleBinEntry::where('category', 'finance')->count(),
            'support' => RecycleBinEntry::where('category', 'support')->count(),
        ];

        $retentionDays = $this->recycleBin->getRetentionDays();

        return view('admin.recycle-bin.index', compact(
            'entries',
            'category',
            'search',
            'counts',
            'retentionDays',
            'autoPurgedCount'
        ));
    }

    /**
     * Restore a soft-deleted record back into active system operation
     */
    public function restore(RecycleBinEntry $entry)
    {
        try {
            $this->recycleBin->restore($entry, Auth::user());
            return back()->with('success', "{$entry->item_type} '{$entry->item_title}' has been restored and reactivated.");
        } catch (Exception $e) {
            return back()->with('error', 'Failed to restore item: ' . $e->getMessage());
        }
    }

    /**
     * Permanently delete an item from the Recycle Bin & Database forever
     */
    public function destroyPermanent(RecycleBinEntry $entry)
    {
        try {
            $title = $entry->item_title;
            $type = $entry->item_type;
            $this->recycleBin->permanentlyDelete($entry, Auth::user());
            return back()->with('success', "{$type} '{$title}' has been permanently deleted from the system.");
        } catch (Exception $e) {
            return back()->with('error', 'Permanent deletion failed: ' . $e->getMessage());
        }
    }

    /**
     * Super Admin setting: configure how many days deleted data stays in Recycle Bin before auto-purge
     */
    public function updateRetention(Request $request)
    {
        if (!Auth::user()->isSuperAdmin()) {
            abort(403, 'Only the Super Administrator can modify Recycle Bin auto-purge retention policy.');
        }

        $data = $request->validate([
            'retention_days' => ['required', 'integer', 'min:0', 'max:3650'],
        ]);

        $days = (int) $data['retention_days'];
        $this->recycleBin->updateRetentionDays($days, Auth::user());

        $msg = $days > 0
            ? "Auto-purge policy updated: Deleted items will be permanently removed automatically after {$days} days."
            : 'Auto-purge disabled: Deleted items will remain in Recycle Bin until manually purged.';

        return back()->with('success', $msg);
    }

    /**
     * Manually trigger purge of expired items
     */
    public function purgeExpiredNow()
    {
        $purged = $this->recycleBin->purgeExpired(Auth::user());

        return back()->with('info', "Expired cleanup completed. Permanently deleted {$purged} expired item(s).");
    }

    /**
     * Super Admin action: permanently empty the entire Recycle Bin
     */
    public function emptyBin()
    {
        if (!Auth::user()->isSuperAdmin()) {
            abort(403, 'Only the Super Administrator can empty the entire Recycle Bin.');
        }

        $entries = RecycleBinEntry::all();
        $count = 0;

        foreach ($entries as $entry) {
            try {
                $this->recycleBin->permanentlyDelete($entry, Auth::user());
                $count++;
            } catch (Exception $e) {
                report($e);
            }
        }

        return back()->with('success', "Recycle Bin emptied. Permanently deleted {$count} item(s).");
    }
}

