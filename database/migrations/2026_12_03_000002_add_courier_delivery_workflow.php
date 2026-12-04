<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('courier_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->foreignId('market_id')->constrained('markets')->restrictOnDelete();
            $table->boolean('is_available')->default(true)->index();
            $table->timestamp('last_assigned_at')->nullable();
            $table->timestamps();
        });

        Schema::create('courier_invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('courier_id')->constrained('users')->cascadeOnDelete();
            $table->string('token_hash',64)->unique();
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
        });

        Schema::table('shipments', function (Blueprint $table) {
            $table->foreignId('courier_id')->nullable()->after('seller_id')
                ->constrained('users')->nullOnDelete();
            $table->timestamp('assigned_at')->nullable();
            $table->timestamp('picked_up_at')->nullable();
            $table->string('delivery_code_encrypted',512)->nullable();
        });

        Schema::table('seller_orders', function (Blueprint $table) {
            $table->timestamp('picked_up_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('seller_orders', function (Blueprint $table) {
            $table->dropColumn('picked_up_at');
        });
        Schema::table('shipments', function (Blueprint $table) {
            $table->dropForeign(['courier_id']);
            $table->dropColumn(['courier_id','assigned_at','picked_up_at','delivery_code_encrypted']);
        });
        Schema::dropIfExists('courier_invitations');
        Schema::dropIfExists('courier_profiles');
    }
};