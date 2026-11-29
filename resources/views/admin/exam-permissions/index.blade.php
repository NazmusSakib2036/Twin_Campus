@extends('layouts.app')

@section('title', 'Exam Permission Reviews - Twin Campus')

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.5rem;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
        <div>
            <h1 style="font-size: 1.5rem; font-weight: 700; color: var(--text-main);">
                Exam Permission &amp; Payment Review Queue
            </h1>
            <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.2rem;">
                Verify student pre-paid mobile/online transactions to issue One-Day Course Exam Permission QR codes, or reject invalid claims.
            </p>
        </div>
        <a href="{{ route('student.admit-card') }}" class="tc-btn tc-btn-outline" style="text-decoration: none;">
            Preview Student Admit Card Portal
        </a>
    </div>

    @if(session('success'))
        <div style="background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; padding: 0.85rem 1.1rem; border-radius: 8px; font-weight: 600;">
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div style="background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 0.85rem 1.1rem; border-radius: 8px; font-weight: 600;">
            {{ session('error') }}
        </div>
    @endif

    <!-- Stats Summary -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 1rem;">
        <div class="tc-card" style="padding: 1rem; border-left: 4px solid #f59e0b;">
            <div style="font-size: 0.72rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Pending Reviews</div>
            <div style="font-size: 1.5rem; font-weight: 800; color: #b45309;">{{ $counts['pending'] }}</div>
        </div>
        <div class="tc-card" style="padding: 1rem; border-left: 4px solid #10b981;">
            <div style="font-size: 0.72rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Total Approved</div>
            <div style="font-size: 1.5rem; font-weight: 800; color: #059669;">{{ $counts['approved'] }}</div>
        </div>
        <div class="tc-card" style="padding: 1rem; border-left: 4px solid #2563eb;">
            <div style="font-size: 0.72rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Valid Today</div>
            <div style="font-size: 1.5rem; font-weight: 800; color: #1d4ed8;">{{ $counts['valid_today'] }}</div>
        </div>
        <div class="tc-card" style="padding: 1rem; border-left: 4px solid #ef4444;">
            <div style="font-size: 0.72rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Rejected</div>
            <div style="font-size: 1.5rem; font-weight: 800; color: #dc2626;">{{ $counts['rejected'] }}</div>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="tc-card" style="padding: 1rem 1.25rem;">
        <form method="GET" style="display: flex; gap: 0.75rem; flex-wrap: wrap; align-items: center;">
            <select name="status" class="tc-input" style="min-width: 150px;">
                <option value="all" {{ $statusFilter === 'all' ? 'selected' : '' }}>All Statuses</option>
                <option value="pending" {{ $statusFilter === 'pending' ? 'selected' : '' }}>Pending Review</option>
                <option value="approved" {{ $statusFilter === 'approved' ? 'selected' : '' }}>Approved</option>
                <option value="rejected" {{ $statusFilter === 'rejected' ? 'selected' : '' }}>Rejected</option>
            </select>
            <select name="exam_type" class="tc-input" style="min-width: 150px;">
                <option value="all" {{ $examTypeFilter === 'all' ? 'selected' : '' }}>All Exams</option>
                <option value="midterm" {{ $examTypeFilter === 'midterm' ? 'selected' : '' }}>Midterm Exam</option>
                <option value="final" {{ $examTypeFilter === 'final' ? 'selected' : '' }}>Final Exam</option>
            </select>
            <input type="text" name="search" value="{{ $search }}" placeholder="Search student ID, name, phone, trx ID, or 6-digit code..." class="tc-input" style="flex: 1; min-width: 240px;">
            <button type="submit" class="tc-btn tc-btn-primary">Filter</button>
        </form>
    </div>

    <!-- Permission Queue Table -->
    <div class="tc-card" style="padding: 1.25rem;">
        <div class="tc-table-container">
            <table class="tc-table" style="width: 100%;">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Course &amp; Exam Date</th>
                        <th>Payment Proof Details</th>
                        <th>Status / QR Code</th>
                        <th>Admin Decision</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($permissions as $perm)
                        <tr>
                            <td>
                                <div style="font-weight: 700;">{{ $perm->student?->name }}</div>
                                <div class="text-xs text-muted">{{ $perm->student?->official_id ?? $perm->student?->system_id }}</div>
                                <div class="text-xs text-muted">{{ $perm->student?->studentProfile?->program?->code ?? '' }}</div>
                            </td>
                            <td>
                                <div style="font-weight: 700; color: var(--primary);">{{ $perm->course?->code }}</div>
                                <div class="text-xs">{{ $perm->course?->title }}</div>
                                <div class="text-xs text-muted" style="margin-top: 0.25rem;">
                                    {{ strtoupper($perm->exam_type) }} &bull; Date: <strong>{{ $perm->exam_date?->format('d M Y') }}</strong>
                                </div>
                            </td>
                            <td class="text-xs">
                                <div><strong>Amount:</strong> BDT {{ number_format((float) $perm->paid_amount, 2) }}</div>
                                <div><strong>Channel:</strong> {{ strtoupper(str_replace('_', ' ', $perm->payment_channel)) }}</div>
                                @if($perm->sender_phone)
                                    <div><strong>Phone:</strong> {{ $perm->sender_phone }}</div>
                                @endif
                                @if($perm->transaction_id)
                                    <div><strong>Trx ID:</strong> <code>{{ $perm->transaction_id }}</code></div>
                                @endif
                                @if($perm->student_note)
                                    <div style="color: var(--text-muted); margin-top: 2px;">Note: {{ $perm->student_note }}</div>
                                @endif
                            </td>
                            <td>
                                @if($perm->status === 'approved')
                                    <span style="padding: 0.2rem 0.55rem; border-radius: 999px; font-size: 0.72rem; font-weight: 700; background: #dcfce7; color: #166534;">
                                        APPROVED
                                    </span>
                                    @if($perm->isExpired())
                                        <div class="text-xs" style="color: #dc2626; margin-top: 0.25rem; font-weight: 700;">Expired ({{ $perm->exam_date->format('d M') }})</div>
                                    @elseif($perm->short_code)
                                        <div class="text-xs" style="margin-top: 0.3rem;">
                                            <a href="{{ $perm->short_verify_url }}" target="_blank" style="font-family: monospace; font-weight: 800; color: #2563eb;">
                                                #{{ $perm->short_code }}
                                            </a>
                                        </div>
                                    @endif
                                @elseif($perm->status === 'rejected')
                                    <span style="padding: 0.2rem 0.55rem; border-radius: 999px; font-size: 0.72rem; font-weight: 700; background: #fee2e2; color: #991b1b;">
                                        REJECTED
                                    </span>
                                    <div class="text-xs" style="color: #b91c1c; margin-top: 0.25rem;">{{ $perm->rejection_reason }}</div>
                                @else
                                    <span style="padding: 0.2rem 0.55rem; border-radius: 999px; font-size: 0.72rem; font-weight: 700; background: #fef3c7; color: #92400e;">
                                        PENDING REVIEW
                                    </span>
                                @endif
                            </td>
                            <td style="min-width: 220px;">
                                @if($perm->status === 'pending')
                                    <form method="POST" action="{{ route('admin.exam-permissions.approve', $perm) }}" style="margin-bottom: 0.45rem;">
                                        @csrf
                                        <label style="display: flex; align-items: center; gap: 0.35rem; font-size: 0.72rem; color: var(--text-muted); margin-bottom: 0.3rem;">
                                            <input type="checkbox" name="credit_to_invoice" value="1" checked>
                                            Credit BDT {{ number_format((float) $perm->paid_amount, 0) }} to invoice
                                        </label>
                                        <button type="submit" class="tc-btn" style="width: 100%; background: #059669; color: #fff; font-size: 0.76rem; font-weight: 700; padding: 0.38rem 0.7rem;">
                                            Approve &amp; Issue QR
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.exam-permissions.reject', $perm) }}" style="display: flex; gap: 0.35rem;">
                                        @csrf
                                        <input type="text" name="rejection_reason" placeholder="Rejection reason..." required class="tc-input" style="font-size: 0.74rem; padding: 0.3rem 0.45rem; flex: 1;">
                                        <button type="submit" class="tc-btn" style="background: #dc2626; color: #fff; font-size: 0.74rem; font-weight: 700; padding: 0.35rem 0.6rem;">
                                            Reject
                                        </button>
                                    </form>
                                @else
                                    <div class="text-xs text-muted">
                                        Reviewed by {{ $perm->reviewer?->name ?? 'System Auto' }}
                                        @if($perm->reviewed_at)
                                            <br>{{ $perm->reviewed_at->format('d M Y, h:i A') }}
                                        @endif
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="text-align: center; padding: 2rem; color: var(--text-muted);">
                                No exam permission requests found matching the current filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div style="margin-top: 1rem;">
            {{ $permissions->links() }}
        </div>
    </div>
</div>
@endsection
