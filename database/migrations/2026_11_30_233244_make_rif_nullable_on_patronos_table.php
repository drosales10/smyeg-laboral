<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('patronos', function (Blueprint $table) {
            $table->string('rif', 20)->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::table('patronos')
            ->whereNull('rif')
            ->orderBy('id')
            ->each(function (object $patrono): void {
                DB::table('patronos')
                    ->where('id', $patrono->id)
                    ->update(['rif' => 'SR-'.$patrono->id]);
            });

        Schema::table('patronos', function (Blueprint $table) {
            $table->string('rif', 20)->nullable(false)->change();
        });
    }
};
