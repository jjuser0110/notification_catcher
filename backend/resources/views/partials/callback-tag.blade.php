{{-- Callback delivery state for a payin / payout ($t). --}}
@if($t->notify_status === 'success')
    <span class="tag success">{{ __('Delivered') }}</span>
@elseif($t->notify_status === 'failed')
    <span class="tag failed" title="{{ \Illuminate\Support\Str::limit((string) $t->callback_response, 200) }}">{{ __('Failed') }}</span>
@elseif($t->callback_url)
    <span class="muted">{{ __('Not sent') }}</span>
@else
    <span class="muted">—</span>
@endif
@if($t->callback_attempt > 1)<div class="muted" style="font-size:11px;">×{{ $t->callback_attempt }}</div>@endif
