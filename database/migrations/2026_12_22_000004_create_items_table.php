<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->foreignId('item_group_id')->constrained()->restrictOnDelete();
            $table->foreignId('vendor_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('color_id')->nullable()->constrained()->nullOnDelete();
            $table->date('purchase_date');
            $table->text('specification');
            $table->decimal('price', 15, 2)->nullable();
            $table->string('quality')->default('Baik');
            $table->string('status')->default('Available')->index();
            $table->timestamp('qr_generated_at')->nullable();
            $table->timestamp('disposed_at')->nullable();
            $table->text('disposal_reason')->nullable();
            $table->timestamps();

            $table->index('item_group_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('items');
    }
};
