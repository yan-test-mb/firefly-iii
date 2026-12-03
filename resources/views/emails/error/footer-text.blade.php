{{-- Copyright (c) 2026 Cass --}}

{{ trans('email.closing') }}

{{ trans('email.signature') }}

@if('' !== $ip)
{{ trans('email.footer_ps', ['ipAddress' => $ip]) }}
@endif
