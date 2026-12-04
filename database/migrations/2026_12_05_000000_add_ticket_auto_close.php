<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('ticket_automation_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('enabled')->default(false);
            $table->unsignedSmallInteger('hours')->default(24);
            $table->unsignedSmallInteger('warning_hours')->default(4);
            $table->timestamps();
        });
        DB::table('ticket_automation_settings')->insert([
            'id' => 1, 'enabled' => false, 'hours' => 24, 'warning_hours' => 4,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        Schema::table('tickets', function (Blueprint $table) {
            $table->timestamp('auto_close_at')->nullable();
            $table->unsignedSmallInteger('auto_close_warning_hours')->nullable();
            $table->string('auto_close_blocked_reason', 80)->nullable();
            $table->string('closed_by_type', 16)->nullable();
            $table->timestamp('auto_closed_at')->nullable();
            $table->timestamp('ams_action_confirmed_at')->nullable();
            $table->unsignedBigInteger('ams_action_confirmed_by')->nullable();
            $table->unsignedBigInteger('ams_action_confirmed_revision')->nullable();
            $table->index(['status', 'auto_close_at'], 'tickets_auto_close_due_idx');
        });
        // No historical backfill or enrollment. Existing tickets remain untouched.
    }

    public function down(): void {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropIndex('tickets_auto_close_due_idx');
            $table->dropColumn(['auto_close_at', 'auto_close_warning_hours', 'auto_close_blocked_reason',
                'closed_by_type', 'auto_closed_at', 'ams_action_confirmed_at',
                'ams_action_confirmed_by', 'ams_action_confirmed_revision']);
        });
        Schema::dropIfExists('ticket_automation_settings');
    }
};
