<div>
    <span class="{{ $elementClass }}" data-inserted="0" data-key="{{ $key }}" data-name="{{ $name }}"
          data-bs-toggle="collapse" data-bs-target="#grid-collapse-{{ $name }}">
        <a href="javascript:void(0)"><i class="icon-angle-double-down"></i>&nbsp;&nbsp;{{ $value }}</a>
    </span>
    <template class="grid-expand-{{ $name }}">
        <tr style='background-color: #ecf0f5;'>
            <td colspan='100%' style='padding:0 !important; border:0;height:auto;'>
                <div id="grid-collapse-{{ $name }}" class="collapse">
                    <div style="padding: 10px 10px 0 10px;" class="html">
                        @if($html)
                            {!! $html !!}
                        @else
                            <div class="loading text-center" style="padding: 20px 0px;">
                                <i class="icon-spinner fa-pulse fa-3x fa-fw"></i>
                            </div>
                        @endif
                    </div>
                </div>
            </td>
        </tr>
    </template>
</div>

<script>
    (function () {
        var expand = document.querySelectorAll('.{{ $elementClass }}');

        expand.forEach(function (el) {
            if (el.dataset.expandInitialized === '1') {
                return;
            }
            el.dataset.expandInitialized = '1';

            el.addEventListener('click', function (e) {
                var name = el.dataset.name;

                if (el.dataset.inserted == '0') {
                    var row = e.target.closest('tr');
                    var key = el.dataset.key;
                    var tpl = document.querySelector('template.grid-expand-' + name);
                    if (!row || !tpl) {
                        return;
                    }
                    var new_row = tpl.content.cloneNode(true);
                    row.after(new_row);
                    var target = document.querySelector('#grid-collapse-' + name);
                    if (target) {
                        bootstrap.Collapse.getOrCreateInstance(target).show();

                        @if($async)
                            let url = @json($url) + '&key=' + encodeURIComponent(key);
                            axios.get(url)
                            .then(function (response) {
                                var container = target.querySelector('.html');
                                if (container) {
                                    container.innerHTML = response.data;
                                }
                            }).catch(function (error) {
                                console.log(error);
                            });
                        @endif
                    }

                    el.dataset.inserted = 1;
                }

                var i = el.querySelector('i');
                if (i) {
                    i.classList.toggle('icon-angle-double-down');
                    i.classList.toggle('icon-angle-double-up');
                }
            });
        });
        @if ($expand)
            expand.forEach(function (el) {
                if (el.dataset.inserted === '0') {
                    el.click();
                }
            });
        @endif
    })();
</script>

@if($loadGrid)
<style>
    .collapse .grid-box .box-header:first-child {
        display: none;
    }
</style>
@endif