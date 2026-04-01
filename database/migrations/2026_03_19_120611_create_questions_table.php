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
        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->unsignedBigInteger('category_id');
            $table->string('question')->nullable();
            $table->enum('type', ['single_choice', 'true_false', 'match', 'Fill in the blank', 'single_line', 
                'multi_line', 'multiple_choice'])->default('single_choice');
            $table->integer('points')->default(10);
            $table->enum('difficulty', ['Easy', 'Medium', 'Hard'])->default('Easy');
            $table->text('explanation')->nullable();
            $table->boolean('status')->default(1);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->boolean('is_deleted')->default(0);  

            $table->foreign('category_id')->references('id')->on('category')->onDelete('cascade');      
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('questions');
    }
};
