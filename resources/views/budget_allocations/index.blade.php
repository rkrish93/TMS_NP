{{-- resources/views/budget_allocations/index.blade.php --}}
@extends('layouts.app')

@section('content')
<div class="container">
    <h1>Budget Allocations</h1>
    <a href="{{ route('budget-allocations.create') }}" class="btn btn-primary mb-3">Create New Allocation</a>
    <form method="GET" action="{{ route('budget-allocations.index') }}" class="mb-4">
        <div class="row">
            <div class="col-md-3">
                <input type="text" name="search" class="form-control" placeholder="Search reference" value="{{ request('search') }}">
            </div>
            <div class="col-md-2">
                <select name="financial_year_id" class="form-control">
                    <option value="">All Years</option>
                    @foreach(App\Models\FinancialYear::orderBy('year')->get() as $fy)
                        <option value="{{ $fy->id }}" {{ request('financial_year_id') == $fy->id ? 'selected' : '' }}>{{ $fy->year }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select name="vote_id" class="form-control">
                    <option value="">All Votes</option>
                    @foreach(App\Models\Vote::orderBy('number')->get() as $vote)
                        <option value="{{ $vote->id }}" {{ request('vote_id') == $vote->id ? 'selected' : '' }}>{{ $vote->number }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select name="status" class="form-control">
                    <option value="">All Statuses</option>
                    @foreach(['draft','submitted','under_review','approved','rejected','cancelled'] as $st)
                        <option value="{{ $st }}" {{ request('status') == $st ? 'selected' : '' }}>{{ ucfirst(str_replace('_',' ',$st)) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-1">
                <button type="submit" class="btn btn-secondary">Filter</button>
            </div>
        </div>
    </form>

    <table class="table table-striped">
        <thead>
            <tr>
                <th>Reference</th>
                <th>Year</th>
                <th>Vote</th>
                <th>Head</th>
                <th>Amount (LKR)</th>
                <th>Status</th>
                <th>Created By</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($allocations as $alloc)
                <tr>
                    <td>{{ $alloc->reference_no }}</td>
                    <td>{{ $alloc->financialYear->year }}</td>
                    <td>{{ $alloc->vote->number }}</td>
                    <td>{{ $alloc->financialHead->code }}</td>
                    <td>{{ number_format($alloc->amount,2) }}</td>
                    <td>{{ ucfirst(str_replace('_',' ',$alloc->status)) }}</td>
                    <td>{{ $alloc->createdBy->name ?? 'System' }}</td>
                    <td>
                        <a href="{{ route('budget-allocations.show',$alloc) }}" class="btn btn-sm btn-info">View</a>
                        @if($alloc->status !== 'approved')
                            <a href="{{ route('budget-allocations.edit',$alloc) }}" class="btn btn-sm btn-warning">Edit</a>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8">No allocations found.</td></tr>
            @endforelse
        </tbody>
    </table>
    {{ $allocations->links() }}
</div>
@endsection

