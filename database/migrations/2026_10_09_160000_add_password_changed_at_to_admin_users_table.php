<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPasswordChangedAtToAdminUsersTable extends Migration
{
    /**
     * {@inheritdoc}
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
        // Fresh installs already get the column from create_admin_tables.
        if (Schema::hasColumn(config('admin.database.users_table'), 'password_changed_at')) {
            return;
        }

        Schema::table(config('admin.database.users_table'), function (Blueprint $table) {
            $table->timestamp('password_changed_at')->nullable()->after('remember_token');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table(config('admin.database.users_table'), function (Blueprint $table) {
            $table->dropColumn('password_changed_at');
        });
    }
}
