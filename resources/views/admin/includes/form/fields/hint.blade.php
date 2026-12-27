{{--
    Підказка під полем із менеджера модуля: $field['hint'] — що вводити, $field['important'] — застереження, яке має
    впасти в око (необов'язкове, лише разом із hint). **Текст** — жирний. $id — id поля, яке посилається на підказку
    через aria-describedby.
--}}
@if(!empty($field['hint']))
    <div id="{{ $id }}-hint" class="field-hint">
        <div>
            <i class="fas fa-info-circle text-info mr-1" aria-hidden="true"></i>{!! Str::inlineMarkdown($field['hint'], ['html_input' => 'escape']) !!}
        </div>

        @if(!empty($field['important']))
            <div class="field-hint-important">
                <i class="fas fa-exclamation-triangle mr-1" aria-hidden="true"></i><strong>Важливо:</strong> {!! Str::inlineMarkdown($field['important'], ['html_input' => 'escape']) !!}
            </div>
        @endif
    </div>
@endif
