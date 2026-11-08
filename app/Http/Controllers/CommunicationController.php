<?php

namespace App\Http\Controllers;

use App\Models\Grievance;
use App\Models\Notice;
use App\Models\Notification;
use App\Models\SupportTicket;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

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

    public function support()
    {
        $user = Auth::user();
        $tickets = SupportTicket::where('user_id', $user->id)->latest()->get();
        $grievances = Grievance::where('user_id', $user->id)->latest()->get();

        return view('communication.support', compact('tickets', 'grievances'));
    }

    public function storeTicket(Request $request)
    {
        $data = $request->validate([
            'category' => ['required', 'string', 'in:academic,accounts,it_support,hostel,library'],
            'priority' => ['required', 'string', 'in:low,medium,high'],
            'subject' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string'],
        ]);

        $ticketCount = SupportTicket::count() + 1;
        $ticketNum = 'TKT-2027-' . str_pad((string) $ticketCount, 5, '0', STR_PAD_LEFT);

        SupportTicket::create(array_merge($data, [
            'ticket_number' => $ticketNum,
            'user_id' => Auth::id(),
            'status' => 'open',
        ]));

        return back()->with('success', "Support ticket {$ticketNum} submitted. Helpdesk team has been alerted.");
    }

    public function storeGrievance(Request $request)
    {
        $data = $request->validate([
            'category' => ['required', 'string'],
            'subject' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string'],
            'is_anonymous' => ['nullable', 'boolean'],
        ]);

        $grvCount = Grievance::count() + 1;
        $grvCode = 'GRV-2027-' . str_pad((string) $grvCount, 5, '0', STR_PAD_LEFT);
        $isAnon = $request->boolean('is_anonymous');

        Grievance::create([
            'tracking_code' => $grvCode,
            'user_id' => $isAnon ? null : Auth::id(),
            'is_anonymous' => $isAnon,
            'category' => $data['category'],
            'subject' => $data['subject'],
            'description' => $data['description'],
            'status' => 'submitted',
        ]);

        return back()->with('success', "Grievance submitted under tracking code: {$grvCode}. Institutional grievance ombudsman assigned.");
    }

    public function markAllNotificationsRead()
    {
        Auth::user()->notifications()->where('is_read', false)->update(['is_read' => true, 'read_at' => now()]);
        return back()->with('success', 'All notifications marked as read.');
    }
}

