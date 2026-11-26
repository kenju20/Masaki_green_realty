@extends($area.'.layout')
@section('title', 'Enquiry from '.$enquiry->name)
@section('content')
@php($tz = config('app.timezone'))
<p><a href="{{ route($area.'.enquiries.index') }}">← {{ $area === 'admin' ? 'All enquiries' : 'My leads' }}</a></p>
<div class="head-row">
    <h1 class="h1">{{ $enquiry->name }}</h1>
    <span class="badge badge-lead-{{ $enquiry->status }}">{{ $enquiry->statusLabel() }}</span>
</div>
<div class="grid-2">
    <div class="panel">
        <dl class="facts">
            @if ($showContact)
                <dt>Email</dt><dd>@if ($enquiry->email)<a href="mailto:{{ $enquiry->email }}">{{ $enquiry->email }}</a>@else—@endif</dd>
                <dt>Phone</dt><dd>@if ($enquiry->phone)<a href="tel:{{ preg_replace('/[^\d+]/', '', $enquiry->phone) }}">{{ $enquiry->phone }}</a>@else—@endif</dd>
            @endif
            <dt>About</dt><dd>{{ $enquiry->type_label ?? ($enquiry->property ? 'This property' : '—') }}</dd>
            @if ($enquiry->property)
                <dt>Listing</dt><dd>
                    @if ($area === 'admin')<a href="{{ route('admin.listings.edit', $enquiry->property) }}">{{ $enquiry->property->reference }}</a>
                    @elseif ($enquiry->property->agent_id === auth()->id())<a href="{{ route('agent.listings.edit', $enquiry->property) }}">{{ $enquiry->property->reference }}</a>
                    @else{{ $enquiry->property->reference }}@endif
                    · {{ $enquiry->property->title() }}</dd>
                <dt>Listing agent</dt><dd>{{ $enquiry->agent?->name ?? 'Company listing' }}</dd>
            @endif
            @if ($area === 'admin')<dt>Mailbox</dt><dd>{{ $enquiry->mailbox() }}</dd>@endif
            <dt>Assigned to</dt><dd>{{ $enquiry->assignee?->name ?? '—' }}</dd>
            <dt>Source</dt><dd>{{ $enquiry->sourceLabel() }}</dd>
            <dt>Received</dt><dd>{{ $enquiry->created_at->timezone($tz)->format('j M Y, H:i') }}</dd>
        </dl>
        <h2 class="h2">Message</h2>
        <p class="pre">{{ $enquiry->message }}</p>
        <p class="muted small">The visitor agreed to be contacted on {{ $enquiry->consent_at->timezone($tz)->format('j M Y, H:i') }}.</p>
        @unless ($showContact)
            <p class="alert alert-info small">The visitor's phone and email are kept by the office. Add a note if you need them to follow up.</p>
        @endunless

        <h2 class="h2">Internal notes</h2>
        <form method="POST" action="{{ route($area.'.enquiries.note', $enquiry) }}">@csrf
            <label for="note" class="sr-only">Add a note</label>
            <textarea id="note" name="note" rows="3" required maxlength="2000" placeholder="Visible to staff only, never to the visitor.">{{ old('note') }}</textarea>
            <button class="btn btn-line btn-inline btn-sm gap-top" type="submit">Add note</button>
        </form>
        @forelse ($enquiry->notes as $n)
            <div class="lead-note">
                <div class="muted small">{{ $n->author?->name ?? 'Former staff member' }} · {{ $n->created_at->timezone($tz)->format('j M Y, H:i') }}</div>
                <p class="pre">{{ $n->note }}</p>
            </div>
        @empty
            <p class="muted small">No notes yet.</p>
        @endforelse
    </div>
    <div class="panel actions">
        <h2 class="h2">Status</h2>
        <form method="POST" action="{{ route($area.'.enquiries.status', $enquiry) }}">@csrf
            <label for="status" class="sr-only">Status</label>
            <select id="status" name="status">
                @foreach (\App\Models\Enquiry::STATUSES as $key => $label)
                    <option value="{{ $key }}" @selected($enquiry->status === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <button class="btn" type="submit">Update status</button>
            <p class="muted small">Leads are never deleted. Choose Closed when there's nothing more to do.</p>
        </form>
        @if ($staff->isNotEmpty())
            <form method="POST" action="{{ route('admin.enquiries.reassign', $enquiry) }}">@csrf
                <label for="assigned_to">Assign to</label>
                <select id="assigned_to" name="assigned_to">
                    <option value="">Nobody (unassigned)</option>
                    @foreach ($staff as $s)
                        <option value="{{ $s->id }}" @selected($enquiry->assigned_to === $s->id)>{{ $s->name }} ({{ $s->role === 'agent' ? 'Agent' : 'Admin' }})</option>
                    @endforeach
                </select>
                <button class="btn btn-line" type="submit">Save</button>
                <p class="muted small">An assigned agent sees the lead in My leads, without the visitor's phone or email.</p>
            </form>
        @endif
    </div>
</div>
@endsection
