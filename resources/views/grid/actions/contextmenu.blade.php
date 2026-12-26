@extends('admin::grid.actions.dropdown')

@section('child')
<script>
;(function () {
    var contextMenu = document.getElementById('lavero-grid-context-menu');
    if (!contextMenu) {
        contextMenu = document.createElement('div');
        contextMenu.id = 'lavero-grid-context-menu';
        contextMenu.classList.add('context-menu');
        contextMenu.style.display = 'none';
        document.body.appendChild(contextMenu);
    }

    function hideContextMenu() {
        var menu = contextMenu.querySelector('.dropdown-menu');
        if (menu && window._laveroContextMenuParent) {
            window._laveroContextMenuParent.appendChild(menu);
            window._laveroContextMenuParent = null;
        }
        hide(contextMenu);
    }

    window._laveroHideContextMenu = hideContextMenu;

    document.querySelectorAll('table.select-table>tbody>tr').forEach(function (tr) {
        if (tr.dataset.contextMenuInitialized === '1') {
            return;
        }
        tr.dataset.contextMenuInitialized = '1';

        tr.addEventListener('contextmenu', function (e) {
            hideContextMenu();

            var target = e.target;
            if (target && target.tagName === 'TD') {
                var row = target.closest('tr');
                var rowMenu = row ? row.querySelector('td.column-__actions__ .dropdown-menu') : null;
                if (rowMenu) {
                    window._laveroContextMenuParent = rowMenu.parentNode;
                    contextMenu.innerHTML = '';
                    contextMenu.appendChild(rowMenu);
                    show(contextMenu);

                    var height = rowMenu.offsetHeight;
                    if (height > (document.body.clientHeight - e.pageY)) {
                        contextMenu.style.left = (e.pageX + 10) + 'px';
                        contextMenu.style.top = (e.pageY - height) + 'px';
                    } else {
                        contextMenu.style.left = (e.pageX + 10) + 'px';
                        contextMenu.style.top = (e.pageY - 10) + 'px';
                    }
                    e.preventDefault();
                    e.stopPropagation();
                    return false;
                }
            }
        }, true);
    });

    if (!window._laveroContextMenuBound) {
        window._laveroContextMenuBound = true;
        document.addEventListener('contextmenu', function () {
            if (typeof window._laveroHideContextMenu === 'function') {
                window._laveroHideContextMenu();
            }
        }, false);
        document.addEventListener('click', function () {
            if (typeof window._laveroHideContextMenu === 'function') {
                window._laveroHideContextMenu();
            }
        }, false);
    }
})();
</script>
<style>
    .select-table .column-__actions__ {
        display: none !important;
    }
</style>
@endsection
