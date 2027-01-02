<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Create the admin user preferences table for persisting per-user UI settings.
 */
class CreateAdminUserPreferencesTable extends Migration
{
    /**
     * Get the migration database connection name.
     *
     * @return string|null
     */
    public function getConnection()
    {
        return config('admin.database.connection') ?: config('database.default');
    }

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        $tableName = config('admin.database.user_preferences_table', 'admin_user_preferences');

        Schema::create($tableName, function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedInteger('user_id')->index();
            $table->string('preference_key', 191);
            $table->text('value');
            $table->timestamps();

            $table->unique(['user_id', 'preference_key'], 'admin_user_prefs_user_key_unique');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        $tableName = config('admin.database.user_preferences_table', 'admin_user_preferences');

        Schema::dropIfExists($tableName);
    }
}
