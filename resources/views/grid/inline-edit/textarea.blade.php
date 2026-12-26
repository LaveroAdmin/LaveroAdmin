@extends('admin::grid.inline-edit.comm')
@php
    $type = "textarea";
@endphp

@section('field')
    <textarea class="form-control ie-input" rows="{{ $rows }}">{{ $value }}</textarea>
@endsection

@section('assert')
    <script>
        admin.grid.inline_edit.functions['{{ $trigger }}'] = {
            content: function (trigger, content) {
                var textarea = content.querySelector('textarea.ie-input');
                if (textarea && typeof trigger.dataset.value !== 'undefined') {
                    textarea.value = trigger.dataset.value;
                }
            },
            shown: function (trigger, content) {
                var textarea = content.querySelector('textarea.ie-input');
                if (textarea) {
                    textarea.focus();
                }
            },
            returnValue: function (trigger, content) {
                var textarea = content.querySelector('textarea.ie-input');
                var val = textarea ? textarea.value : '';
                return { val: val, label: val };
            }
        };
    </script>
@endsection
