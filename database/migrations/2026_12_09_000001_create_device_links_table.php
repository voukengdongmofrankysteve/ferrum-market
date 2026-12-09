<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// A sign in request from the editor: the editor holds the device code, the person approves the short user code in the browser.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('device_links', function (Blueprint $t) {
            $t->id();
            $t->string('device_hash', 64)->unique();
            $t->string('user_code', 12)->unique();
            $t->string('client', 60)->default('Ferrum editor');
            $t->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $t->string('status', 12)->default('pending');
            // The token made at approval, kept encrypted until the editor collects it once.
            $t->text('token_enc')->nullable();
            $t->timestamp('expires_at');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_links');
    }
};
