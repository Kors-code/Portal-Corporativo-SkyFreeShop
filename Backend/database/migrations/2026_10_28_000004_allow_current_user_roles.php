<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $column = collect(Schema::getColumns('users'))->firstWhere('name', 'role');
        if (($column['type_name'] ?? null) === 'enum') {
            // Roles are validated against access.profiles at application entry.
            // The old enum excluded Administrativo and the personal-view roles.
            Schema::table('users', fn (Blueprint $table) => $table->string('role', 50)->change());
        }
    }

    public function down(): void
    {
        // Keep the compatible string column: reverting to the old enum would
        // truncate valid Administrativo/Especializado/Degustador accounts.
    }
};
