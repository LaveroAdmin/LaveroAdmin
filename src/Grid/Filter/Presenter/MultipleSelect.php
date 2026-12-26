<?php

namespace LaveroAdmin\Admin\Grid\Filter\Presenter;

use LaveroAdmin\Admin\Facades\Admin;

class MultipleSelect extends Select
{
    /**
     * Load options for other select when change.
     *
     * @param string $target
     * @param string $resourceUrl
     * @param string $idField
     * @param string $textField
     *
     * @return $this
     */
    public function loadMore($target, $resourceUrl, $idField = 'id', $textField = 'text'): self
    {
        $column = $this->filter->getColumn();
        $sourceClass = json_encode('.'.$this->getClass($column));
        $targetClass = json_encode('.'.$this->getClass($target));
        $urlJson = json_encode($resourceUrl);
        $idKeyJson = json_encode($idField);
        $textKeyJson = json_encode($textField);
        $guardKey = json_encode('loadMore_'.md5($column.'|'.$target));

        $script = <<<JS
;(function () {
    var guardKey = {$guardKey};
    if (document.documentElement.dataset[guardKey]) {
        return;
    }
    document.documentElement.dataset[guardKey] = '1';

    document.addEventListener('change', function (event) {
        var source = event.target.closest({$sourceClass});
        if (!source) {
            return;
        }
        var form = source.closest('form');
        var target = form ? form.querySelector({$targetClass}) : null;
        if (!target) {
            return;
        }

        var ids = Array.prototype.map.call(source.selectedOptions || [], function (opt) {
            return opt.value;
        });

        var baseUrl = {$urlJson};
        var sep = baseUrl.indexOf('?') === -1 ? '?' : '&';
        fetch(baseUrl + sep + 'q=' + encodeURIComponent(ids.join(',')), {
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
        })
        .then(function (res) { return res.json(); })
        .then(function (data) {
            target.innerHTML = '';
            if (Array.isArray(data)) {
                data.forEach(function (item) {
                    var opt = document.createElement('option');
                    opt.value = item[{$idKeyJson}] != null ? item[{$idKeyJson}] : '';
                    opt.textContent = item[{$textKeyJson}] != null ? item[{$textKeyJson}] : '';
                    target.appendChild(opt);
                });
            }
            target.dispatchEvent(new Event('change', { bubbles: true }));
        })
        .catch(function () {});
    });
})();
JS;

        Admin::script($script);

        return $this;
    }
}
