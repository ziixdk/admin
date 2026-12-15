<?php

namespace ZiiX\Admin\Controllers;

use Illuminate\Support\Arr;
use ZiiX\Admin\Auth\Database\OperationLog;
use ZiiX\Admin\Grid;

class LogController extends AdminController
{
    /**
     * {@inheritdoc}
     */
    protected function title()
    {
        return trans('admin.operation_log');
    }

    /**
     * @return Grid
     */
    protected function grid()
    {
        $grid = new Grid(new OperationLog());

        $grid->model()->orderBy('id', 'DESC');

        $grid->column('id', 'ID')->sortable();
        $grid->column('user.name', admin_text('admin.log_user', 'User'));
        $grid->column('method', admin_text('admin.log_method', 'Method'))->display(function ($method) {
            $color = Arr::get(OperationLog::$methodColors, $method, 'grey');

            return "<span class=\"badge bg-$color\">$method</span>";
        });
        $grid->column('path', admin_text('admin.log_path', 'Path'))->label('info');
        $grid->column('ip', admin_text('admin.log_ip', 'IP'))->label('primary');
        $grid->column('input', admin_text('admin.log_input', 'Input'))->display(function ($input) {
            $input = json_decode($input, true);
            $input = Arr::except($input, ['_pjax', '_token', '_method', '_previous_']);
            if (empty($input)) {
                return '<code>{}</code>';
            }

            return '<pre>'.json_encode($input, JSON_PRETTY_PRINT | JSON_HEX_TAG).'</pre>';
        });

        $grid->column('created_at', trans('admin.created_at'));

        $grid->actions(function (Grid\Displayers\Actions\Actions $actions) {
            $actions->disableEdit();
            $actions->disableView();
        });

        $grid->disableCreateButton();

        $grid->filter(function (Grid\Filter $filter) {
            $userModel = config('admin.database.users_model');

            $filter->equal('user_id', admin_text('admin.log_user', 'User'))->select($userModel::all()->pluck('name', 'id'));
            $filter->equal('method', admin_text('admin.log_method', 'Method'))->select(array_combine(OperationLog::$methods, OperationLog::$methods));
            $filter->like('path', admin_text('admin.log_path', 'Path'));
            $filter->equal('ip', admin_text('admin.log_ip', 'IP'));
        });

        return $grid;
    }

    /**
     * @param mixed $id
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy($id)
    {
        $ids = explode(',', $id);

        if (OperationLog::destroy(array_filter($ids))) {
            $data = [
                'status'  => true,
                'message' => trans('admin.delete_succeeded'),
            ];
        } else {
            $data = [
                'status'  => false,
                'message' => trans('admin.delete_failed'),
            ];
        }

        return response()->json($data);
    }
}
