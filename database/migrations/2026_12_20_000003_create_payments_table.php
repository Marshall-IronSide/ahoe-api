<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('recipient_id')->constrained()->cascadeOnDelete();
            $table->string('service');
            $table->decimal('amount_eur', 10, 2);
            $table->decimal('fee_eur', 10, 2);
            $table->decimal('total_eur', 10, 2);
            $table->unsignedInteger('amount_fcfa');
            $table->unsignedInteger('total_fcfa');
            $table->string('status'); // initiated, paid, transmitted, delivered, confirmed
            $table->string('reference')->unique();
            $table->json('events');   // the timeline shown in the app
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
