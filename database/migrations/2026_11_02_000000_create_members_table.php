<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('members', function (Blueprint $t) {
            $t->id();
            $t->string('name')->index();
            $t->string('phone', 30)->nullable();
            $t->foreignId('trainer_id')->nullable()->constrained('trainers')->nullOnDelete(); // PT utama
            $t->date('joined_at')->nullable();
            $t->boolean('is_active')->default(true);
            $t->string('note')->nullable();
            $t->timestamps();
        });

        Schema::table('trainers', function (Blueprint $t) {
            $t->string('phone', 30)->nullable();
        });

        Schema::table('transactions', function (Blueprint $t) {
            $t->foreignId('member_id')->nullable()->constrained('members')->nullOnDelete();
        });

        // Data lama: buat member dari nama client yang sudah pernah tercatat
        $names = DB::table('transactions')
            ->select('client_name', DB::raw('MIN(date) as first_date'))
            ->groupBy('client_name')
            ->get();

        foreach ($names as $row) {
            $id = DB::table('members')->insertGetId([
                'name'       => $row->client_name,
                'joined_at'  => $row->first_date,
                'is_active'  => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('transactions')->where('client_name', $row->client_name)->update(['member_id' => $id]);
        }
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $t) {
            $t->dropConstrainedForeignId('member_id');
        });
        Schema::table('trainers', function (Blueprint $t) {
            $t->dropColumn('phone');
        });
        Schema::dropIfExists('members');
    }
};
