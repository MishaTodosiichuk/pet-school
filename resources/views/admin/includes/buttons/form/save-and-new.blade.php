@use('App\Enums\FormAction')

@if(isset($formConfig['actions'][FormAction::SaveAndNew->value]))
    @php
        $button = $formConfig['actions'][FormAction::SaveAndNew->value];
    @endphp

    <button type="submit" name="redirect_after" value="{{$button['value']}}" class="btn btn-primary">
        {{$button['label']}}
    </button>
@endif
