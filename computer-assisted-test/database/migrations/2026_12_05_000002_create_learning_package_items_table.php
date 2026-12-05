<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('learning_package_items', function (Blueprint $table) {
            $table->id();
            $table->uuid('learning_package_id');
            $table->string('item_type');
            $table->string('item_id');
            $table->timestamps();

            $table->foreign('learning_package_id')
                ->references('id')
                ->on('learning_packages')
                ->onDelete('cascade');

            $table->index(['learning_package_id', 'item_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('learning_package_items');
    }
};
