<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('membership_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('membership_plan_id')->nullable()->constrained()->nullOnDelete();
            $table->string('plan_name');
            $table->string('event_type');
            $table->timestamp('purchased_at');
            $table->timestamp('starts_at');
            $table->timestamp('expires_at')->nullable();
            $table->unsignedSmallInteger('duration_months')->default(1);
            $table->decimal('original_price', 10, 2)->nullable();
            $table->decimal('discount_amount', 10, 2)->nullable();
            $table->decimal('final_price', 10, 2)->nullable();
            $table->string('offer_title')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'starts_at']);
        });

        DB::table('users')
            ->join('membership_plans', 'membership_plans.id', '=', 'users.membership_plan_id')
            ->where('users.cash_payment_status', 'received')
            ->whereNotNull('users.membership_started_at')
            ->select([
                'users.id as user_id',
                'users.membership_plan_id',
                'membership_plans.name as plan_name',
                'users.membership_started_at as starts_at',
                'users.membership_started_at as purchased_at',
                'users.membership_expires_at as expires_at',
                'users.membership_duration_months as duration_months',
                'users.membership_original_price as original_price',
                'users.membership_discount_amount as discount_amount',
                'users.membership_final_price as final_price',
                'users.membership_offer_id',
                'users.created_at',
                'users.updated_at',
            ])
            ->orderBy('users.id')
            ->chunk(200, function ($users): void {
                $offerIds = $users->pluck('membership_offer_id')->filter()->unique();
                $offers = DB::table('membership_offers')->whereIn('id', $offerIds)->pluck('title', 'id');

                foreach ($users as $user) {
                    DB::table('membership_histories')->insert([
                        'user_id' => $user->user_id,
                        'membership_plan_id' => $user->membership_plan_id,
                        'plan_name' => $user->plan_name,
                        'event_type' => 'purchase',
                        'purchased_at' => $user->purchased_at,
                        'starts_at' => $user->starts_at,
                        'expires_at' => $user->expires_at,
                        'duration_months' => $user->duration_months ?: 1,
                        'original_price' => $user->original_price,
                        'discount_amount' => $user->discount_amount,
                        'final_price' => $user->final_price,
                        'offer_title' => $offers[$user->membership_offer_id] ?? null,
                        'created_at' => $user->created_at,
                        'updated_at' => $user->updated_at,
                    ]);
                }
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('membership_histories');
    }
};
