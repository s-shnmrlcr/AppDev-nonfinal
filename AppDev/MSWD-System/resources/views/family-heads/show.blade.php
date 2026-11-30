@extends('layouts.app')
@section('title', 'Family Head Details | MSWDO Kabacan')
@section('page-title', 'Family Head Details')
@section('breadcrumb', 'Family Heads / View')

@section('content')
    <div class="page-heading">
        <div>
            <div class="eyebrow">BEN-{{ str_pad((string) $beneficiary->id, 6, '0', STR_PAD_LEFT) }}</div>
            <h1>{{ $beneficiary->full_name }}</h1>
            <p>Review family head, household, and registration information.</p>
        </div>
        <div class="button-group">
            <a href="{{ route('family-heads.edit', $beneficiary) }}" class="button button-secondary">Edit</a>
            <a href="{{ route('family-heads.index') }}" class="button button-secondary">Back to Family Heads</a>
        </div>
    </div>

    <section class="card form-section">
        <div class="section-heading"><h3>Personal Information</h3></div>
        <div class="detail-grid">
            <div><span>Full Name</span><strong>{{ $beneficiary->full_name }}</strong></div>
            <div><span>Date of Birth</span><strong>{{ $beneficiary->date_of_birth->format('F j, Y') }} ({{ $beneficiary->date_of_birth->age }} years old)</strong></div>
            <div><span>Sex</span><strong>{{ $beneficiary->sex }}</strong></div>
            <div><span>Civil Status</span><strong>{{ $beneficiary->civil_status ?: '—' }}</strong></div>
            <div><span>Contact Number</span><strong>{{ $beneficiary->contact_number ?: '—' }}</strong></div>
            <div><span>Purok</span><strong>{{ $beneficiary->purok ?: '—' }}</strong></div>
            <div><span>Barangay</span><strong>{{ $beneficiary->barangay->name }}</strong></div>
            <div><span>Sector</span><strong>{{ $beneficiary->sector }}</strong></div>
            <div><span>Verification Status</span><strong><x-status-badge :status="$beneficiary->verification_status" /></strong></div>
            <div><span>Registered By</span><strong>{{ $registrationStaffName ?: '—' }}</strong></div>
        </div>
    </section>

    @if ($beneficiary->familyHead)
        <section class="card form-section">
            <div class="section-heading"><h3>Household Information</h3></div>
            <div class="detail-grid">
                <div><span>Household Members</span><strong>{{ $beneficiary->familyHead->household_members ?? '—' }}</strong></div>
                <div><span>Dependents</span><strong>{{ $beneficiary->familyHead->dependents ?? '—' }}</strong></div>
                <div><span>Children</span><strong>{{ $beneficiary->familyHead->children ?? '—' }}</strong></div>
                <div><span>Senior Citizens</span><strong>{{ $beneficiary->familyHead->senior_citizens ?? '—' }}</strong></div>
                <div><span>PWD Members</span><strong>{{ $beneficiary->familyHead->pwd_members ?? '—' }}</strong></div>
                <div><span>Occupation</span><strong>{{ $beneficiary->familyHead->occupation ?: '—' }}</strong></div>
                <div><span>Source of Income</span><strong>{{ $beneficiary->familyHead->source_of_income ?: '—' }}</strong></div>
                <div><span>Monthly Estimated Income</span><strong>{{ $beneficiary->familyHead->monthly_estimated_income !== null ? number_format((float) $beneficiary->familyHead->monthly_estimated_income, 2) : '—' }}</strong></div>
                <div><span>Employment Status</span><strong>{{ $beneficiary->familyHead->employment_status ?: '—' }}</strong></div>
            </div>
        </section>
    @endif

    @if ($beneficiary->review_remarks)
        <section class="card form-section">
            <div class="section-heading"><h3>Review Remarks</h3></div>
            <p>{{ $beneficiary->review_remarks }}</p>
        </section>
    @endif
@endsection
