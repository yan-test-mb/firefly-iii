@extends('layout.v3.session')
@section('content')
    @if(0 === $total && 1 === $page)
        @php
            $shownDemo = true
        @endphp
        <x-empty-page :route="route('recurring.create')" type="recurring" object-type="default" />
    @endif
    @if($total > 0)
    <!-- block with list of recurring transaction -->
        <div class="row">
            <div class="col-lg-12 col-md-12 col-sm-12">
                <div class="card mb-2">
                    <x-elements.card-header-with-menu :cardTitle="trans('firefly.recurrences')" :route="route('recurring.create')" :linkTitle="__('firefly.make_new_recurring')"/>

                    <div class="card-body p-0">
                        <!-- list of recurring here -->
                        <div class="pl-2">
                            {{ $paginator->links('pagination.bootstrap-4') }}
                        </div>
                        <table class="table table-responsive table-sm table-hover sortable">
                            <thead>
                            <tr>
                                <th class="w-25" data-defaultsign="az">{{ trans('list.title') }}</th>
                                <th class="w-25" data-defaultsort="disabled">{{ trans('list.transaction_s') }}</th>
                                <th class="w-25" data-defaultsort="disabled">{{ trans('list.repetitions') }}</th>
                                <th class="w-20" data-defaultsign="month" data-dateformat="{{ $madMomentJS }}">{{ trans('list.next_due') }}</th>
                                <th class="w-5" data-defaultsort="disabled">&nbsp;</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($paginator as $recurrence)
                                <tr>
                                    <td data-value="{{ $recurrence['title'] }}">
                                        @if($recurrence['attachments'] > 0)
                                            <span class="bi bi-paperclip"></span>
                                        @endif
                                        @if(false === $recurrence['active'])<s>@endif
                                            {{ __('firefly.'.$recurrence['type']) }}:
                                            <a href="{{ route('recurring.show', $recurrence['id']) }}">{{ $recurrence['title'] }}</a>
                                            @if(false === $recurrence['active'])</s> ({{ strtolower(__('firefly.inactive')) }})@endif
                                        @if(strlen($recurrence['description']) > 0)
                                            <small><br>{{ $recurrence['description'] }}</small>
                                        @endif
                                    </td>
                                    <td data-value="0">
                                        <ol>
                                            @foreach($recurrence['transactions'] as $recurrenceTransaction)
                                                <li>
                                                    {{-- normal amount + comma --}}
                                                    {!! format_amount_by_symbol($recurrenceTransaction['amount'],$recurrenceTransaction['currency_symbol'],$recurrenceTransaction['currency_decimal_places'])  !!}@if(null === $recurrenceTransaction['foreign_amount']),@endif

                                                    {{-- foreign amount + comma --}}
                                                    @if('' !== (string) $recurrenceTransaction['foreign_amount'])
                                                        ({!! format_amount_by_symbol($recurrenceTransaction['foreign_amount'],$recurrenceTransaction['foreign_currency_symbol'],$recurrenceTransaction['foreign_currency_decimal_places']) !!}),
                                                    @endif
                                                    <a href="{{ route('accounts.show', $recurrenceTransaction['source_id']) }}">{{ $recurrenceTransaction['source_name'] }}</a>
                                                    &rarr;
                                                    <a href="{{ route('accounts.show', $recurrenceTransaction['destination_id']) }}">{{ $recurrenceTransaction['destination_name'] }}</a>
                                                </li>
                                            @endforeach
                                        </ol>
                                    </td>
                                    <td>
                                        @if(null !== $recurrence['repeat_until'] && $today > $recurrence['repeat_until'])
                                            <span class="text-danger">
                                            {{ trans('firefly.repeat_until_in_past', ['date' => $recurrence['repeat_until']->isoFormat($monthAndDayFormat)]) }}
                                        </span>
                                        @endif
                                        <ul>
                                            @foreach($recurrence['repetitions'] as $repetition)
                                                <li>{{ $repetition['description'] }}
                                                    @if(1 === $repetition['skip'])
                                                        ({{ strtolower(trans('firefly.recurring_skips_one')) }}).
                                                    @endif
                                                    @if($repetition['skip'] > 1)
                                                        ({{ strtolower(trans('firefly.recurring_skips_more', ['count' => $repetition['skip']])) }}).
                                                    @endif
                                                    @if(3 === $repetition['weekend'])
                                                        <br>{{ __('firefly.will_jump_friday') }}
                                                    @endif
                                                    @if(4 === $repetition['weekend'])
                                                        <br>{{ __('firefly.will_jump_monday') }}
                                                    @endif
                                                    @if(2 === $repetition['weekend'])
                                                        <br>{{ __('firefly.except_weekends') }}
                                                    @endif
                                                </li>
                                            @endforeach
                                        </ul>
                                        <p>
                                            @if(null === $recurrence['repeat_until'] && 0 === $recurrence['repetitions'])
                                                {{ __('firefly.recurring_repeats_forever') }}.
                                            @endif
                                            @if(null !== $recurrence['repeat_until'] && 0 === $recurrence['repetitions'])
                                                {{ trans('firefly.recurring_repeats_until', ['date' => $recurrence['repeat_until']->isoFormat($monthAndDayFormat)]) }}.
                                            @endif
                                            @if(null === $recurrence['repeat_until'] && 0 !== (int)$recurrence['nr_of_repetitions'])
                                               {{ trans_choice('firefly.recurring_repeats_x_times', $recurrence['nr_of_repetitions']) }}.
                                            @endif
                                        </p>
                                    </td>
                                    <td>
                                        <ul>
                                            @foreach($recurrence['repetitions'] as $repetition)
                                                @foreach($repetition['occurrences'] as $occurrence)
                                                    @if($loop->index < 2)
                                                        <li>{{ $occurrence->isoFormat($monthAndDayFormat) }}</li>
                                                    @endif
                                                @endforeach
                                            @endforeach
                                        </ul>
                                    </td>
                                    <td class="text-end">
                                        <div class="dropdown">
                                            <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                                {{ __('firefly.actions') }}
                                            </button>
                                            <ul class="dropdown-menu">
                                                <li><a class="dropdown-item" href="{{ route('recurring.edit',$recurrence['id']) }}?_from={{ urlencode($FF3_FROM) }}"><span class="bi bi-pencil"></span> {{ __('firefly.edit') }}</a></li>
                                                <li><a class="dropdown-item text-danger" href="{{ route('recurring.delete',$recurrence['id']) }}?_from={{ urlencode($FF3_FROM) }}"><span class="bi bi-trash"></span> {{ __('firefly.delete') }}</a></li>
                                            </ul>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                        <div class="pl-2">
                            {{ $paginator->links('pagination.bootstrap-4') }}
                        </div>
                    </div>
                    <x-elements.card-footer-with-menu :route="route('recurring.create')" :linkTitle="__('firefly.make_new_recurring')" />
                </div>
            </div>
        </div>
@endif
@endsection
@section('styles')
    <link rel="stylesheet" href="v1/css/bootstrap-sortable.css?v={{ $FF_BUILD_TIME }}" type="text/css" media="all" nonce="{{ $JS_NONCE }}">
@endsection

@section('scripts')
    @vite(['js/pages/generic.js'])
     <script src="v1/js/lib/bootstrap-sortable.js?v={{ $FF_BUILD_TIME }}" nonce="{{ $JS_NONCE }}"></script>
@endsection
