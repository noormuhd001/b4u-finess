<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('membership_switch_requests', function (Blueprint $table) {
            $table->string('request_type')->default('switch')->after('requested_plan_name');
        });
    }

    public function down(): void
    {
        Schema::table('membership_switch_requests', function (Blueprint $table) {
            $table->dropColumn('request_type');
        });
    }
};
