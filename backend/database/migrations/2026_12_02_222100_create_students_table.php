<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // STEP 1: up() builds the table. It runs when you type: php artisan migrate
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('faculty', 30);                   // Engineering, Informatics, Design or Business
            $table->unsignedSmallInteger('class_year');      // 2028
            $table->string('quote', 160);
            $table->string('photo')->nullable();             // the Cloudinary URL (empty until a photo is uploaded)
            $table->string('photo_public_id')->nullable();   // Cloudinary's id for the image, needed to delete it later
            $table->boolean('featured')->default(false);
            $table->timestamps();
        });
    }

    // STEP 2: down() undoes up(). It runs on: php artisan migrate:rollback
    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};
