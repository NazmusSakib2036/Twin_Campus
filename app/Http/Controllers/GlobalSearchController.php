<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\OfficialIdentityRecord;
use App\Models\Room;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class GlobalSearchController extends Controller
{
    public function search(Request $request)
    {
        $query = trim($request->input('q', ''));
        $user = Auth::user();

        if (empty($query)) {
            return view('search.index', ['query' => '', 'results' => []]);
        }

        $results = [
            'users' => [],
            'official_ids' => [],
            'courses' => [],
            'rooms' => [],
        ];

        // Search Users (Active only, automatically excludes soft-deleted in Recycle Bin)
        $userQuery = User::where('status', 'active')
            ->where(function ($q) use ($query) {
                $q->where('name', 'like', "%{$query}%")
                  ->orWhere('email', 'like', "%{$query}%")
                  ->orWhere('official_id', 'like', "%{$query}%");
            });

        // Department-level scope restriction if department head or faculty
        if ($user->hasRole('department-head') && $user->department_id) {
            $userQuery->where('department_id', $user->department_id);
        }

        $results['users'] = $userQuery->take(8)->get();

        // Search Official IDs (Exclude soft-deleted / inactive users)
        $results['official_ids'] = OfficialIdentityRecord::where('official_id', 'like', "%{$query}%")
            ->whereHas('user', fn ($q) => $q->where('status', 'active'))
            ->with('user')
            ->take(5)
            ->get();

        // Search Courses (SoftDeletes automatically excludes deleted courses)
        $results['courses'] = Course::where('status', 'active')
            ->where(function ($q) use ($query) {
                $q->where('code', 'like', "%{$query}%")
                  ->orWhere('title', 'like', "%{$query}%");
            })
            ->with('department')
            ->take(6)
            ->get();

        // Search Rooms in Digital Twin
        $results['rooms'] = Room::where('status', '!=', 'closed')
            ->where(function ($q) use ($query) {
                $q->where('room_number', 'like', "%{$query}%")
                  ->orWhere('name', 'like', "%{$query}%");
            })
            ->with('building')
            ->take(6)
            ->get();

        return view('search.index', compact('query', 'results'));
    }
}

