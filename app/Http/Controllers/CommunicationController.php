<?php

namespace App\Http\Controllers;

use App\Models\Notice;
use Illuminate\Support\Facades\Auth;

class CommunicationController extends Controller
{
    public function notices()
    {
        $notices = Notice::with(['publisher', 'department'])->where('is_published', true)->latest()->paginate(10);
        return view('communication.notices', compact('notices'));
    }

    public function showNotice(Notice $notice)
    {
        return view('communication.notice-show', compact('notice'));
    }

    public function markAllNotificationsRead()
    {
        Auth::user()->notifications()->where('is_read', false)->update(['is_read' => true, 'read_at' => now()]);
        return back()->with('success', 'All notifications marked as read.');
    }
}

