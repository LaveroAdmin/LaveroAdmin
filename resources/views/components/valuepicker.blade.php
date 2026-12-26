
<template render="true">
    <div class="modal fade picker" id="{{ $modal }}" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content" style="border-radius: 5px;">
                <div class="modal-header">
                    <h4 class="modal-title">{{ admin_trans('admin.choose') }}</h4>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ admin_trans('admin.close') }}"></button>
                </div>
                <div class="modal-body">
                    <div class="loading text-center">
                        <div class="icon-pulse">
                            <i class="icon-spinner icon-3x icon-fw"></i>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ admin_trans('admin.cancel') }}</button>
                    <button type="button" class="btn btn-primary submit">{{ admin_trans('admin.submit') }}</button>
                </div>
            </div>
        </div>
    </div>
</template>

<script>

var pickInput = document.querySelector("{{ $selector }}");
var separator = '{{ $separator }}';
var value;
var refresh = function () {};

@if($multiple)

    var getValue = function () {
        let value = (new String(pickInput.value)).split(separator).filter(function (val) {
            return val != '';
        });
        return value;

    };
    var setValue = function (values,rows) {
        pickInput.value = values.join(separator);
    };

@else

    var getValue = function () {
        value = pickInput ? pickInput.value : '';
        return value;
    };
    var setValue = function (values,rows) {
        if (pickInput) {
            pickInput.value = values[0] || '';
        }
        value = pickInput ? pickInput.value : '';
        refresh();
    };

@endif

var config = {
    modal_elm : document.querySelector('#{{ $modal }}'),
    url : "{!! $url !!}",
    update : setValue,
    value : getValue
}

admin.selectable.init(config);

getValue();

@if($is_file)
(function () {
    var escapeAttr = function (str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    };

    var container = pickInput && pickInput.parentElement && pickInput.parentElement.parentElement
        ? pickInput.parentElement.parentElement.querySelector('.picker-file-preview')
        : null;

    if (container && !container.dataset.vpRemoveInitialized) {
        container.dataset.vpRemoveInitialized = '1';
        container.addEventListener('click', function (event) {
            var removeBtn = event.target.closest('a.remove');
            if (!removeBtn) {
                return;
            }
            var frame = removeBtn.closest('.file-preview-frame');
            if (!frame) {
                return;
            }
            var current = frame.getAttribute('data-val');
            frame.classList.add('d-none');

            var items = (pickInput.value || '').split(separator).filter(function (v) { return v !== ''; });
            var idx = items.indexOf(current);
            if (idx !== -1) {
                items.splice(idx, 1);
            }
            pickInput.value = items.join(separator);
            value = items;

            if (items.length === 0) {
                container.classList.add('d-none');
            }
        });
    }

    refresh = function () {
        var currentVal = getValue();
        var values = Array.isArray(currentVal) ? currentVal : (currentVal ? [currentVal] : []);
        if (!container) {
            return;
        }
        var urlTpl = @json($url_tpl);
        @if($is_image)
        var templateEl = document.querySelector('template#image-preview');
        @else
        var templateEl = document.querySelector('template#file-preview');
        @endif
        var templateHtml = templateEl ? templateEl.innerHTML : '';

        container.innerHTML = '';

        values.forEach(function (item) {
            if (!item) {
                return;
            }
            var url = urlTpl.replace('__URL__', item);
            var safeUrl = escapeAttr(url);
            var safeVal = escapeAttr(item);
            var safeName = escapeAttr(url.split('/').pop() || '');
            var rendered = templateHtml
                .replace(/_url_/g, safeUrl)
                .replace(/_val_/g, safeVal)
                .replace(/_name_/g, safeName);
            container.insertAdjacentHTML('beforeend', rendered);
        });

        if (values.length > 0) {
            container.classList.remove('d-none', 'hide');
        } else {
            container.classList.add('d-none');
        }
    };
})();
@endif

</script>

<style>
    .picker.modal tr {
        cursor: pointer;
    }

    .picker.modal .box {
        border-top: none;
        margin-bottom: 0;
        box-shadow: none;
    }

    @if($is_file)
    .picker-file-preview {
        overflow: hidden;
        border-radius: 5px;
        border: 1px solid #ddd;
        padding: 8px;
        width: 100%;
        margin-bottom: 5px;
    }

    .picker-file-preview .file-preview-frame {
        margin: 8px;
        border: 1px solid rgba(0, 0, 0, .2);
        box-shadow: 0 0 10px 0 rgba(0, 0, 0, .2);
        padding: 6px;
        float: left;
        text-align: center;
        width: 213px;
    }

    .picker-file-preview .file-content {
        font-size: 6em;
    }

    .picker-file-preview .file-caption-info {
        display: block;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        width: 160px;
        height: 20px;
        margin: auto;
        font-size: 11px;
        color: #777;
    }

    .picker-file-preview .file-actions {
        text-align: right;
        margin-top: 20px;
    }

    .picker-file-preview img {
        max-width: 160px;
        max-height: 160px;
    }
    @endif
</style>
