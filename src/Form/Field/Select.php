<?php

namespace ZiiX\Admin\Form\Field;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use ZiiX\Admin\Form\Field;
use ZiiX\Admin\Form\Field\Traits\CanCascadeFields;

class Select extends Field
{
    use CanCascadeFields;

    /**
     * @var array
     */
    protected $groups = [];

    /**
     * @var array
     */
    protected $config = [];

    /**
     * @var string
     */
    protected $cascadeEvent = 'change';

    /**
     * @var bool
     */
    protected $native = false;

    public $additional_script = '';

    /**
     * Set options.
     *
     * @param array|callable|string $options
     *
     * @return $this|mixed
     */
    public function options($options = [])
    {
        // remote options
        if (is_string($options)) {
            // reload selected
            if (class_exists($options) && in_array(Model::class, class_parents($options))) {
                return $this->model(...func_get_args());
            }

            return $this->loadRemoteOptions(...func_get_args());
        }

        if ($options instanceof Arrayable) {
            $options = $options->toArray();
        }

        if (is_callable($options)) {
            $this->options = $options;
        } else {
            $this->options = (array) $options;
        }

        return $this;
    }

    /**
     * @param array $groups
     */

    /**
     * Set option groups.
     *
     * eg: $group = [
     *        [
     *        'label' => 'xxxx',
     *        'options' => [
     *            1 => 'foo',
     *            2 => 'bar',
     *            ...
     *        ],
     *        ...
     *     ]
     *
     * @param array $groups
     *
     * @return $this
     */
    public function groups(array $groups)
    {
        $this->groups = $groups;

        return $this;
    }

    /**
     * Load options for other select on change.
     *
     * @param string $field
     * @param string $sourceUrl
     * @param string $idField
     * @param string $textField
     *
     * @return $this
     */
    public function load($field, $url, $idField = 'id', $textField = 'text', bool $allowClear = true)
    {
        if (Str::contains($field, '.')) {
            $field = $this->formatName($field);
            $class = str_replace(['[', ']'], '_', $field);
        } else {
            $class = $field;
        }

        $this->additional_script .= <<<JS

            let elm = document.querySelector("{$this->getElementClassSelector()}");
            var lookupTimeout;
            elm.addEventListener('change', function(event) {
                var obj = {$this->choicesObjName()}.getValue();
                if(obj instanceof Array && obj.length > 0){
                    var query = {$this->choicesObjName()}.getValue().map((i) => { return i.value; }).join(',');    
                }else{
                    var query = {$this->choicesObjName()}.getValue().value;
                }
                var current_value = {$this->choicesObjName($field)}.getValue().value;
                admin.ajax.post("{$url}",{query:query},function(data){
                    let found = false;
                    for (i in data.data){
                        if (data.data[i].id == current_value){
                            data.data[i].selected = true;
                            found = true;
                        }
                    }
                    if (!found){
                        data.data.push({'{$idField}':'','{$textField}':'','selected':true});
                    }
                    {$this->choicesObjName($field)}.setChoices(data.data, '{$idField}', '{$textField}', true);
                })
            });
JS;

        return $this;
    }

    /**
     * Load options from current selected resource(s).
     *
     * @param string $model
     * @param string $idField
     * @param string $textField
     *
     * @return $this
     */
    public function model($model, $idField = 'id', $textField = 'name')
    {
        if (!class_exists($model)
            || !in_array(Model::class, class_parents($model))
        ) {
            throw new \InvalidArgumentException("[$model] must be a valid model class");
        }

        $this->options = function ($value) use ($model, $idField, $textField) {
            if (empty($value)) {
                return [];
            }

            $resources = [];

            if (is_array($value)) {
                if (Arr::isAssoc($value)) {
                    $resources[] = Arr::get($value, $idField);
                } else {
                    $resources = array_column($value, $idField);
                }
            } else {
                $resources[] = $value;
            }

            return $model::find($resources)->pluck($textField, $idField)->toArray();
        };

        return $this;
    }

    /**
     * Load options from remote.
     *
     * @param string $url
     * @param array  $parameters
     * @param array  $options
     *
     * @return $this
     */
    protected function loadRemoteOptions($url, $parameters = [], $options = [])
    {
        $this->config = array_merge([
            'removeItems'        => true,
            'removeItemButton'   => true,
            'allowHTML'          => true,
        ], $this->config);

        $parameters_json = json_encode($parameters);

        $this->additional_script .= <<<JS
        admin.ajax.post("{$url}",{$parameters_json},function(data){
            {$this->choicesObjName()}.setChoices(data.data, 'id', 'text', true);
        });
JS;

        return $this;
    }

