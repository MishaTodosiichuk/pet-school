@use('App\Enums\FormAction')

@if(isset($formConfig['actions'][FormAction::Close->value]))
    @php
        $button = $formConfig['actions'][FormAction::Close->value];
    @endphp

    <a href="{{$button['link']}}" class="btn btn-secondary">
        {{$button['label']}}
    </a>
@endif
