<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('membership_follow_ups');
    }

    public function down(): void
    {
        // Follow-up tracking is intentionally not stored anymore.
    }
};
