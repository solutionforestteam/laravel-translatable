<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('sf_translations')) {
            return;
        }

        Schema::create('sf_translations', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->integer('translatable_id');
            $table->string('translatable_type', 250);
            $table->string('lang', 20);
            $table->char('searchable', 1)->default(0);
            $table->text('content')->nullable(true);
            $table->string('content_key', 250);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sf_translations');
    }
};
