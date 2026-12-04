<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Optional: the email addresses everyone with the role should have (a regular expression).
        Schema::table('access_roles', function (Blueprint $table) {
            $table->string('address_pattern', 500)->nullable()->after('all_permissions');
        });
    }

    public function down(): void
    {
        Schema::table('access_roles', function (Blueprint $table) {
            $table->dropColumn('address_pattern');
        });
    }
};
