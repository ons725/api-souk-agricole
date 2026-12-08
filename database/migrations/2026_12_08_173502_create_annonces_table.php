<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('annonces', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('produit_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('region_id')->constrained();
            $table->string('titre');
            $table->text('description');
            $table->decimal('prix', 10, 2);
            $table->unsignedInteger('quantite')->default(1);
            $table->boolean('actif')->default(true);
            $table->timestamps();

            $table->index(['region_id', 'actif']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('annonces');
    }
};
