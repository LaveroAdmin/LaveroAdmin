<?php

namespace LaveroAdmin\Admin\Grid\Concerns;

use Illuminate\Support\Collection;
use LaveroAdmin\Admin\Grid;
use LaveroAdmin\Admin\Grid\Preferences\GridPreferenceStore;
use LaveroAdmin\Admin\Grid\Tools\ColumnSelector;

trait CanHidesColumns
{
    /**
     * Default columns be hidden.
     *
     * @var array
     */
    public $hiddenColumns = [];

    /**
     * Guard so column preferences are synced only once per grid instance request.
     *
     * @var bool
     */
    protected $columnsPreferenceSynced = false;

    /**
     * Remove column selector on grid.
     *
     * @param bool $disable
     *
     * @return Grid|mixed
     */
    public function disableColumnSelector(bool $disable = true)
    {
        return $this->option('show_column_selector', !$disable);
    }

    /**
     * @return bool
     */
    public function showColumnSelector()
    {
        return $this->option('show_column_selector');
    }

    /**
     * @return string
     */
    public function renderColumnSelector()
    {
        return (new ColumnSelector($this))->render();
    }

    /**
     * Setting default shown columns on grid.
     *
     * @param array|string $columns
     *
     * @return $this
     */
    public function hideColumns($columns)
    {
        if (func_num_args()) {
            $columns = (array) $columns;
        } else {
            $columns = func_get_args();
        }

        $this->hiddenColumns = array_merge($this->hiddenColumns, $columns);

        return $this;
    }

    /**
     * Get visible columns from request query or remembered user preferences.
     *
     * @return array
     */
    protected function getVisibleColumnsFromQuery()
    {
        $defaults = $this->getDefaultVisibleColumnNames();
        $canPersist = method_exists($this, 'shouldRememberPreferences')
            && $this->shouldRememberPreferences()
            && $this->showColumnSelector();

        if (request()->has(ColumnSelector::SELECT_COLUMN_NAME)) {
            $raw = (string) request(ColumnSelector::SELECT_COLUMN_NAME, '');

            if ($raw === ColumnSelector::RESET_VALUE || trim($raw) === '') {
                if (!$this->columnsPreferenceSynced && $canPersist) {
                    GridPreferenceStore::forgetColumns($this);
                    $this->columnsPreferenceSynced = true;
                }

                return $defaults;
            }

            $requested = array_values(array_unique(array_filter(explode(',', $raw))));
            $allowed = array_values(array_diff(
                $this->columnNames,
                [Grid\Column::SELECT_COLUMN_NAME, Grid\Column::ACTION_COLUMN_NAME]
            ));
            $requested = array_values(array_intersect($requested, $allowed));

            if (!$this->columnsPreferenceSynced && $canPersist) {
                $sortedReq = $requested;
                $sortedDef = $defaults;
                sort($sortedReq);
                sort($sortedDef);

                if ($sortedReq === $sortedDef || empty($requested)) {
                    GridPreferenceStore::forgetColumns($this);
                } else {
                    GridPreferenceStore::setColumns($this, $requested);
                }
                $this->columnsPreferenceSynced = true;
            }

            return $requested ?: $defaults;
        }

        if ($canPersist) {
            $saved = GridPreferenceStore::getColumns($this);
            if (is_array($saved) && !empty($saved)) {
                $valid = array_values(array_intersect($saved, $this->columnNames));
                if (!empty($valid)) {
                    return $valid;
                }
            }
        }

        return $defaults;
    }

    /**
     * Get all visible column instances.
     *
     * @return Collection|static
     */
    public function visibleColumns()
    {
        $visible = $this->getVisibleColumnsFromQuery();

        if (empty($visible)) {
            return $this->columns;
        }

        array_push($visible, Grid\Column::SELECT_COLUMN_NAME, Grid\Column::ACTION_COLUMN_NAME);

        return $this->columns->filter(function (Grid\Column $column) use ($visible) {
            return in_array($column->getName(), $visible);
        });
    }

    /**
     * Get all visible column names.
     *
     * @return array
     */
    public function visibleColumnNames()
    {
        $visible = $this->getVisibleColumnsFromQuery();

        if (empty($visible)) {
            return $this->columnNames;
        }

        array_push($visible, Grid\Column::SELECT_COLUMN_NAME, Grid\Column::ACTION_COLUMN_NAME);

        return collect($this->columnNames)->filter(function ($column) use ($visible) {
            return in_array($column, $visible);
        })->toArray();
    }

    /**
     * Get default visible column names.
     *
     * @return array
     */
    public function getDefaultVisibleColumnNames()
    {
        return array_values(
            array_diff(
                $this->columnNames,
                $this->hiddenColumns,
                [Grid\Column::SELECT_COLUMN_NAME, Grid\Column::ACTION_COLUMN_NAME]
            )
        );
    }
}
