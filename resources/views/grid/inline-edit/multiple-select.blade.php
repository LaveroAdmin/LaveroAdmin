@extends('admin::grid.inline-edit.comm')

@section('field')
    <select name="multiple-select-{{ $name }}" class="form-select ie-input" multiple>
        @foreach($options as $option => $label)
            <option value="{{ $option }}" data-label="{{ $label }}">&nbsp;{{ $label }}&nbsp;&nbsp;</option>
        @endforeach
    </select>
@endsection

@section('assert')
    <script>
        admin.grid.inline_edit.functions['{{ $trigger }}'] = {
            content: function (trigger, content) {
                var select = content.querySelector('select.ie-input');
                if (!select) {
                    return;
                }
                var raw = trigger.dataset.value || '';
                var selected = [];
                if (raw) {
                    try {
                        var parsed = JSON.parse(raw);
                        if (Array.isArray(parsed)) {
                            selected = parsed.map(String);
                        }
                    } catch (e) {
                        selected = String(raw).split(',').map(function (v) { return v.trim(); }).filter(Boolean);
                    }
                }
                Array.prototype.forEach.call(select.options, function (option) {
                    option.selected = selected.indexOf(String(option.value)) !== -1;
                });
            },
            shown: function () {},
            returnValue: function (trigger, content) {
                var select = content.querySelector('select.ie-input');
                var val = [];
                var labels = [];
                if (select) {
                    Array.prototype.forEach.call(select.selectedOptions, function (option) {
                        val.push(option.value);
                        labels.push(option.getAttribute('data-label') || option.textContent.trim());
                    });
                }
                return { val: val, label: labels.join(';') };
            }
        };
    </script>
@endsection