    /**
     * Load options from ajax results.
     *
     * @param string $url
     * @param $idField
     * @param $textField
     *
     * @return $this
     */
    public function ajax($url, $idField = 'id', $textField = 'text')
    {
        $this->config = array_merge([
            'removeItems'        => true,
            'removeItemButton'   => true,
            'allowHTML'          => true,
            'placeholder'        => $this->label,
        ], $this->config);

        $obj = $this->choicesObjName();

        // Bound per widget rather than to the first one on the page, so the search
        // works in every row of a hasMany table and in rows added after load.
        $this->additional_script = <<<JS
            {$obj}_all.forEach(function (choices) {
                var element = choices.passedElement.element;

                if (element.dataset.choicesAjaxBound) {
                    return;
                }

                element.dataset.choicesAjaxBound = '1';

                var lookupTimeout;

                element.addEventListener('search', function () {
                    clearTimeout(lookupTimeout);
                    lookupTimeout = setTimeout(function () {
                        admin.ajax.post("{$url}", {query: choices.input.value}, function (data) {
                            choices.setChoices(data.data, '{$idField}', '{$textField}', true);
                        });
                    }, 250);
                });

                element.addEventListener('choice', function () {
                    choices.setChoices([], '{$idField}', '{$textField}', true);
                });
            });
        JS;

        return $this;
    }

    /**
     * Set use browser native selectbox.
     *
     * @return $this
     */
    public function useNative()
    {
        $this->native = true;

        return $this;
    }

    /**
     * Set use browser native selectbox.
     *
     * @return $this
     */
    public function useChoicesjs()
    {
        $this->native = false;

        return $this;
    }

    /**
     * Set config for Choicesjs.
     *
     * all configurations see https://github.com/jshjohnson/Choices
     *
     * @param string $key
     * @param mixed  $val
     *
     * @return $this
     */
    public function config($key, $val)
    {
        $this->config[$key] = $val;

        return $this;
    }

    /**
     * Set as readonly (actual dissable with backup hidden field).
     */
    public function readonly($set = true): self
    {
        $this->useNative();
        $this->config('readonly', $set);
        $this->disabled($set);

        return parent::readonly($set);
    }

    /**
     * Returns variable name for ChoicesJS object.
     */
    public function choicesObjName($field = false)
    {
        if (empty($field)) {
            $field = str_replace([' ', '-'], ['_', '_'], $this->getElementClassString());
        }

        return 'choices_'.$field;
    }

    /**
     * Check if field should be rendered as Choises JS (not the case if fields are embed in popup).
     */
    public function allowedChoicesJs()
    {
        $class = get_class($this);

        return in_array($class, [
            'ZiiX\Admin\Form\Field\Select',
            'ZiiX\Admin\Form\Field\Tags',
            'ZiiX\Admin\Form\Field\MultipleSelect',
            'ZiiX\Admin\Form\Field\Timezone',
        ]);
    }

    /**
     * {@inheritdoc}
     */
    public function render()
    {
        $configs = array_merge([
            'removeItems'        => true,
            'removeItemButton'   => true,
            'allowHTML'          => true,
            'placeholder'        => [
                'id'   => '',
                'text' => $this->label,
            ],
            'classNames' => [
                // Choices feeds every entry to classList.add(), which rejects a
                // token containing whitespace. A field inside a nested form has
                // more than one element class ("participants user_id"), so the
                // class string has to be split into separate tokens here.
                // getElementClassString() returns an array for fields with an
                // associative element class, hence the flatten first.
                'containerOuter' => array_merge(
                    ['choices'],
                    preg_split('/\s+/', implode(' ', (array) $this->getElementClassString()), -1, PREG_SPLIT_NO_EMPTY)
                ),
            ],
        ], $this->config);
        $configs = json_encode($configs);

        if (!$this->native && $this->allowedChoicesJs()) {
            $obj      = $this->choicesObjName();
            $selector = $this->getElementClassSelector();
            $extra    = $this->additional_script;

            // Choices resolves a string selector with querySelector, so it only ever
            // bound the first match. That is invisible on an ordinary form, but a
            // hasMany table renders this field once per row and NestedForm gives
            // every row the same element class, so only the first row became a
            // widget and the rest stayed plain selects.
            //
            // Emitting the script per row does not help: the rows produce identical
            // scripts and HasAssets::script() runs them through unique(), so exactly
            // one copy survives. That copy therefore has to bind every element it
            // finds, and stay harmless when it does run more than once - hence the
            // querySelectorAll, the data flag, and the function wrapper that keeps
            // the declarations below out of the shared scope.
            $this->script .= <<<JS
(function () {
    var elements = document.querySelectorAll('{$selector}');

    if (!elements.length) {
        return;
    }

    window.{$obj}_all = window.{$obj}_all || [];

    elements.forEach(function (element) {
        if (element.dataset.choicesBound) {
            return;
        }

        element.dataset.choicesBound = '1';

        var instance = new Choices(element, {$configs});

        window.{$obj}_all.push(instance);

        if (!window.{$obj}) {
            window.{$obj} = instance;
        }
    });

    // Kept so the scripts below, which were written against a single widget,
    // keep referring to the first one exactly as they did before.
    var {$obj} = window.{$obj};
    var {$obj}_all = window.{$obj}_all;
    var elm = elements[0];

    {$extra}
})();
JS;
        }

        if ($this->options instanceof \Closure) {
            if ($this->form) {
                $this->options = $this->options->bindTo($this->form->model());
            }
            $this->options(call_user_func($this->options, $this->value, $this));
        }

        $this->options = array_filter($this->options, 'strlen');

        $this->addVariables([
            'options' => $this->options,
            'groups'  => $this->groups,
        ]);

        $this->addCascadeScript();

        $this->attribute('data-value', implode(',', (array) $this->value()));

        return parent::render();
    }
}
