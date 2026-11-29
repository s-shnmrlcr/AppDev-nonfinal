{{-- -shaine: Displays assistance program cards and their management actions. --}}
{{-- ryzza: Added list view toggle and search bar. --}}
@extends('layouts.app')
@section('title', 'Payout Programs | MSWDO Kabacan')
@section('page-title', 'Payout Programs')
@section('breadcrumb', 'Payout Programs')

@section('content')
    <style>
        .programs-toolbar {
            margin-bottom: 1.25rem;
        }

        .programs-toolbar .filter-toolbar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.75rem;
        }

        .programs-toolbar .search-box {
            position: relative;
            flex: 1;
            min-width: 240px;
        }

        .programs-toolbar .search-box svg {
            pointer-events: none;
        }

        .programs-toolbar .search-box input {
            width: 100%;
            position: relative;
            z-index: 1;
        }

        .view-switch-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            margin-left: auto;
            white-space: nowrap;
        }

        .view-switch-btn svg {
            width: 16px;
            height: 16px;
            stroke: currentColor;
            fill: none;
            stroke-width: 2;
        }

        .program-list-desc {
            font-size: 0.85rem;
            opacity: 0.75;
            margin-top: 0.2rem;
        }

        .list-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.4rem;
        }

        .list-actions form {
            margin: 0;
        }
    </style>

    <div class="page-heading">
        <div>
            <div class="eyebrow">ASSISTANCE MANAGEMENT</div>
            <h1>Payout Programs</h1>
            <p>Manage assistance programs, eligibility criteria, and coverage.</p>
        </div>
        <a href="{{ route('programs.create') }}" class="button button-primary">+ Create Program</a>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    {{-- search, status filter and list view toggle - ryzza --}}
    <section class="card programs-toolbar">
        <div class="filter-toolbar">
            <div class="search-box">
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <circle cx="11" cy="11" r="7" />
                    <path d="m16 16 5 5" />
                </svg>
                <input
                    id="programSearchInput"
                    type="search"
                    autocomplete="off"
                    aria-label="Search payout programs"
                    placeholder="Search program ID, name, or description..."
                >
            </div>

            <select id="programStatusSelect" aria-label="Filter by status">
                <option value="">All Statuses</option>
                <option value="active">Active</option>
                <option value="draft">Draft</option>
            </select>

            <button
                type="button"
                id="toggleListViewBtn"
                class="button button-secondary view-switch-btn"
                aria-pressed="false"
            >
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <line x1="8" y1="6" x2="21" y2="6" />
                    <line x1="8" y1="12" x2="21" y2="12" />
                    <line x1="8" y1="18" x2="21" y2="18" />
                    <circle cx="4" cy="6" r="1" />
                    <circle cx="4" cy="12" r="1" />
                    <circle cx="4" cy="18" r="1" />
                </svg>
                <span id="toggleListViewLabel">List View</span>
            </button>
        </div>
    </section>

    <div id="programsCardView" class="card-grid">
        @foreach ($programs as $program)
            @php
                $searchText = mb_strtolower(implode(' ', [
                    $program['id'] ?? '',
                    $program['name'] ?? '',
                    $program['description'] ?? '',
                    $program['amount'] ?? '',
                    $program['status'] ?? '',
                ]));
                $statusLower = mb_strtolower((string) ($program['status'] ?? ''));
            @endphp

            <div class="card program-card"
                 data-program-card
                 data-search="{{ $searchText }}"
                 data-status="{{ $statusLower }}">
                <div class="program-top"><span class="program-id">{{ $program['id'] }}</span><x-status-badge
                        :status="$program['status']" /></div>
                <h3>{{ $program['name'] }}</h3>
                <p>{{ $program['description'] }}</p>
                <div class="program-amount">{{ $program['amount'] }}</div>
                <div class="program-meta">
                    <span>Start date<strong>{{ $program['start'] }}</strong></span>
                    <span>End date<strong>{{ $program['end'] }}</strong></span>
                </div>
                <div class="program-actions">
                    <a href="{{ route('programs.beneficiaries', $program['record_id']) }}" class="button button-primary">
                        Manage Beneficiaries
                    </a>
                    <a href="{{ route('programs.edit', $program['record_id']) }}" class="button button-secondary">Edit</a>
                    <form method="POST"
                          action="{{ route('programs.destroy', $program['record_id']) }}"
                          onsubmit="return confirm('Are you sure you want to delete this payout program? This action cannot be undone.');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="button button-danger">Delete</button>
                    </form>
                </div>
            </div>
        @endforeach

        @if (count($programs) === 0)
            <div class="card empty-state page-empty-state">
                <span class="empty-state-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M6 3h9l4 4v14H6z" /><path d="M14 3v5h5M9 12h7M9 16h7" /></svg>
                </span>
                <strong>No payout programs</strong>
                <p>Program information will appear here when it is available.</p>
            </div>
        @else
            <div id="cardSearchEmptyState" class="card empty-state page-empty-state" style="display: none;">
                <span class="empty-state-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7" /><path d="m16 16 5 5" /></svg>
                </span>
                <strong>No matching programs</strong>
                <p>Try adjusting your search keywords or status filter.</p>
            </div>
        @endif
    </div>

    {{-- list view layout - ryzza --}}
    <section id="programsListView" class="card" style="display: none;">
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Program ID</th>
                        <th>Program &amp; Description</th>
                        <th>Amount</th>
                        <th>Duration</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($programs as $program)
                        @php
                            $searchText = mb_strtolower(implode(' ', [
                                $program['id'] ?? '',
                                $program['name'] ?? '',
                                $program['description'] ?? '',
                                $program['amount'] ?? '',
                                $program['status'] ?? '',
                            ]));
                            $statusLower = mb_strtolower((string) ($program['status'] ?? ''));
                        @endphp

                        <tr data-program-row
                            data-search="{{ $searchText }}"
                            data-status="{{ $statusLower }}">
                            <td class="mono">{{ $program['id'] }}</td>
                            <td>
                                <strong>{{ $program['name'] }}</strong>
                                <div class="program-list-desc">{{ $program['description'] }}</div>
                            </td>
                            <td><strong>{{ $program['amount'] }}</strong></td>
                            <td>{{ $program['start'] }} &ndash; {{ $program['end'] }}</td>
                            <td><x-status-badge :status="$program['status']" /></td>
                            <td>
                                <div class="list-actions">
                                    <a href="{{ route('programs.beneficiaries', $program['record_id']) }}" class="button button-primary">
                                        Manage Beneficiaries
                                    </a>
                                    <a href="{{ route('programs.edit', $program['record_id']) }}" class="button button-secondary">
                                        Edit
                                    </a>
                                    <form method="POST"
                                          action="{{ route('programs.destroy', $program['record_id']) }}"
                                          onsubmit="return confirm('Are you sure you want to delete this payout program? This action cannot be undone.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="button button-danger">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <div class="empty-state table-empty-state">
                                    <strong>No payout programs</strong>
                                    <p>Program information will appear here when it is available.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse

                    @if (count($programs) > 0)
                        <tr id="listSearchEmptyState" style="display: none;">
                            <td colspan="6">
                                <div class="empty-state table-empty-state">
                                    <strong>No matching programs</strong>
                                    <p>Try adjusting your search keywords or status filter.</p>
                                </div>
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
    </section>

    <script>
        (function () {
            function initProgramsPage() {
                const STORAGE_KEY = 'mswd_programs_view_mode';
                const cardView = document.getElementById('programsCardView');
                const listView = document.getElementById('programsListView');
                const toggleBtn = document.getElementById('toggleListViewBtn');
                const toggleLabel = document.getElementById('toggleListViewLabel');
                const searchInput = document.getElementById('programSearchInput');
                const statusSelect = document.getElementById('programStatusSelect');

                let isListMode = localStorage.getItem(STORAGE_KEY) === 'list';

                function applyViewMode() {
                    if (cardView) cardView.style.display = isListMode ? 'none' : '';
                    if (listView) listView.style.display = isListMode ? 'block' : 'none';

                    if (toggleBtn) {
                        toggleBtn.setAttribute('aria-pressed', String(isListMode));
                        toggleBtn.classList.toggle('button-primary', isListMode);
                        toggleBtn.classList.toggle('button-secondary', !isListMode);
                    }

                    if (toggleLabel) {
                        toggleLabel.textContent = isListMode ? 'Card View' : 'List View';
                    }

                    localStorage.setItem(STORAGE_KEY, isListMode ? 'list' : 'card');
                }

                function filterPrograms() {
                    const query = (searchInput ? searchInput.value : '').toLowerCase().trim();
                    const status = (statusSelect ? statusSelect.value : '').toLowerCase().trim();

                    let visibleCards = 0;
                    document.querySelectorAll('[data-program-card]').forEach(function (card) {
                        const haystack = card.getAttribute('data-search') || '';
                        const itemStatus = card.getAttribute('data-status') || '';
                        const matches = (!query || haystack.includes(query)) && (!status || itemStatus === status);

                        card.style.display = matches ? '' : 'none';
                        if (matches) visibleCards++;
                    });

                    let visibleRows = 0;
                    document.querySelectorAll('[data-program-row]').forEach(function (row) {
                        const haystack = row.getAttribute('data-search') || '';
                        const itemStatus = row.getAttribute('data-status') || '';
                        const matches = (!query || haystack.includes(query)) && (!status || itemStatus === status);

                        row.style.display = matches ? '' : 'none';
                        if (matches) visibleRows++;
                    });

                    const cardEmpty = document.getElementById('cardSearchEmptyState');
                    const listEmpty = document.getElementById('listSearchEmptyState');

                    if (cardEmpty) cardEmpty.style.display = visibleCards > 0 ? 'none' : '';
                    if (listEmpty) listEmpty.style.display = visibleRows > 0 ? 'none' : '';
                }

                applyViewMode();

                if (toggleBtn) {
                    toggleBtn.addEventListener('click', function () {
                        isListMode = !isListMode;
                        applyViewMode();
                    });
                }

                if (searchInput) {
                    searchInput.addEventListener('input', filterPrograms);
                    searchInput.addEventListener('keyup', filterPrograms);
                    searchInput.addEventListener('search', filterPrograms);
                }

                if (statusSelect) {
                    statusSelect.addEventListener('change', filterPrograms);
                }
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initProgramsPage);
            } else {
                initProgramsPage();
            }
        })();
    </script>
@endsection