<?php

namespace ZiiX\Admin\Controllers;

use Illuminate\Routing\Controller;
use ZiiX\Admin\Form;
use ZiiX\Admin\Layout\Column;
use ZiiX\Admin\Layout\Content;
use ZiiX\Admin\Layout\Row;
use ZiiX\Admin\Tree;
use ZiiX\Admin\Widgets\Box;

class MenuController extends Controller
{
    use HasResourceActions;

    /**
     * Index interface.
     *
     * @param Content $content
     *
     * @return Content
     */
    public function index(Content $content)
    {
        return $content
            ->title(trans('admin.menu'))
            ->description(trans('admin.list'))
            ->row(function (Row $row) {
                $row->column(6, $this->treeView()->render());

                $row->column(6, function (Column $column) {
                    $form = new \ZiiX\Admin\Widgets\Form();
                    $form->action(admin_url('auth/menu'));

                    $menuModel = config('admin.database.menu_model');
                    $permissionModel = config('admin.database.permissions_model');
                    $roleModel = config('admin.database.roles_model');

                    $form->select('parent_id', trans('admin.parent_id'))->options($this->parentOptions());
                    $form->text('title', trans('admin.title'))->rules('required');
                    $form->icon('icon', trans('admin.icon'))->default('fa-bars')->rules('required')->help($this->iconHelp());
                    $form->text('uri', trans('admin.uri'));
                    $form->multipleSelect('roles', trans('admin.roles'))->options($roleModel::all()->pluck('name', 'id'));
                    if ((new $menuModel())->withPermission()) {
                        $form->select('permission', trans('admin.permission'))->options($permissionModel::pluck('name', 'slug'));
                    }
                    $form->hidden('_token')->default(csrf_token());

                    $column->append((new Box(trans('admin.new'), $form))->style('success'));
                });
            });
    }

    /**
     * Redirect to edit page.
     *
     * @param int $id
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function show($id)
    {
        return redirect()->route('admin.auth.menu.edit', ['menu' => $id]);
    }

    /**
     * @return \ZiiX\Admin\Tree
     */
    protected function treeView()
    {
        $menuModel = config('admin.database.menu_model');

        $tree = new Tree(new $menuModel());

        $tree->disableCreate();

        $tree->branch(function ($branch) {
            $payload = '<i class="'.e($branch['icon']).'"></i>&nbsp;<strong>'.e(admin_menu_title($branch['title'])).'</strong>';

            if (!isset($branch['children'])) {
                if (url()->isValidUrl($branch['uri'])) {
                    $uri = $branch['uri'];
                    $shown = $uri;
                } else {
                    $uri = admin_url($branch['uri']);
                    // the path is enough: every item lives on this site
                    $shown = parse_url($uri, PHP_URL_PATH) ?: '/';
                }

                $payload .= '&nbsp;&nbsp;&nbsp;<a href="'.e($uri).'" class="dd-nodrag" title="'.e($uri).'">'.e($shown).'</a>';
            }

            return $payload;
        });

        return $tree;
    }

    /**
     * Edit interface.
     *
     * @param string  $id
     * @param Content $content
     *
     * @return Content
     */
    public function edit($id, Content $content)
    {
        return $content
            ->title(trans('admin.menu'))
            ->description(trans('admin.edit'))
            ->row($this->form()->edit($id));
    }

    /**
     * Make a form builder.
     *
     * @return Form
     */
    public function form()
    {
        $menuModel = config('admin.database.menu_model');
        $permissionModel = config('admin.database.permissions_model');
        $roleModel = config('admin.database.roles_model');

        $form = new Form(new $menuModel());

        $form->display('id', 'ID');

        $form->select('parent_id', trans('admin.parent_id'))->options($this->parentOptions());
        $form->text('title', trans('admin.title'))->rules('required');
        $form->icon('icon', trans('admin.icon'))->default('fa-bars')->rules('required')->help($this->iconHelp());
        $form->text('uri', trans('admin.uri'));
        $form->multipleSelect('roles', trans('admin.roles'))->options($roleModel::all()->pluck('name', 'id'));
        if ($form->model()->withPermission()) {
            $form->select('permission', trans('admin.permission'))->options($permissionModel::pluck('name', 'slug'));
        }

        $form->display('created_at', trans('admin.created_at'));
        $form->display('updated_at', trans('admin.updated_at'));

        return $form;
    }

    /**
     * Help message for icon field.
     *
     * @return string
     */
    protected function iconHelp()
    {
        return e(admin_text('admin.icon_help', 'For more icons please see')).' <a href="http://fontawesome.io/icons/" target="_blank">fontawesome.io/icons</a>';
    }

    /**
     * The menu items a new or edited item can be placed under, titled as in the sidebar.
     *
     * @return array
     */
    protected function parentOptions()
    {
        $menuModel = config('admin.database.menu_model');

        $options = $menuModel::selectOptions(null, admin_text('admin.root', 'Top level'));

        foreach ($options as $id => $label) {
            if ($id === 0) {
                continue;
            }
            // the label is the tree prefix followed by the title
            $options[$id] = preg_replace_callback('/^((?:&nbsp;|┝|\s)*)(.*)$/su', function ($m) {
                return $m[1].admin_menu_title($m[2]);
            }, $label);
        }

        return $options;
    }
}
