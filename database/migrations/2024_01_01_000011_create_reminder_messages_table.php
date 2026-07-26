<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reminder_messages', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['birthday', 'expiration', 'promotion', 'custom']);
            $table->string('name', 100);
            $table->text('message_template');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reminder_messages');
    }
};
