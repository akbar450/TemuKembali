@props(['status'])

@php
    $text = \App\Models\Report::STATUSES[$status] ?? ucfirst((string) $status);
@endphp

<span class="badge-status badge-status--{{ $status }}">{{ $text }}</span>
