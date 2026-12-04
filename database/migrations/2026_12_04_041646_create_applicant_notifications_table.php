<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('applicant_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->string('event_type', 40)->default('ticket_received');
            $table->string('channel', 20);
            $table->string('status', 30)->index();
            $table->text('recipient');
            $table->text('payload');
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->string('error_code', 60)->nullable();
            $table->timestamp('last_dispatched_at')->nullable();
            $table->timestamp('attempted_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamps();
            $table->unique(
                ['ticket_id', 'event_type', 'channel'],
                'applicant_notice_event_channel_unique',
            );
        });
    }

    public function down(): void {
        Schema::dropIfExists('applicant_notifications');
    }
};
