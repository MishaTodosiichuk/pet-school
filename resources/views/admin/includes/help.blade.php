{{--
    Картка «Як це працює». $help — кроки з менеджера модуля (getHelp; **текст** — жирний), $collapsed — згорнута, щоб не заважати тим, хто
    вже знає (розгортання — CardWidget з AdminLTE).
--}}
@php
    $collapsed ??= true;
@endphp

@if($help !== [])
    <div class="card card-info {{ $collapsed ? 'collapsed-card' : '' }}">
        {{-- Атрибут на заголовку, а не на кнопці: розгортає клік будь-де, а клік по кнопці спливає сюди.
             data-collapse-trigger — де AdminLTE шукає значок, щоб змінити «+» на «−» --}}
        <div class="card-header help-header" data-card-widget="collapse" data-collapse-trigger=".card-tools">
            <h3 class="card-title"><i class="fas fa-question-circle mr-1"></i> Як це працює</h3>

            <div class="card-tools">
                <button type="button" class="btn btn-tool" aria-label="Показати або сховати підказку">
                    <i class="fas {{ $collapsed ? 'fa-plus' : 'fa-minus' }}"></i>
                </button>
            </div>
        </div>

        <div class="card-body">
            <ol class="mb-0 pl-3">
                @foreach($help as $step)
                    <li class="mb-1">{!! Str::inlineMarkdown($step, ['html_input' => 'escape']) !!}</li>
                @endforeach
            </ol>
        </div>
    </div>
@endif
