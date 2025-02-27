<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTestTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create(config('wk-core.table.user'), function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });
        Schema::create(config('wk-core.table.morph-image.images'), function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->nullableMorphs('host');
            $table->nullableMorphs('morph');
            $table->string('filename')->nullable();
            $table->string('serial')->nullable();
            $table->string('identifier')->nullable();
            $table->string('type')->nullable();
            $table->string('size')->nullable();
            $table->longText('data')->nullable();
            $table->json('options')->nullable();
            $table->unsignedBigInteger('order')->nullable();
            $table->boolean('is_visible')->default(1);
            $table->boolean('is_enabled')->default(1);

            $table->timestampsTz();
            $table->softDeletes();

            $table->index('serial');
            $table->index('identifier');
            $table->index(['type', 'size']);
            $table->index('is_visible');
            $table->index('is_enabled');
        });
        Schema::create(config('wk-core.table.morph-category.categories'), function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('serial')->nullable();

            $table->timestampsTz();
            $table->softDeletes();
        });
        Schema::create(config('wk-core.table.morph-category.categories_morphs'), function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('category_id')->nullable();
            $table->morphs('morph');
            $table->timestamps();
        });
        Schema::create(config('wk-core.table.morph-tag.tags'), function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('serial')->nullable();

            $table->timestampsTz();
            $table->softDeletes();
        });
        Schema::create(config('wk-core.table.morph-tag.tags_morphs'), function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('tag_id')->nullable();
            $table->morphs('morph');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists(config('wk-core.table.morph-tag.tags_morphs'));
        Schema::dropIfExists(config('wk-core.table.morph-tag.tags'));
        Schema::dropIfExists(config('wk-core.table.morph-category.categories_morphs'));
        Schema::dropIfExists(config('wk-core.table.morph-category.categories'));
        Schema::dropIfExists(config('wk-core.table.morph-image.images'));
        Schema::dropIfExists(config('wk-core.table.user'));
    }
}
