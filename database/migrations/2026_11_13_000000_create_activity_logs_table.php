<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            // Tanpa foreign key: log tetap ada walau akunnya dihapus
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('user_name', 150);
            $table->string('action', 20)->index();
            $table->string('subject', 40);
            $table->string('description', 500);
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
