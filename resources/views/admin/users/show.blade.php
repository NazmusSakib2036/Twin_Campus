@extends('layouts.app')

@section('title', '360° Account Inspector: ' . $user->name)

@section('content')
<div style="display: flex; flex-direction: column; gap: 1.5rem;" x-data="{ activeTab: 'overview', resetPwdModal: false, deleteModal: false, unlockModal: false }">
    <!-- Top Breadcrumb & Back Action -->
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
        <div style="display: flex; align-items: center; gap: 0.75rem;">
            <a href="{{ route('admin.users.index') }}" class="tc-btn tc-btn-outline tc-btn-sm">
                <i data-lucide="arrow-left" style="width: 15px; height: 15px;"></i> Back to User Accounts
            </a>
            <div style="font-size: 0.85rem; color: var(--text-muted);">
                360° User Account Inspector &bull; <span style="font-family: monospace; font-weight: 700; color: var(--primary);">{{ $user->system_id }}</span>
            </div>
        </div>

        <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
            @if(!$user->isProfileApproved() || !$user->official_id)
                <form action="{{ route('admin.users.approve-direct', $user) }}" method="POST" style="display: inline;" onsubmit="return confirm('Approve profile and issue Official ID for {{ addslashes($user->name) }}?');">
                    @csrf
                    <button type="submit" class="tc-btn tc-btn-success tc-btn-sm">
                        <i data-lucide="check-circle" style="width: 14px; height: 14px;"></i> Approve & Issue Official ID
                    </button>
                </form>
            @else
                <button type="button" @click="unlockModal = true" class="tc-btn tc-btn-outline tc-btn-sm">
                    <i data-lucide="unlock" style="width: 14px; height: 14px;"></i> Grant Profile Edit Unlock
                </button>
            @endif

            <button type="button" @click="resetPwdModal = true" class="tc-btn tc-btn-outline tc-btn-sm">
                <i data-lucide="key" style="width: 14px; height: 14px;"></i> Reset Password
            </button>

            @if($user->id !== auth()->id())
                <form action="{{ route('admin.users.toggle-status', $user) }}" method="POST" style="display: inline;">
                    @csrf
                    <button type="submit" class="tc-btn tc-btn-outline tc-btn-sm" style="{{ $user->status === 'active' ? 'color: var(--accent-warning); border-color: var(--accent-warning);' : 'color: var(--accent-success); border-color: var(--accent-success);' }}">
                        <i data-lucide="power" style="width: 14px; height: 14px;"></i> {{ $user->status === 'active' ? 'Suspend Account' : 'Reactivate Account' }}
                    </button>
                </form>

                <button type="button" @click="deleteModal = true" class="tc-btn tc-btn-danger tc-btn-sm">
                    <i data-lucide="trash-2" style="width: 14px; height: 14px;"></i> Move to Recycle Bin
                </button>
            @endif
        </div>
    </div>

    <!-- User Summary Banner Card -->
    <div class="tc-card">
        <div class="tc-card-body" style="padding: 1.75rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1.5rem;">
            <div style="display: flex; align-items: center; gap: 1.25rem; flex-wrap: wrap;">
                @if($user->avatar_url)
                    <img src="{{ asset($user->avatar_url) }}" alt="{{ $user->name }}" style="width: 78px; height: 78px; border-radius: 16px; object-fit: cover; border: 2px solid var(--border-subtle); box-shadow: var(--shadow-sm);">
                @else
                    <div style="width: 78px; height: 78px; border-radius: 16px; background: linear-gradient(135deg, var(--primary), var(--secondary)); color: white; display: flex; align-items: center; justify-content: center; font-size: 1.85rem; font-weight: 800;">
                        {{ strtoupper(substr($user->name, 0, 2)) }}
                    </div>
                @endif

                <div>
                    <div style="display: flex; align-items: center; gap: 0.6rem; flex-wrap: wrap; margin-bottom: 0.3rem;">
                        <h1 style="font-size: 1.45rem; font-weight: 800; color: var(--text-main); letter-spacing: -0.4px;">{{ $user->name }}</h1>
                        <span class="tc-badge tc-badge-{{ $user->status === 'active' ? 'success' : 'danger' }}">{{ ucfirst($user->status) }}</span>
                        <span class="tc-badge tc-badge-neutral">{{ $user->role_name }}</span>
                        @if($user->face_auth_enabled)
                            <span class="tc-badge tc-badge-info"><i data-lucide="scan-face" style="width: 12px; height: 12px;"></i> Face Auth Active</span>
                        @endif
                    </div>

                    <div style="font-size: 0.85rem; color: var(--text-muted); display: flex; gap: 1.25rem; flex-wrap: wrap;">
                        <span><strong>Email:</strong> {{ $user->email }}</span>
                        <span><strong>Phone:</strong> {{ $user->phone ?? 'N/A' }}</span>
                        <span><strong>Official ID:</strong> <span style="font-family: monospace; font-weight: 700; color: var(--primary);">{{ $user->official_id ?? 'Unissued' }}</span></span>
                        <span><strong>Department:</strong> {{ $user->department?->name ?? 'University Wide' }}</span>
                    </div>
                </div>
            </div>

            <div style="text-align: right;">
                <div style="font-size: 0.72rem; color: var(--text-muted); text-transform: uppercase; font-weight: 700;">Last Sign In</div>
                <div style="font-size: 0.88rem; font-weight: 700; color: var(--text-main);">
                    {{ $user->last_login_at ? $user->last_login_at->format('M d, Y g:i A') : 'Never logged in' }}
                </div>
                @if($user->last_login_ip)
                    <div style="font-size: 0.72rem; font-family: monospace; color: var(--text-subtle);">IP: {{ $user->last_login_ip }}</div>
                @endif
            </div>
        </div>
    </div>

    <!-- Navigation Tabs -->
    <div style="display: flex; gap: 0.5rem; border-bottom: 1px solid var(--border-subtle); padding-bottom: 0.65rem; flex-wrap: wrap;">
        <button type="button" @click="activeTab = 'overview'" :class="activeTab === 'overview' ? 'tc-btn tc-btn-primary tc-btn-sm' : 'tc-btn tc-btn-outline tc-btn-sm'">
            <i data-lucide="user" style="width: 14px; height: 14px;"></i> Profile & Documents
        </button>
        <button type="button" @click="activeTab = 'activity'" :class="activeTab === 'activity' ? 'tc-btn tc-btn-primary tc-btn-sm' : 'tc-btn tc-btn-outline tc-btn-sm'">
            <i data-lucide="activity" style="width: 14px; height: 14px;"></i> Activity, Logins & Audits ({{ $loginLogs->count() + $activityLogs->count() }})
        </button>
        <button type="button" @click="activeTab = 'finance'" :class="activeTab === 'finance' ? 'tc-btn tc-btn-primary tc-btn-sm' : 'tc-btn tc-btn-outline tc-btn-sm'">
            <i data-lucide="banknote" style="width: 14px; height: 14px;"></i> Fees & Payments ({{ $invoices->count() }})
        </button>
        <button type="button" @click="activeTab = 'academics'" :class="activeTab === 'academics' ? 'tc-btn tc-btn-primary tc-btn-sm' : 'tc-btn tc-btn-outline tc-btn-sm'">
            <i data-lucide="award" style="width: 14px; height: 14px;"></i> Academics & Results ({{ $results->count() }})
        </button>
        <button type="button" @click="activeTab = 'security'" :class="activeTab === 'security' ? 'tc-btn tc-btn-primary tc-btn-sm' : 'tc-btn tc-btn-outline tc-btn-sm'">
            <i data-lucide="shield-check" style="width: 14px; height: 14px;"></i> Roles & Advanced Security
        </button>
    </div>

    <!-- TAB 1: PROFILE & DOCUMENTS -->
    <div x-show="activeTab === 'overview'" style="display: flex; flex-direction: column; gap: 1.5rem;">
        <div class="tc-grid tc-grid-2">
            <!-- Profile Attributes Card -->
            <div class="tc-card">
                <div class="tc-card-header">
                    <h2 class="tc-card-title">
                        <i data-lucide="id-card" style="width: 18px; height: 18px; color: var(--primary);"></i>
                        Institutional Profile Information
                    </h2>
                    <span class="tc-badge tc-badge-{{ $user->isProfileApproved() ? 'success' : 'warning' }}">
                        {{ ucfirst(str_replace('_', ' ', $user->profile_completion_status)) }}
                    </span>
                </div>
                <div class="tc-card-body">
                    @php $p = $user->active_profile; @endphp
                    <div class="tc-grid tc-grid-2" style="row-gap: 1rem;">
                        <div>
                            <div style="font-size: 0.72rem; color: var(--text-muted); font-weight: 700;">FULL LEGAL NAME</div>
                            <div style="font-weight: 700;">{{ $p?->full_legal_name ?? $user->name }}</div>
                        </div>
                        <div>
                            <div style="font-size: 0.72rem; color: var(--text-muted); font-weight: 700;">NATIONAL ID / PASSPORT</div>
                            <div style="font-weight: 700; font-family: monospace; color: var(--primary);">{{ $p?->national_id ?? 'Not provided' }}</div>
                        </div>
                        <div>
                            <div style="font-size: 0.72rem; color: var(--text-muted); font-weight: 700;">DATE OF BIRTH</div>
                            <div style="font-weight: 600;">{{ $p?->date_of_birth?->format('M d, Y') ?? 'Not provided' }}</div>
                        </div>
                        <div>
                            <div style="font-size: 0.72rem; color: var(--text-muted); font-weight: 700;">GENDER & BLOOD GROUP</div>
                            <div style="font-weight: 600;">{{ ucfirst($p?->gender ?? 'N/A') }} ({{ $p?->blood_group ?? 'N/A' }})</div>
                        </div>
                        <div>
                            <div style="font-size: 0.72rem; color: var(--text-muted); font-weight: 700;">EMERGENCY CONTACT</div>
                            <div style="font-weight: 600;">{{ $p?->emergency_contact ?? 'Not provided' }}</div>
                        </div>
                        <div>
                            <div style="font-size: 0.72rem; color: var(--text-muted); font-weight: 700;">ACCOUNT TYPE</div>
                            <div style="font-weight: 700; text-transform: uppercase;">{{ $user->account_type }}</div>
                        </div>

                        @if($user->isStudent() && $p)
                            <div>
                                <div style="font-size: 0.72rem; color: var(--text-muted); font-weight: 700;">PROGRAM & CATEGORY</div>
                                <div style="font-weight: 600;">{{ $p->program?->code ?? 'CSE' }} &bull; {{ ucfirst($p->student_category ?? 'regular') }}</div>
                            </div>
                            <div>
                                <div style="font-size: 0.72rem; color: var(--text-muted); font-weight: 700;">LEGAL GUARDIAN</div>
                                <div style="font-weight: 600;">{{ $p->guardian_name ?? 'N/A' }} ({{ $p->guardian_phone ?? 'N/A' }})</div>
                            </div>
                        @elseif($user->isFaculty() && $p)
                            <div>
                                <div style="font-size: 0.72rem; color: var(--text-muted); font-weight: 700;">DESIGNATION</div>
                                <div style="font-weight: 600;">{{ $p->designation?->title ?? 'Faculty' }}</div>
                            </div>
                            <div>
                                <div style="font-size: 0.72rem; color: var(--text-muted); font-weight: 700;">SPECIALIZATION</div>
                                <div style="font-weight: 600;">{{ $p->specialization ?? 'N/A' }}</div>
                            </div>
                            <div>
                                <div style="font-size: 0.72rem; color: var(--text-muted); font-weight: 700;">OFFICE &amp; HOURS</div>
                                <div style="font-weight: 600;">{{ $p->room_number ?? 'TBA' }} &bull; {{ $p->office_hours ?? 'By appointment' }}</div>
                            </div>
                            <div>
                                <div style="font-size: 0.72rem; color: var(--text-muted); font-weight: 700;">EXPERIENCE &amp; RESEARCH</div>
                                <div style="font-weight: 600;">{{ $p->experience_years ?? 0 }} yrs @if(!is_null($p->publications_count)) &bull; {{ $p->publications_count }} Publications @endif</div>
                            </div>
                            <div style="grid-column: 1 / -1; background: var(--bg-body); border: 1px solid var(--border-subtle); border-radius: 10px; padding: 0.85rem;">
                                <div style="font-size: 0.72rem; color: var(--text-muted); font-weight: 800; margin-bottom: 0.5rem;">STRUCTURED ACADEMIC QUALIFICATIONS</div>
                                <div style="display: grid; gap: 0.45rem; font-size: 0.83rem;">
                                    @if($p->bsc_university)
                                        <div><strong>B.Sc. / Honours (Required):</strong> {{ $p->bsc_degree ?? 'B.Sc.' }} &mdash; {{ $p->bsc_university }} ({{ $p->bsc_passing_year ?? 'N/A' }} &bull; CGPA: {{ $p->bsc_cgpa ?? 'N/A' }})</div>
                                    @endif
                                    @if($p->msc_university || $p->msc_degree)
                                        <div><strong>M.Sc. / Masters:</strong> {{ $p->msc_degree ?? 'M.Sc.' }} &mdash; {{ $p->msc_university ?? 'N/A' }} ({{ $p->msc_passing_year ?? 'N/A' }} @if($p->msc_cgpa) &bull; CGPA: {{ $p->msc_cgpa }} @endif)</div>
                                    @endif
                                    @if($p->phd_university || $p->phd_degree)
                                        <div><strong>Ph.D. / Doctorate:</strong> {{ $p->phd_degree ?? 'Ph.D.' }} &mdash; {{ $p->phd_university ?? 'N/A' }} ({{ $p->phd_passing_year ?? $p->phd_status ?? 'Awarded' }})</div>
                                    @endif
                                    @if(!$p->bsc_university && $p->academic_qualification)
                                        <div>{{ $p->academic_qualification }}</div>
                                    @endif
                                </div>
                            </div>
                        @elseif(($user->account_type === 'staff' || $user->account_type === 'admin') && $p)
                            <div>
                                <div style="font-size: 0.72rem; color: var(--text-muted); font-weight: 700;">DESIGNATION</div>
                                <div style="font-weight: 600;">{{ $p->designation?->title ?? ucfirst($user->account_type) }}</div>
                            </div>
                            <div>
                                <div style="font-size: 0.72rem; color: var(--text-muted); font-weight: 700;">SHIFT &amp; DESK / OFFICE</div>
                                <div style="font-weight: 600;">{{ $p->shift ?? 'Standard' }} @if($p->office_desk) &bull; {{ $p->office_desk }} @endif</div>
                            </div>
                            @if(!empty($p->education_qualifications) && is_array($p->education_qualifications))
                                <div style="grid-column: 1 / -1; background: var(--bg-body); border: 1px solid var(--border-subtle); border-radius: 10px; padding: 0.85rem;">
                                    <div style="font-size: 0.72rem; color: var(--text-muted); font-weight: 800; margin-bottom: 0.45rem;">ACADEMIC &amp; PROFESSIONAL CREDENTIALS</div>
                                    <div style="display: grid; gap: 0.35rem; font-size: 0.82rem;">
                                        @foreach($p->education_qualifications as $qKey => $qVal)
                                            @if(!empty($qVal))
                                                <div><strong>{{ ucfirst(str_replace('_', ' ', $qKey)) }}:</strong> {{ is_array($qVal) ? implode(' • ', array_filter($qVal)) : $qVal }}</div>
                                            @endif
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        @endif

                        <div style="grid-column: 1 / -1;">
                            <div style="font-size: 0.72rem; color: var(--text-muted); font-weight: 700;">PRESENT ADDRESS</div>
                            <div style="font-weight: 500;">{{ $p?->present_address ?? $p?->address ?? 'Not provided' }}</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Digital ID Card & Uploaded Documents -->
            <div style="display: flex; flex-direction: column; gap: 1.5rem;">
                <div class="tc-card">
                    <div class="tc-card-header">
                        <h2 class="tc-card-title">
                            <i data-lucide="credit-card" style="width: 18px; height: 18px; color: var(--primary);"></i>
                            Digital Identity Card
                        </h2>
                        @if($user->digitalIdCard)
                            <span class="tc-badge tc-badge-{{ $user->digitalIdCard->is_active ? 'success' : 'danger' }}">
                                {{ $user->digitalIdCard->is_active ? 'Active' : 'Revoked' }}
                            </span>
                        @endif
                    </div>
                    <div class="tc-card-body">
                        @if($user->digitalIdCard)
                            <div style="font-size: 0.85rem; display: flex; flex-direction: column; gap: 0.45rem;">
                                <div><strong>Official ID:</strong> <span style="font-family: monospace; color: var(--primary); font-weight: 700;">{{ $user->digitalIdCard->official_id }}</span></div>
                                <div><strong>Card UUID:</strong> <span style="font-family: monospace;">{{ $user->digitalIdCard->card_uuid }}</span></div>
                                <div><strong>Valid Through:</strong> {{ $user->digitalIdCard->expiry_date?->format('F Y') ?? 'Indefinite' }}</div>
                                <div style="margin-top: 0.5rem;">
                                    <a href="{{ route('digital-id.verify-public', $user->digitalIdCard->qr_token) }}" target="_blank" class="tc-btn tc-btn-outline tc-btn-sm">
                                        <i data-lucide="external-link" style="width: 14px; height: 14px;"></i> Open Live Public ID Card
                                    </a>
                                </div>
                            </div>
                        @else
                            <div style="font-size: 0.85rem; color: var(--text-muted);">No Digital ID Card issued yet for this user.</div>
                        @endif
                    </div>
                </div>

                <div class="tc-card">
                    <div class="tc-card-header">
                        <h2 class="tc-card-title">
                            <i data-lucide="paperclip" style="width: 18px; height: 18px; color: var(--primary);"></i>
                            Uploaded Documents ({{ $user->profileDocuments->count() }})
                        </h2>
                    </div>
                    <div class="tc-card-body">
                        @forelse($user->profileDocuments as $doc)
                            <div style="display: flex; justify-content: space-between; align-items: center; padding: 0.65rem 0; border-bottom: 1px solid var(--border-subtle);">
                                <div>
                                    <div style="font-weight: 700; font-size: 0.85rem;">{{ $doc->document_name }}</div>
                                    <div style="font-size: 0.72rem; color: var(--text-muted); text-transform: uppercase;">{{ $doc->document_type }} &bull; {{ ucfirst($doc->verification_status) }}</div>
                                </div>
                                <a href="{{ asset($doc->file_path) }}" target="_blank" class="tc-btn tc-btn-outline tc-btn-sm">Inspect</a>
                            </div>
                        @empty
                            <div style="font-size: 0.85rem; color: var(--text-muted);">No verification documents uploaded.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- TAB 2: ACTIVITY, LOGIN & AUDIT LOGS -->
    <div x-show="activeTab === 'activity'" style="display: none; flex-direction: column; gap: 1.5rem;" x-cloak>
        <div class="tc-grid tc-grid-2">
            <!-- Login History -->
            <div class="tc-card">
                <div class="tc-card-header">
                    <h2 class="tc-card-title"><i data-lucide="log-in" style="width: 18px; height: 18px; color: var(--primary);"></i> Authentication & Login History</h2>
                </div>
                <div class="tc-card-body" style="padding: 0;">
                    <div class="tc-table-responsive">
                        <table class="tc-table">
                            <thead>
                                <tr>
                                    <th>Method</th>
                                    <th>Status</th>
                                    <th>IP Address</th>
                                    <th>Date / Time</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($loginLogs as $log)
                                    <tr>
                                        <td><span class="tc-badge tc-badge-neutral" style="text-transform: uppercase;">{{ $log->login_method }}</span></td>
                                        <td>
                                            <span class="tc-badge tc-badge-{{ $log->status === 'success' ? 'success' : 'danger' }}">{{ ucfirst($log->status) }}</span>
                                            @if($log->failure_reason)
                                                <div style="font-size: 0.7rem; color: var(--text-muted);">{{ $log->failure_reason }}</div>
                                            @endif
                                        </td>
                                        <td style="font-family: monospace; font-size: 0.78rem;">{{ $log->ip_address }}</td>
                                        <td style="font-size: 0.78rem; color: var(--text-muted);">{{ $log->created_at?->format('M d, Y H:i') }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" style="text-align: center; padding: 1.5rem; color: var(--text-muted);">No login logs recorded yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- System Activity & Profile Audit Trail -->
            <div class="tc-card">
                <div class="tc-card-header">
                    <h2 class="tc-card-title"><i data-lucide="history" style="width: 18px; height: 18px; color: var(--primary);"></i> System Activity & Profile Audit Logs</h2>
                </div>
                <div class="tc-card-body" style="padding: 0;">
                    <div class="tc-table-responsive">
                        <table class="tc-table">
                            <thead>
                                <tr>
                                    <th>Event</th>
                                    <th>Details / Reason</th>
                                    <th>Timestamp</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($user->profileAuditLogs as $alog)
                                    <tr>
                                        <td><span class="tc-badge tc-badge-info" style="text-transform: uppercase;">{{ $alog->event }}</span></td>
                                        <td style="font-size: 0.8rem;">{{ $alog->reason }} <br><small style="color: var(--text-muted);">By: {{ $alog->actor?->name ?? 'System' }}</small></td>
                                        <td style="font-size: 0.75rem; color: var(--text-muted);">{{ $alog->created_at?->format('M d, Y H:i') }}</td>
                                    </tr>
                                @empty
                                @endforelse
                                @forelse($activityLogs as $act)
                                    <tr>
                                        <td><span class="tc-badge tc-badge-neutral" style="text-transform: uppercase;">{{ $act->action }}</span></td>
                                        <td style="font-size: 0.8rem;">{{ $act->description }}</td>
                                        <td style="font-size: 0.75rem; color: var(--text-muted);">{{ $act->created_at?->format('M d, Y H:i') }}</td>
                                    </tr>
                                @empty
                                @endforelse
                                @if($user->profileAuditLogs->isEmpty() && $activityLogs->isEmpty())
                                    <tr><td colspan="3" style="text-align: center; padding: 1.5rem; color: var(--text-muted);">No system or profile audit records found.</td></tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- TAB 3: FEES, INVOICES & PAYMENTS -->
    <div x-show="activeTab === 'finance'" style="display: none; flex-direction: column; gap: 1.5rem;" x-cloak>
        <div class="tc-grid tc-grid-4">
            <div class="tc-card" style="padding: 1.25rem;">
                <div style="font-size: 0.72rem; color: var(--text-muted); font-weight: 700;">TOTAL BILLED</div>
                <div style="font-size: 1.35rem; font-weight: 800; color: var(--text-main); margin-top: 0.25rem;">&#2547;{{ number_format($financialSummary['total_billed'], 2) }}</div>
            </div>
            <div class="tc-card" style="padding: 1.25rem;">
                <div style="font-size: 0.72rem; color: var(--text-muted); font-weight: 700;">TOTAL PAID</div>
                <div style="font-size: 1.35rem; font-weight: 800; color: var(--accent-success); margin-top: 0.25rem;">&#2547;{{ number_format($financialSummary['total_paid'], 2) }}</div>
            </div>
            <div class="tc-card" style="padding: 1.25rem;">
                <div style="font-size: 0.72rem; color: var(--text-muted); font-weight: 700;">OUTSTANDING DUE</div>
                <div style="font-size: 1.35rem; font-weight: 800; color: {{ $financialSummary['total_due'] > 0 ? 'var(--accent-danger)' : 'var(--text-main)' }}; margin-top: 0.25rem;">&#2547;{{ number_format($financialSummary['total_due'], 2) }}</div>
            </div>
            <div class="tc-card" style="padding: 1.25rem;">
                <div style="font-size: 0.72rem; color: var(--text-muted); font-weight: 700;">WAIVER / SCHOLARSHIP</div>
                <div style="font-size: 1.35rem; font-weight: 800; color: var(--primary); margin-top: 0.25rem;">&#2547;{{ number_format($financialSummary['total_waiver'], 2) }}</div>
            </div>
        </div>

        <div class="tc-grid tc-grid-2">
            <!-- Student Invoices -->
            <div class="tc-card">
                <div class="tc-card-header">
                    <h2 class="tc-card-title">Fee Invoices</h2>
                    @if($user->isStudent())
                        <form action="{{ route('finance.generate-invoice', $user) }}" method="POST" style="display: inline;">
                            @csrf
                            <button type="submit" class="tc-btn tc-btn-primary tc-btn-sm">+ Generate Current Invoice</button>
                        </form>
                    @endif
                </div>
                <div class="tc-card-body" style="padding: 0;">
                    <div class="tc-table-responsive">
                        <table class="tc-table">
                            <thead>
                                <tr>
                                    <th>Invoice #</th>
                                    <th>Semester</th>
                                    <th>Payable</th>
                                    <th>Due</th>
                                    <th>Status</th>
                                    <th style="text-align: right;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($invoices as $inv)
                                    <tr>
                                        <td><a href="{{ route('finance.invoice', $inv) }}" style="font-family: monospace; font-weight: 700; color: var(--primary);">{{ $inv->invoice_number }}</a></td>
                                        <td>{{ $inv->semester?->name ?? 'N/A' }}</td>
                                        <td>&#2547;{{ number_format($inv->payable_amount, 2) }}</td>
                                        <td style="font-weight: 700; color: {{ $inv->due_amount > 0 ? 'var(--accent-danger)' : 'var(--accent-success)' }};">&#2547;{{ number_format($inv->due_amount, 2) }}</td>
                                        <td><span class="tc-badge tc-badge-{{ $inv->status === 'paid' ? 'success' : 'warning' }}">{{ ucfirst($inv->status) }}</span></td>
                                        <td style="text-align: right;">
                                            <a href="{{ route('finance.invoice', $inv) }}" class="tc-btn tc-btn-outline tc-btn-sm">
                                                {{ $inv->due_amount > 0 ? 'Collect / Pay' : 'Inspect' }}
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" style="text-align: center; padding: 1.5rem; color: var(--text-muted);">No fee invoices recorded for this user.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Payment Receipts -->
            <div class="tc-card">
                <div class="tc-card-header"><h2 class="tc-card-title">Payment Transactions</h2></div>
                <div class="tc-card-body" style="padding: 0;">
                    <div class="tc-table-responsive">
                        <table class="tc-table">
                            <thead>
                                <tr>
                                    <th>Receipt #</th>
                                    <th>Method</th>
                                    <th>Amount</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($payments as $pay)
                                    <tr>
                                        <td><a href="{{ route('finance.receipt', $pay) }}" style="font-family: monospace; font-weight: 700; color: var(--primary);">{{ $pay->payment_number }}</a></td>
                                        <td>{{ strtoupper($pay->payment_method) }}</td>
                                        <td style="font-weight: 700; color: var(--accent-success);">&#2547;{{ number_format($pay->amount, 2) }}</td>
                                        <td style="font-size: 0.78rem; color: var(--text-muted);">{{ $pay->payment_date?->format('M d, Y') }}</td>
                                        <td><span class="tc-badge tc-badge-success">{{ ucfirst($pay->status) }}</span></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" style="text-align: center; padding: 1.5rem; color: var(--text-muted);">No payment transactions recorded.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- TAB 4: ACADEMICS & RESULTS -->
    <div x-show="activeTab === 'academics'" style="display: none; flex-direction: column; gap: 1.5rem;" x-cloak>
        @if($user->isStudent() && $academicMetrics)
            <div class="tc-grid tc-grid-4">
                <div class="tc-card" style="padding: 1.25rem;">
                    <div style="font-size: 0.72rem; color: var(--text-muted); font-weight: 700;">CUMULATIVE GPA (CGPA)</div>
                    <div style="font-size: 1.45rem; font-weight: 800; color: var(--primary); margin-top: 0.25rem;">{{ number_format((float) ($academicMetrics['risk']['cgpa'] ?? 0), 2) }} / 4.00</div>
                </div>
                <div class="tc-card" style="padding: 1.25rem;">
                    <div style="font-size: 0.72rem; color: var(--text-muted); font-weight: 700;">ATTENDANCE RATE</div>
                    <div style="font-size: 1.45rem; font-weight: 800; color: var(--text-main); margin-top: 0.25rem;">{{ number_format((float) ($academicMetrics['attendance']['percentage'] ?? 100), 1) }}%</div>
                </div>
                <div class="tc-card" style="padding: 1.25rem;">
                    <div style="font-size: 0.72rem; color: var(--text-muted); font-weight: 700;">COMPLETED CREDITS</div>
                    <div style="font-size: 1.45rem; font-weight: 800; color: var(--accent-success); margin-top: 0.25rem;">{{ $user->studentProfile?->completed_credits ?? 0 }}</div>
                </div>
                <div class="tc-card" style="padding: 1.25rem;">
                    <div style="font-size: 0.72rem; color: var(--text-muted); font-weight: 700;">ACADEMIC RISK STANDING</div>
                    <div style="margin-top: 0.45rem;">
                        <span class="tc-badge tc-badge-{{ $academicMetrics['risk']['level'] === 'Good Standing' ? 'success' : 'warning' }}">
                            {{ $academicMetrics['risk']['level'] }}
                        </span>
                    </div>
                </div>
            </div>
        @endif

        <div class="tc-grid tc-grid-2">
            <!-- Exam Results / Grade Sheet -->
            <div class="tc-card">
                <div class="tc-card-header">
                    <h2 class="tc-card-title">Published Exam Results & Grades</h2>
                    @if($user->isStudent())
                        <a href="{{ route('academic.transcript', ['student_id' => $user->id]) }}" class="tc-btn tc-btn-primary tc-btn-sm">
                            <i data-lucide="file-text" style="width: 13px; height: 13px;"></i> Official Transcript
                        </a>
                    @endif
                </div>
                <div class="tc-card-body" style="padding: 0;">
                    <div class="tc-table-responsive">
                        <table class="tc-table">
                            <thead>
                                <tr>
                                    <th>Course</th>
                                    <th>Semester</th>
                                    <th>Marks</th>
                                    <th>Grade</th>
                                    <th>GPA</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($results as $res)
                                    <tr>
                                        <td><strong>{{ $res->course?->code }}</strong> <br><small style="color: var(--text-muted);">{{ $res->course?->title }}</small></td>
                                        <td>{{ $res->semester?->name ?? 'N/A' }}</td>
                                        <td>{{ number_format($res->total_marks, 1) }}</td>
                                        <td><span class="tc-badge tc-badge-info" style="font-weight: 800;">{{ $res->letter_grade }}</span></td>
                                        <td style="font-family: monospace; font-weight: 700;">{{ number_format($res->grade_point, 2) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" style="text-align: center; padding: 1.5rem; color: var(--text-muted);">No published exam results recorded.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Enrolled Courses / Taught Sections -->
            <div class="tc-card">
                <div class="tc-card-header">
                    <h2 class="tc-card-title">{{ $user->isFaculty() ? 'Assigned Courses & Teaching Sections' : 'Course Registrations' }}</h2>
                </div>
                <div class="tc-card-body" style="padding: 0;">
                    <div class="tc-table-responsive">
                        <table class="tc-table">
                            <thead>
                                <tr>
                                    <th>Course</th>
                                    <th>Section / Term</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @if($user->isFaculty())
                                    @php $assignedCoursesList = $user->facultyCourseAssignments ?? collect(); @endphp
                                    @forelse($assignedCoursesList as $asgn)
                                        <tr>
                                            <td><strong>{{ $asgn->course?->code }}</strong> - {{ $asgn->course?->title }}</td>
                                            <td>{{ $asgn->semester?->name ?? 'Running' }} @if($asgn->section_label) &bull; Sec {{ $asgn->section_label }} @endif</td>
                                            <td><span class="tc-badge tc-badge-{{ $asgn->is_active ? 'success' : 'neutral' }}">{{ ucfirst(str_replace('-', ' ', $asgn->role_type)) }}</span></td>
                                        </tr>
                                    @empty
                                        @forelse($user->taughtSections as $sec)
                                            <tr>
                                                <td><strong>{{ $sec->course?->code }}</strong> - {{ $sec->course?->title }}</td>
                                                <td>Section {{ $sec->name }}</td>
                                                <td><span class="tc-badge tc-badge-success">{{ ucfirst($sec->status ?? 'active') }}</span></td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="3" style="text-align: center; padding: 1.5rem; color: var(--text-muted);">No courses or teaching sections assigned.</td></tr>
                                        @endforelse
                                    @endforelse
                                @else
                                    @forelse($registrations as $reg)
                                        <tr>
                                            <td><strong>{{ $reg->section?->course?->code }}</strong> - {{ $reg->section?->course?->title }}</td>
                                            <td>Sec {{ $reg->section?->name }} &bull; {{ $reg->semester?->name }}</td>
                                            <td><span class="tc-badge tc-badge-info">{{ ucfirst($reg->status) }}</span></td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="3" style="text-align: center; padding: 1.5rem; color: var(--text-muted);">No course enrollments found.</td></tr>
                                    @endforelse
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- TAB 5: ROLES & ADVANCED SECURITY CONTROLS -->
    <div x-show="activeTab === 'security'" style="display: none; flex-direction: column; gap: 1.5rem;" x-cloak>
        <div class="tc-grid tc-grid-2">
            <!-- Update Role, Account Type & Department -->
            <div class="tc-card">
                <div class="tc-card-header">
                    <h2 class="tc-card-title"><i data-lucide="user-cog" style="width: 18px; height: 18px; color: var(--primary);"></i> Role, Account Type & Department Control</h2>
                </div>
                <form action="{{ route('admin.users.update-role', $user) }}" method="POST">
                    @csrf
                    <div class="tc-card-body">
                        <div class="tc-form-group">
                            <label class="tc-label">Account Category</label>
                            <select name="account_type" class="tc-select" required>
                                @foreach(['student', 'faculty', 'staff', 'admin'] as $type)
                                    <option value="{{ $type }}" {{ $user->account_type === $type ? 'selected' : '' }}>{{ ucfirst($type) }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="tc-form-group">
                            <label class="tc-label">Assigned Primary RBAC Role</label>
                            <select name="role_id" class="tc-select" required>
                                @foreach($roles as $role)
                                    <option value="{{ $role->id }}" {{ $user->roles->contains('id', $role->id) ? 'selected' : '' }}>{{ $role->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="tc-form-group">
                            <label class="tc-label">Department</label>
                            <select name="department_id" class="tc-select">
                                <option value="">University Wide / Administration</option>
                                @foreach($departments as $dept)
                                    <option value="{{ $dept->id }}" {{ $user->department_id === $dept->id ? 'selected' : '' }}>{{ $dept->name }} ({{ $dept->code }})</option>
                                @endforeach
                            </select>
                        </div>

                        <button type="submit" class="tc-btn tc-btn-primary">
                            <i data-lucide="save" style="width: 15px; height: 15px;"></i> Save Role & Department Mapping
                        </button>
                    </div>
                </form>
            </div>

            <!-- Biometric & Session Controls -->
            <div style="display: flex; flex-direction: column; gap: 1.5rem;">
                <div class="tc-card">
                    <div class="tc-card-header">
                        <h2 class="tc-card-title"><i data-lucide="shield" style="width: 18px; height: 18px; color: var(--primary);"></i> Session & Biometric Security Actions</h2>
                    </div>
                    <div class="tc-card-body" style="display: flex; flex-direction: column; gap: 1rem;">
                        <div style="display: flex; justify-content: space-between; align-items: center; padding-bottom: 0.85rem; border-bottom: 1px solid var(--border-subtle);">
                            <div>
                                <div style="font-weight: 700; font-size: 0.9rem;">Active Sessions Control</div>
                                <div style="font-size: 0.78rem; color: var(--text-muted);">Immediately log this account out across all browsers & devices.</div>
                            </div>
                            <form action="{{ route('admin.users.force-logout', $user) }}" method="POST">
                                @csrf
                                <button type="submit" class="tc-btn tc-btn-outline tc-btn-sm" {{ $user->id === auth()->id() ? 'disabled' : '' }}>Force Logout All</button>
                            </form>
                        </div>

                        <div style="display: flex; justify-content: space-between; align-items: center; padding-bottom: 0.85rem; border-bottom: 1px solid var(--border-subtle);">
                            <div>
                                <div style="font-weight: 700; font-size: 0.9rem;">Biometric Face Authentication</div>
                                <div style="font-size: 0.78rem; color: var(--text-muted);">
                                    Status: <strong>{{ $user->face_auth_enabled ? 'Enrolled & Active' : 'Not Enrolled' }}</strong>
                                </div>
                            </div>
                            <form action="{{ route('admin.users.clear-face', $user) }}" method="POST" onsubmit="return confirm('Reset face biometric data for {{ addslashes($user->name) }}?');">
                                @csrf
                                <button type="submit" class="tc-btn tc-btn-outline tc-btn-sm" {{ !$user->face_auth_enabled ? 'disabled' : '' }}>Reset Face Data</button>
                            </form>
                        </div>

                        @if($user->id !== auth()->id())
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <div>
                                    <div style="font-weight: 700; font-size: 0.9rem; color: var(--accent-danger);">Account Deletion (Recycle Bin)</div>
                                    <div style="font-size: 0.78rem; color: var(--text-muted);">Halt logins, deactivate Digital ID, and quarantine account in Recycle Bin.</div>
                                </div>
                                <button type="button" @click="deleteModal = true" class="tc-btn tc-btn-danger tc-btn-sm">Delete Account</button>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Reset Password Modal -->
    <div x-show="resetPwdModal" class="tc-modal-backdrop" style="display: none;" x-cloak>
        <div class="tc-modal" @click.outside="resetPwdModal = false" style="max-width: 440px;">
            <div class="tc-modal-header">
                <h3 style="font-weight: 800; font-size: 1.05rem;">Set New Password</h3>
                <button type="button" @click="resetPwdModal = false" style="background: none; border: none; color: var(--text-muted); cursor: pointer;"><i data-lucide="x" style="width: 18px; height: 18px;"></i></button>
            </div>
            <form action="{{ route('admin.users.reset-password', $user) }}" method="POST">
                @csrf
                <div class="tc-modal-body" style="padding: 1.5rem;">
                    <div class="tc-form-group">
                        <label class="tc-label">New Password <span class="required">*</span></label>
                        <input type="text" name="password" required minlength="6" class="tc-input" placeholder="Enter new password...">
                    </div>
                </div>
                <div class="tc-modal-footer">
                    <button type="button" @click="resetPwdModal = false" class="tc-btn tc-btn-outline">Cancel</button>
                    <button type="submit" class="tc-btn tc-btn-primary">Update Password</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Grant Edit Unlock Modal -->
    <div x-show="unlockModal" class="tc-modal-backdrop" style="display: none;" x-cloak>
        <div class="tc-modal" @click.outside="unlockModal = false" style="max-width: 480px;">
            <div class="tc-modal-header">
                <h3 style="font-weight: 800; font-size: 1.05rem;">Grant Profile Edit Permission</h3>
                <button type="button" @click="unlockModal = false" style="background: none; border: none; color: var(--text-muted); cursor: pointer;"><i data-lucide="x" style="width: 18px; height: 18px;"></i></button>
            </div>
            <form action="{{ route('admin.users.unlock-profile', $user) }}" method="POST">
                @csrf
                <div class="tc-modal-body" style="padding: 1.5rem;">
                    <div class="tc-form-group">
                        <label class="tc-label">Administrative Unlock Reason <span class="required">*</span></label>
                        <textarea name="reason" required minlength="5" class="tc-textarea" rows="2" placeholder="Explain authorization reason..."></textarea>
                    </div>
                </div>
                <div class="tc-modal-footer">
                    <button type="button" @click="unlockModal = false" class="tc-btn tc-btn-outline">Cancel</button>
                    <button type="submit" class="tc-btn tc-btn-primary">Unlock for Editing</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Soft-Delete to Recycle Bin Modal -->
    <div x-show="deleteModal" class="tc-modal-backdrop" style="display: none;" x-cloak>
        <div class="tc-modal" @click.outside="deleteModal = false" style="max-width: 480px;">
            <div class="tc-modal-header">
                <h3 style="font-weight: 800; font-size: 1.05rem; color: var(--accent-danger);">Move Account to Recycle Bin</h3>
                <button type="button" @click="deleteModal = false" style="background: none; border: none; color: var(--text-muted); cursor: pointer;"><i data-lucide="x" style="width: 18px; height: 18px;"></i></button>
            </div>
            <form action="{{ route('admin.users.destroy', $user) }}" method="POST">
                @csrf
                @method('DELETE')
                <div class="tc-modal-body" style="padding: 1.5rem;">
                    <div class="tc-alert tc-alert-warning" style="margin-bottom: 1rem;">
                        Deleting <strong>{{ $user->name }}</strong> removes them from active directories, stops all logins & sessions, and deactivates their Digital ID Card. They will remain recoverable in the Recycle Bin.
                    </div>
                    <div class="tc-form-group">
                        <label class="tc-label">Deletion Reason (Optional)</label>
                        <input type="text" name="reason" class="tc-input" placeholder="e.g. Account withdrawn / duplicate entry...">
                    </div>
                </div>
                <div class="tc-modal-footer">
                    <button type="button" @click="deleteModal = false" class="tc-btn tc-btn-outline">Cancel</button>
                    <button type="submit" class="tc-btn tc-btn-danger">Move to Recycle Bin</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

