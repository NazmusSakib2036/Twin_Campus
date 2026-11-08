@extends('layouts.app')

@section('title', 'Helpdesk Support & Grievance Ombudsman - Twin Campus')

@section('content')
<div class="space-y-6" x-data="{ tab: 'tickets' }">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-sm" style="color: var(--text-muted);">
                <a href="{{ route('dashboard') }}" class="hover:underline">Dashboard</a>
                <i data-lucide="chevron-right" class="w-4 h-4"></i>
                <span>Student Services</span>
                <i data-lucide="chevron-right" class="w-4 h-4"></i>
                <span>Helpdesk & Grievance</span>
            </div>
            <h1 class="text-2xl font-bold mt-1" style="color: var(--text-primary);">
                Helpdesk Support & Grievance Portal
            </h1>
            <p class="text-sm" style="color: var(--text-secondary);">
                Submit service requests to campus departments or file confidential grievances with the university ombudsman.
            </p>
        </div>
        <div class="flex items-center gap-2">
            <button @click="tab = 'tickets'" :class="tab === 'tickets' ? 'btn-primary' : 'btn-secondary'" class="btn text-xs py-2 px-4">
                <i data-lucide="life-buoy" class="w-4 h-4 inline mr-1"></i> Support Tickets
            </button>
            <button @click="tab = 'grievance'" :class="tab === 'grievance' ? 'btn-primary' : 'btn-secondary'" class="btn text-xs py-2 px-4">
                <i data-lucide="shield-alert" class="w-4 h-4 inline mr-1"></i> File Grievance
            </button>
        </div>
    </div>

    <!-- Tab 1: Support Tickets -->
    <div x-show="tab === 'tickets'" class="space-y-6">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- New Ticket Form (1 col) -->
            <div class="tc-card p-6">
                <h2 class="text-base font-bold mb-4 flex items-center gap-2" style="color: var(--text-primary);">
                    <i data-lucide="plus-circle" class="w-4 h-4 text-blue-500"></i>
                    <span>Submit Helpdesk Ticket</span>
                </h2>

                <form action="{{ route('support.tickets.store') }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label class="form-label">Category</label>
                        <select name="category" class="form-input text-xs" required>
                            <option value="academic">Academic & Registration</option>
                            <option value="accounts">Tuition & Accounts</option>
                            <option value="it_support">IT & Portal Support</option>
                            <option value="hostel">Hostel & Accommodation</option>
                            <option value="library">Library Services</option>
                        </select>
                    </div>

                    <div>
                        <label class="form-label">Priority</label>
                        <select name="priority" class="form-input text-xs" required>
                            <option value="low">Low - General Inquiry</option>
                            <option value="medium" selected>Medium - Operational Request</option>
                            <option value="high">High - Urgent Academic Blocker</option>
                        </select>
                    </div>

                    <div>
                        <label class="form-label">Subject</label>
                        <input type="text" name="subject" class="form-input text-xs" placeholder="Brief summary of issue" required>
                    </div>

                    <div>
                        <label class="form-label">Detailed Description</label>
                        <textarea name="description" rows="4" class="form-input text-xs" placeholder="Provide full details, course codes, or transaction references..." required></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary w-full text-xs py-2">
                        Submit Helpdesk Ticket
                    </button>
                </form>
            </div>

            <!-- Existing Tickets (2 cols) -->
            <div class="lg:col-span-2 tc-card p-6">
                <h2 class="text-base font-bold mb-4 flex items-center gap-2" style="color: var(--text-primary);">
                    <i data-lucide="list" class="w-4 h-4 text-blue-500"></i>
                    <span>My Service Requests ({{ $tickets->count() }})</span>
                </h2>

                @if($tickets->isEmpty())
                    <div class="text-center py-10 text-muted">
                        <i data-lucide="check-circle-2" class="w-10 h-10 mx-auto mb-2 text-emerald-500 opacity-60"></i>
                        <p class="text-sm">You have no active or pending support tickets.</p>
                    </div>
                @else
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Ticket #</th>
                                    <th>Category</th>
                                    <th>Subject</th>
                                    <th>Priority</th>
                                    <th>Status</th>
                                    <th>Created</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($tickets as $tkt)
                                    <tr>
                                        <td class="font-mono font-bold text-xs text-primary">{{ $tkt->ticket_number }}</td>
                                        <td><span class="badge badge-secondary text-2xs uppercase">{{ $tkt->category }}</span></td>
                                        <td class="font-medium text-xs">{{ $tkt->subject }}</td>
                                        <td>
                                            <span class="badge {{ $tkt->priority === 'high' ? 'badge-danger' : ($tkt->priority === 'medium' ? 'badge-warning' : 'badge-info') }} text-2xs uppercase">
                                                {{ $tkt->priority }}
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge {{ $tkt->status === 'resolved' ? 'badge-success' : 'badge-warning' }} text-2xs uppercase">
                                                {{ $tkt->status }}
                                            </span>
                                        </td>
                                        <td class="text-2xs text-muted">{{ $tkt->created_at->format('M d, Y') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Tab 2: Confidential Grievance Ombudsman -->
    <div x-show="tab === 'grievance'" class="space-y-6" x-cloak>
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Grievance Form -->
            <div class="tc-card p-6">
                <div class="flex items-center gap-2 mb-3">
                    <i data-lucide="shield" class="w-5 h-5 text-purple-500"></i>
                    <h2 class="text-base font-bold text-primary">Confidential Ombudsman</h2>
                </div>
                <p class="text-xs text-muted mb-4">
                    Grievances are directed strictly to the university ombudsman committee for confidential dispute resolution.
                </p>

                <form action="{{ route('support.grievances.store') }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label class="form-label">Category</label>
                        <select name="category" class="form-input text-xs" required>
                            <option value="unfair_grading">Academic Assessment Dispute</option>
                            <option value="harassment">Harassment or Discrimination</option>
                            <option value="administrative">Administrative Misconduct</option>
                            <option value="facility">Campus Safety or Facility Issue</option>
                        </select>
                    </div>

                    <div>
                        <label class="form-label">Subject</label>
                        <input type="text" name="subject" class="form-input text-xs" placeholder="Grievance subject" required>
                    </div>

                    <div>
                        <label class="form-label">Description & Facts</label>
                        <textarea name="description" rows="5" class="form-input text-xs" placeholder="Explain the incident, parties involved, dates, and redress sought..." required></textarea>
                    </div>

                    <div class="p-3 rounded-lg border flex items-start gap-2" style="background: var(--bg-hover); border-color: var(--border-color);">
                        <input type="checkbox" name="is_anonymous" value="1" id="is_anonymous" class="mt-0.5">
                        <label for="is_anonymous" class="text-xs cursor-pointer">
                            <strong class="text-primary block">Submit Anonymously</strong>
                            <span class="text-muted block text-2xs">Your user identity will be detached completely from the tracking code.</span>
                        </label>
                    </div>

                    <button type="submit" class="btn btn-primary w-full text-xs py-2 bg-purple-600 hover:bg-purple-700">
                        Submit Confidential Grievance
                    </button>
                </form>
            </div>

            <!-- Grievance Tracking List -->
            <div class="lg:col-span-2 tc-card p-6">
                <h2 class="text-base font-bold mb-4 flex items-center gap-2" style="color: var(--text-primary);">
                    <i data-lucide="folder-lock" class="w-4 h-4 text-purple-500"></i>
                    <span>My Tracked Grievance Submissions ({{ $grievances->count() }})</span>
                </h2>

                @if($grievances->isEmpty())
                    <div class="text-center py-10 text-muted">
                        <i data-lucide="shield-check" class="w-10 h-10 mx-auto mb-2 text-purple-500 opacity-60"></i>
                        <p class="text-sm">No grievances recorded under your active account.</p>
                    </div>
                @else
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Tracking Code</th>
                                    <th>Category</th>
                                    <th>Subject</th>
                                    <th>Type</th>
                                    <th>Status</th>
                                    <th>Submitted Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($grievances as $grv)
                                    <tr>
                                        <td class="font-mono font-bold text-xs text-primary">{{ $grv->tracking_code }}</td>
                                        <td><span class="badge badge-secondary text-2xs uppercase">{{ $grv->category }}</span></td>
                                        <td class="font-medium text-xs">{{ $grv->subject }}</td>
                                        <td>
                                            <span class="badge {{ $grv->is_anonymous ? 'badge-info' : 'badge-secondary' }} text-2xs">
                                                {{ $grv->is_anonymous ? 'Anonymous' : 'Attributed' }}
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge badge-warning text-2xs uppercase">
                                                {{ $grv->status }}
                                            </span>
                                        </td>
                                        <td class="text-2xs text-muted">{{ $grv->created_at->format('M d, Y') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
