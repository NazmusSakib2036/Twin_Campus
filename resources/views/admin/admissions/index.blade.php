@extends('layouts.app')

@section('title', 'Admissions Directorate - Twin Campus')

@section('content')
<div class="space-y-6" x-data="{ openCandidateModal: false }">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-sm" style="color: var(--text-muted);">
                <a href="{{ route('dashboard') }}" class="hover:underline">Dashboard</a>
                <i data-lucide="chevron-right" class="w-4 h-4"></i>
                <span>Administration</span>
                <i data-lucide="chevron-right" class="w-4 h-4"></i>
                <span>Admissions & Intake</span>
            </div>
            <h1 class="text-2xl font-bold mt-1" style="color: var(--text-primary);">
                Student Admission & Intake Pipeline
            </h1>
            <p class="text-sm" style="color: var(--text-secondary);">
                Process prospective candidates, evaluate secondary merit scores, and approve admission to automatically generate student user accounts.
            </p>
        </div>
        <div class="flex items-center gap-3">
            <button @click="openCandidateModal = true" class="btn btn-primary flex items-center gap-2 shadow-sm">
                <i data-lucide="user-plus" class="w-4 h-4"></i>
                <span>Register Admission Candidate</span>
            </button>
        </div>
    </div>

    <!-- Applications Table -->
    <div class="tc-card p-6">
        <h2 class="text-lg font-bold mb-4 flex items-center gap-2" style="color: var(--text-primary);">
            <i data-lucide="graduation-cap" class="w-5 h-5 text-blue-500"></i>
            <span>Intake Applications</span>
        </h2>

        <div class="table-container">
            <table class="table">
                <thead>
                    <tr>
                        <th>Application #</th>
                        <th>Applicant Details</th>
                        <th>Program & Term</th>
                        <th>Merit Profile</th>
                        <th>Admission Status</th>
                        <th class="text-right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($admissions as $adm)
                        <tr>
                            <td class="font-mono font-bold" style="color: var(--brand-primary);">
                                {{ $adm->application_number }}
                            </td>
                            <td>
                                <div class="font-bold" style="color: var(--text-primary);">{{ $adm->applicant_name }}</div>
                                <div class="text-xs text-muted">{{ $adm->email }} &bull; {{ $adm->phone }}</div>
                            </td>
                            <td>
                                <div class="font-medium">{{ $adm->program?->name }}</div>
                                <div class="text-xs text-muted">{{ $adm->semester?->name }}</div>
                            </td>
                            <td>
                                <div class="text-xs">
                                    <span>SSC: <strong>{{ number_format($adm->ssc_gpa, 2) }}</strong></span> &bull;
                                    <span>HSC: <strong>{{ number_format($adm->hsc_gpa, 2) }}</strong></span>
                                </div>
                                <div class="text-xs text-muted">Test Score: <strong>{{ $adm->test_score ?? 'Waived' }}</strong></div>
                            </td>
                            <td>
                                <span class="badge {{ $adm->status === 'approved' ? 'badge-success' : 'badge-warning' }} uppercase text-2xs">
                                    {{ $adm->status }}
                                </span>
                            </td>
                            <td class="text-right">
                                @if($adm->status === 'applied')
                                    <form action="{{ route('admin.admissions.approve', $adm) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="btn btn-primary text-xs py-1 px-3 flex items-center gap-1 inline-flex">
                                            <i data-lucide="check" class="w-3.5 h-3.5"></i> Approve Admission
                                        </button>
                                    </form>
                                @else
                                    <span class="text-2xs text-emerald-600 font-semibold flex items-center justify-end gap-1">
                                        <i data-lucide="check-circle" class="w-3.5 h-3.5"></i> Enrolled
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-8 text-muted">
                                No admission applications currently in the queue.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">
            {{ $admissions->links() }}
        </div>
    </div>

    <!-- Candidate Registration Modal -->
    <div x-show="openCandidateModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50" x-cloak>
        <div @click.away="openCandidateModal = false" class="tc-card p-6 max-w-lg w-full max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between pb-4 border-b" style="border-color: var(--border-color);">
                <h3 class="text-lg font-bold" style="color: var(--text-primary);">Register Admission Candidate</h3>
                <button @click="openCandidateModal = false" class="text-muted hover:text-primary">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <form action="{{ route('admin.admissions.store') }}" method="POST" class="space-y-4 mt-4">
                @csrf
                <div>
                    <label class="form-label">Applicant Full Legal Name</label>
                    <input type="text" name="applicant_name" class="form-input" placeholder="e.g. Farhan Ahmed" required>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">Email Address</label>
                        <input type="email" name="email" class="form-input" placeholder="candidate@example.com" required>
                    </div>
                    <div>
                        <label class="form-label">Phone Number</label>
                        <input type="text" name="phone" class="form-input" placeholder="+880 1800 000000" required>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="form-label">Degree Program</label>
                        <select name="program_id" class="form-input" required>
                            @foreach($programs as $prog)
                                <option value="{{ $prog->id }}">{{ $prog->code }} - {{ $prog->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Intake Term</label>
                        <select name="semester_id" class="form-input" required>
                            @foreach($semesters as $sem)
                                <option value="{{ $sem->id }}">{{ $sem->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-3 gap-4">
                    <div>
                        <label class="form-label">SSC GPA</label>
                        <input type="number" step="0.01" min="0" max="5.00" name="ssc_gpa" class="form-input" placeholder="5.00" required>
                    </div>
                    <div>
                        <label class="form-label">HSC GPA</label>
                        <input type="number" step="0.01" min="0" max="5.00" name="hsc_gpa" class="form-input" placeholder="5.00" required>
                    </div>
                    <div>
                        <label class="form-label">Test Score</label>
                        <input type="number" step="0.5" min="0" max="100" name="test_score" class="form-input" placeholder="85.5">
                    </div>
                </div>

                <div class="pt-4 border-t flex items-center justify-end gap-3" style="border-color: var(--border-color);">
                    <button type="button" @click="openCandidateModal = false" class="btn btn-secondary">Cancel</button>
                    <button type="submit" class="btn btn-primary">Register Candidate</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

