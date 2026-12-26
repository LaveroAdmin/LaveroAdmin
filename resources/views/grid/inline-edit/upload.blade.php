<a href="javascript:void(0);" class="text-muted inline-upload-trigger" data-target="{{ $target }}">
    <i class="icon-upload"></i>&nbsp;{{ $value }}
</a>
<div class="d-none">
    <input type="file" class="inline-upload" id="{{ $target }}" data-key="{{ $key }}" data-name="{{ $name }}" data-resource="{{ $resource }}" data-multiple="{{ $multiple ? '1' : '0' }}" {{ $multiple ? 'multiple' : '' }} />
</div>

<script>
;(function () {
    if (!document.documentElement.dataset.inlineUploadInitialized) {
        document.documentElement.dataset.inlineUploadInitialized = '1';

        document.addEventListener('click', function (event) {
            var trigger = event.target.closest('.inline-upload-trigger');
            if (!trigger) {
                return;
            }
            var targetId = trigger.getAttribute('data-target');
            var input = targetId ? document.getElementById(targetId) : null;
            if (input) {
                input.click();
            }
        });

        document.addEventListener('change', function (event) {
            var input = event.target;
            if (!input || !input.classList || !input.classList.contains('inline-upload')) {
                return;
            }
            if (!input.files || !input.files.length) {
                return;
            }

            var formData = new FormData();
            var fieldName = input.getAttribute('data-name') || '';
            var isMultiple = input.getAttribute('data-multiple') === '1';

            if (isMultiple) {
                Array.prototype.forEach.call(input.files, function (file) {
                    formData.append(fieldName + '[]', file);
                });
            } else {
                formData.append(fieldName, input.files[0]);
            }

            formData.append('_token', (window.LA && LA.token) ? LA.token : '');
            formData.append('_method', 'PUT');

            var url = (input.getAttribute('data-resource') || '') + '/' + encodeURIComponent(input.getAttribute('data-key') || '');

            fetch(url, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                body: formData
            })
            .then(function (response) {
                return response.json().then(function (data) {
                    return { ok: response.ok, data: data };
                });
            })
            .then(function (res) {
                if (res.ok) {
                    if (window.admin && admin.toastr) {
                        admin.toastr.success((res.data && res.data.message) ? res.data.message : '');
                    }
                    if (window.admin && admin.ajax && typeof admin.ajax.reload === 'function') {
                        admin.ajax.reload();
                    }
                } else if (window.admin && admin.toastr) {
                    admin.toastr.error((res.data && res.data.message) ? res.data.message : 'Upload failed.');
                }
            })
            .catch(function () {
                if (window.admin && admin.toastr) {
                    admin.toastr.error('Upload failed.');
                }
            });
        });
    }
})();
</script>
