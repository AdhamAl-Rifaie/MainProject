<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('eg_drug_candidates', function (Blueprint $table) {
            $table->unsignedBigInteger('source_id')->primary();
            $table->char('source_revision', 40);
            $table->text('name');
            $table->text('arabic_name');
            $table->text('company');
            $table->json('source_record');
            $table->unsignedTinyInteger('preview_image');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('eg_drug_candidates');
    }
};
