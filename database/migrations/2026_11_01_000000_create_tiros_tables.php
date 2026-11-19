<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trainers', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('settings', function (Blueprint $t) {
            $t->string('name')->primary();
            $t->string('value');
        });

        // Satu tabel untuk semua pemasukan client:
        // paket_8, paket_16, paket_20, bulanan, harian, keliling
        Schema::create('transactions', function (Blueprint $t) {
            $t->id();
            $t->string('type', 20)->index();
            $t->date('date')->index();
            $t->string('client_name');
            $t->unsignedBigInteger('amount');
            $t->foreignId('trainer_id')->nullable()->constrained('trainers')->nullOnDelete();
            $t->string('payment_method', 10)->default('cash'); // cash | transfer
            $t->string('status', 10)->default('lunas');
            $t->string('variant', 10)->nullable();             // harian: gym | gym_pt
            $t->string('period', 7)->nullable();               // bulanan: YYYY-MM
            $t->string('note')->nullable();
            // Hasil bagi disimpan saat transaksi dibuat (snapshot)
            $t->unsignedBigInteger('trainer_share')->default(0);
            $t->unsignedBigInteger('gym_share')->default(0);
            $t->unsignedBigInteger('maintenance_share')->default(0);
            $t->unsignedBigInteger('electricity_share')->default(0);
            $t->unsignedBigInteger('management_share')->default(0);
            $t->timestamps();
        });

        Schema::create('drink_sales', function (Blueprint $t) {
            $t->id();
            $t->date('date')->index();
            $t->string('item_name');
            $t->string('category')->nullable();
            $t->unsignedInteger('qty');
            $t->unsignedBigInteger('price');
            $t->unsignedBigInteger('total');
            $t->timestamps();
        });

        Schema::create('expenses', function (Blueprint $t) {
            $t->id();
            $t->date('date')->index();
            $t->string('description');
            $t->unsignedBigInteger('amount');
            $t->string('category', 12)->default('umum'); // umum | perawatan | listrik
            $t->timestamps();
        });

        Schema::create('incentives', function (Blueprint $t) {
            $t->id();
            $t->foreignId('trainer_id')->constrained('trainers')->cascadeOnDelete();
            $t->string('month', 7); // YYYY-MM
            $t->unsignedBigInteger('amount')->default(0);
            $t->timestamps();
            $t->unique(['trainer_id', 'month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('incentives');
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('drink_sales');
        Schema::dropIfExists('transactions');
        Schema::dropIfExists('settings');
        Schema::dropIfExists('trainers');
    }
};
