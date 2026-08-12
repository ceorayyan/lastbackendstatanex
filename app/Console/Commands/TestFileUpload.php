<?php

namespace App\Console\Commands;

use App\Models\Review;
use App\Models\User;
use App\Utils\FileImporter;
use Illuminate\Console\Command;
use Illuminate\Http\UploadedFile;

class TestFileUpload extends Command
{
    protected $signature = 'test:file-upload';
    protected $description = 'Test file upload and parsing';

    public function handle()
    {
        $this->info('=== TESTING FILE UPLOAD ===');
        
        // Get or create a test review
        $review = Review::first();
        if (!$review) {
            $user = User::first();
            if (!$user) {
                $this->error('No users found. Please create a user first.');
                return 1;
            }
            $review = Review::create([
                'user_id' => $user->id,
                'title' => 'Test Review',
                'description' => 'Test review for file import',
            ]);
            $this->info("Created test review with ID: {$review->id}");
        } else {
            $this->info("Using existing review: {$review->title} (ID: {$review->id})");
        }
        
        $this->newLine();
        
        // Test files
        $testFiles = [
            'storage/app/public/articles/csv-diabetes-set.csv',
            'storage/app/public/articles/pubmed-diabetes-set.txt',
            'storage/app/public/articles/pubmed-diabetes-set.nbib',
        ];
        
        foreach ($testFiles as $filepath) {
            if (!file_exists($filepath)) {
                $this->error("File not found: $filepath");
                continue;
            }
            
            $filename = basename($filepath);
            $this->line("Testing: $filename");
            $this->line(str_repeat("-", 60));
            
            try {
                // Create an UploadedFile instance
                $file = new UploadedFile(
                    $filepath,
                    $filename,
                    mime_content_type($filepath),
                    null,
                    true
                );
                
                // Parse the file
                $articles = FileImporter::parseFile($file);
                
                $this->info("✓ SUCCESS");
                $this->line("  Articles parsed: " . count($articles));
                
                if (count($articles) > 0) {
                    $this->line("  First article: " . substr($articles[0]['title'] ?? 'N/A', 0, 60));
                }
                
                // Now test the actual upload
                $this->line("  Testing database insertion...");
                
                $extension = strtolower($file->getClientOriginalExtension());
                $storedFileName = FileImporter::generateRandomFileName($extension);
                $path = $file->storeAs('articles', $storedFileName, 'public');
                
                $articlesCreated = 0;
                $errors = [];
                $batchSize = 500;
                $articlesBatch = [];
                $now = now();
                
                foreach ($articles as $index => $articleData) {
                    try {
                        $insertData = [
                            'review_id' => $review->id,
                            'title' => $articleData['title'] ?? "Article " . ($index + 1),
                            'authors' => $articleData['authors'] ?? null,
                            'abstract' => $articleData['abstract'] ?? null,
                            'url' => $articleData['url'] ?? null,
                            'file_path' => $path,
                            'original_file_name' => $filename,
                            'stored_file_name' => $storedFileName,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                        
                        $articlesBatch[] = $insertData;
                        $articlesCreated++;
                        
                        if (count($articlesBatch) >= $batchSize) {
                            \DB::table('articles')->insert($articlesBatch);
                            $articlesBatch = [];
                        }
                    } catch (\Exception $e) {
                        $errors[] = "Row " . ($index + 1) . ": " . $e->getMessage();
                    }
                }
                
                if (!empty($articlesBatch)) {
                    \DB::table('articles')->insert($articlesBatch);
                }
                
                $this->line("  Articles inserted: $articlesCreated");
                if (!empty($errors)) {
                    $this->warn("  Errors: " . implode(", ", $errors));
                }
                
            } catch (\Exception $e) {
                $this->error("✗ FAILED: " . $e->getMessage());
            }
            
            $this->newLine();
        }
        
        $this->info("Done!");
        return 0;
    }
}
