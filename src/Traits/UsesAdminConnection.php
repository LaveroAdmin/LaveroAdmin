<?php

namespace LaveroAdmin\Admin\Traits;

/**
 * Configure an Eloquent model to use the configured LaveroAdmin database connection.
 */
trait UsesAdminConnection
{
    /**
     * Get the current connection name for the model.
     *
     * @return string|null
     */
    public function getConnectionName()
    {
        return config('admin.database.connection') ?: parent::getConnectionName();
    }
}
