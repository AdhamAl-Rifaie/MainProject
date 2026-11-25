<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('eg_drug_candidates', function (Blueprint $table) {
            $table->text('uses')->nullable();
            $table->text('units')->nullable();
        });

        $grammar = DB::connection()->getQueryGrammar();

        DB::table('eg_drug_candidates')->update([
            'uses' => DB::raw($grammar->wrap('source_record->uses')),
            'units' => DB::raw($grammar->wrap('source_record->units')),
        ]);
    }

    public function down(): void
    {
        Schema::table('eg_drug_candidates', function (Blueprint $table) {
            $table->dropColumn(['uses', 'units']);
        });
    }
};
