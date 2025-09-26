<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateUploadsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('uploads', function (Blueprint $table) {
            $table->id();
            $table->string('upload_id')->unique(); // Unique identifier for the upload session
            $table->string('original_filename');
            $table->string('file_path')->nullable();
            $table->string('mime_type');
            $table->bigInteger('file_size');
            $table->string('checksum'); // MD5 or SHA256 checksum
            $table->integer('total_chunks');
            $table->integer('uploaded_chunks')->default(0);
            $table->json('chunk_checksums')->nullable(); // Store checksums for each chunk
            $table->enum('status', ['pending', 'uploading', 'completed', 'failed'])->default('pending');
            $table->text('error_message')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            
            $table->index(['upload_id']);
            $table->index(['status']);
            $table->index(['created_at']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('uploads');
    }
}
