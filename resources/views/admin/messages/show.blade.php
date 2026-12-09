@extends('layouts.admin')
@section('content')
@include('admin.inc.cms-style')
@php
    $wa = $message->whatsappUrl();
    $replySubject = 'Re: ' . ($message->subject ?: 'your message to Pure Basic');
@endphp
<div class="cms-page">
    @component('admin.inc.cms-header', ['title' => $message->subject ?: 'Message from ' . $message->name,
        'crumbs' => ['Messages' => route('admin.messages.index'), $message->name => null],
        'subtitle' => 'Received ' . ($message->created_at ? $message->created_at->format('d M Y, g:i A') . ' (' . $message->created_at->diffForHumans() . ')' : '')])
        @slot('actions')
            <a href="{{ route('admin.messages.index') }}" class="btn btn-light"><i class="fas fa-arrow-left"></i> All messages</a>
        @endslot
    @endcomponent

    <div class="row">
        <div class="col-lg-8">
            <div class="cms-card">
                <div class="msg-body">{!! nl2br(e($message->message)) !!}</div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="cms-card">
                <h2 class="msg-h">From</h2>
                <dl class="msg-dl">
                    <dt>Name</dt><dd>{{ $message->name }}</dd>
                    <dt>Phone</dt><dd>@if ($message->phone)<a href="tel:{{ $message->phone }}">{{ $message->phone }}</a>@else<span class="text-muted">Not given</span>@endif</dd>
                    <dt>Email</dt><dd>@if ($message->email)<a href="mailto:{{ $message->email }}">{{ $message->email }}</a>@else<span class="text-muted">Not given</span>@endif</dd>
                </dl>
                <div class="d-grid msg-actions">
                    @if ($wa)
                        <a href="{{ $wa }}" target="_blank" rel="noopener" class="btn btn-success"><i class="fab fa-whatsapp"></i> Reply on WhatsApp</a>
                    @endif
                    @if ($message->email)
                        <a href="mailto:{{ $message->email }}?subject={{ rawurlencode($replySubject) }}" class="btn btn-primary"><i class="fas fa-reply"></i> Reply by email</a>
                    @endif
                    <form method="POST" action="{{ route('admin.messages.unread', $message->id) }}">
                        @csrf
                        <button type="submit" class="btn btn-light w-100"><i class="fas fa-envelope"></i> Mark as unread</button>
                    </form>
                    <form method="POST" action="{{ route('admin.messages.destroy', $message->id) }}"
                        data-confirm-title="Delete message?" data-confirm="The message from {{ $message->name }} will be deleted." data-confirm-button="Delete">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-outline-danger w-100"><i class="fas fa-trash-alt"></i> Delete</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<style>
    .msg-body { font-size: 15px; line-height: 1.7; color: var(--cms-text); white-space: normal; word-wrap: break-word; }
    .msg-h { font-size: 13px; font-weight: 650; text-transform: uppercase; letter-spacing: .04em; color: var(--cms-muted); margin: 0 0 12px; }
    .msg-dl { margin: 0 0 16px; }
    .msg-dl dt { font-size: 12.5px; font-weight: 600; color: var(--cms-muted); }
    .msg-dl dd { margin: 0 0 10px; font-size: 14.5px; word-break: break-word; }
    .msg-actions { display: grid; gap: 8px; }
    .msg-actions .btn { width: 100%; }
</style>
@endsection
