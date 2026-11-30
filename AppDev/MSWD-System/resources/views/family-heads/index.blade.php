@extends('layouts.app')
@section('title', 'Family Heads | MSWDO Kabacan')
@section('page-title', 'Family Heads')
@section('breadcrumb', 'Family Heads')

@section('content')
    <div class="page-heading">
        <div>
            <div class="eyebrow">MASTERLIST</div>
            <h1>Family Heads</h1>
            <p>Search, manage, and monitor registered family heads across all barangays.</p>
        </div>
        <div class="button-group">
            <a href="{{ route('family-heads.export', request()->query()) }}" class="button button-secondary">Export CSV</a>
            <a href="{{ route('beneficiaries.create') }}" class="button button-primary">+ Add Beneficiary</a>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    <section class="card">
        <form method="GET" action="{{ route('family-heads.index') }}" class="filter-toolbar">
            <div class="search-box">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7" /><path d="m16 16 5 5" /></svg>
                <input name="search" type="search" value="{{ request('search') }}" placeholder="Search name, ID, contact, or purok" aria-label="Search family heads">
            </div>
            <select name="barangay_id" aria-label="Filter by barangay">
                <option value="">All Barangays</option>
                @foreach ($barangays as $barangay)
                    <option value="{{ $barangay->id }}" @selected((string) request('barangay_id') === (string) $barangay->id)>
                        {{ $barangay->name }}
                    </option>
                @endforeach
            </select>
            <select name="sex" aria-label="Filter by sex">
                <option value="">All Sexes</option>
                @foreach (['Male', 'Female'] as $sex)
                    <option value="{{ $sex }}" @selected(request('sex') === $sex)>{{ $sex }}</option>
                @endforeach
            </select>
            <select name="status" aria-label="Filter by verification status">
                <option value="">All Statuses</option>
                @foreach (['Verified', 'Pending', 'Needs Correction', 'Rejected'] as $status)
                    <option value="{{ $status }}" @selected(request('status') === $status)>{{ $status }}</option>
                @endforeach
            </select>
            <button type="submit" class="button button-secondary">Apply Filters</button>
        </form>

        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Full Name</th>
                        <th>Sex</th>
                        <th>Age</th>
                        <th>Purok</th>
                        <th>Barangay</th>
                        <th>Contact No.</th>
                        <th>Family Members</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($familyHeads as $familyHead)
                        <tr>
                            <td class="mono">BEN-{{ str_pad((string) $familyHead->id, 6, '0', STR_PAD_LEFT) }}</td>
                            <td><strong>{{ $familyHead->full_name }}</strong></td>
                            <td>{{ $familyHead->sex }}</td>
                            <td>{{ $familyHead->date_of_birth->age }}</td>
                            <td>{{ $familyHead->purok ?: '—' }}</td>
                            <td>{{ $familyHead->barangay->name }}</td>
                            <td>{{ $familyHead->contact_number ?: '—' }}</td>
                            <td>{{ $familyHead->familyHead->household_members ?? '—' }}</td>
                            <td><x-status-badge :status="$familyHead->verification_status" /></td>
                            <td>
                                <div class="beneficiary-actions">
                                    <a href="{{ route('family-heads.show', $familyHead) }}" class="button button-secondary">Review</a>
                                    <a href="{{ route('family-heads.edit', $familyHead) }}" class="button button-secondary">Edit</a>
                                    <form method="POST"
                                          action="{{ route('family-heads.destroy', $familyHead) }}"
                                          onsubmit="return confirm('Remove this family-head designation? The beneficiary record will be preserved.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="button button-danger">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10">
                                <div class="empty-state table-empty-state">
                                    <strong>No family heads found</strong>
                                    <p>Registered family heads matching the active filters will appear here.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination-wrap">
            {{ $familyHeads->links() }}
        </div>
    </section>
@endsection
