<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Create the admin passkeys table for passwordless WebAuthn authentication.
 */
class CreateAdminPasskeysTable extends Migration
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
        $tableName = config('admin.database.passkeys_table', 'admin_passkeys');

        Schema::create($tableName, function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedInteger('user_id')->index();
            $table->string('name', 120);
            $table->string('credential_id', 512);
            $table->string('credential_id_hash', 64)->unique();
            $table->text('public_key_pem');
            $table->integer('public_key_alg')->default(-7);
            $table->unsignedBigInteger('sign_count')->default(0);
            $table->string('aaguid', 36)->nullable();
            $table->text('transports')->nullable();
            $table->boolean('backup_eligible')->default(false);
            $table->boolean('backup_state')->default(false);
            $table->timestamp('last_used_at')->nullable();
            $table->string('last_used_ip', 45)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        $tableName = config('admin.database.passkeys_table', 'admin_passkeys');

        Schema::dropIfExists($tableName);
    }
}
