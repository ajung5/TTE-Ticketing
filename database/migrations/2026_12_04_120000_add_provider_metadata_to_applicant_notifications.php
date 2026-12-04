<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('applicant_notifications', function (Blueprint $table) {
            $table->string('provider_message_id', 32)->nullable();
            $table->string('provider_request_id', 32)->nullable();
            $table->string('provider_process', 30)->nullable();
            $table->unsignedSmallInteger('provider_http_status')->nullable();
        });
    }

    public function down(): void {
        Schema::table('applicant_notifications', function (Blueprint $table) {
            $table->dropColumn([
                'provider_message_id',
                'provider_request_id',
                'provider_process',
                'provider_http_status',
            ]);
        });
    }
};
