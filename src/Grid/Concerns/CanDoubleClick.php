<?php

namespace ZiiX\Admin\Grid\Concerns;

use ZiiX\Admin\Admin;

trait CanDoubleClick
{
    /**
     * Double-click grid row to jump to the edit page.
     *
     * @return $this
     */
    public function enableDblClick()
    {
        // One listener at a time. The admin changes page without a reload, so a
        // listener left on the body would still answer on the next list and
        // open that list's row under this list's address.
        $script = <<<SCRIPT
        if (window.adminGridDblClick) {
            document.body.removeEventListener('dblclick', window.adminGridDblClick);
        }
        window.adminGridDblClick = function (e) {
            var tr = e.target.closest("tr");
            if (tr && tr.dataset.key){
                var url = "{$this->resource()}/"+tr.dataset.key+"/edit";
                admin.ajax.navigate(url);
            }
        };
        document.body.addEventListener('dblclick', window.adminGridDblClick);
SCRIPT;
        Admin::script($script);

        return $this;
    }
}
