<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('members', function (Blueprint $table) {
            $table->id();
            $table->string('member_id')->unique(); // e.g. MBR-0001
            $table->string('name');
            $table->string('phone')->nullable()->unique();
            $table->string('email')->nullable()->unique();
            $table->string('avatar_url')->nullable();
            $table->enum('level', ['BRONZE', 'SILVER', 'GOLD'])->default('BRONZE');
            $table->enum('status', ['Active Account', 'Inactive'])->default('Active Account');
            $table->integer('points')->default(0);
            $table->date('joined_date');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('members');
    }
};
