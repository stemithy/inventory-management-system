<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class BackfillProductIdentifiers extends Command
{
    protected $signature = 'inventory:backfill-identifiers
                            {--dry-run : Preview changes without modifying data}
                            {--apply : Apply the identifier conversion}';

    protected $description = 'Separate catalog numbers and primer/probe IDs from existing inventory records';

    public function handle(): int
    {
        if ($this->option('dry-run') && $this->option('apply')) {
            $this->error('Choose either --dry-run or --apply, not both.');

            return self::FAILURE;
        }

        $apply = (bool) $this->option('apply');

        $hasColumns =
            Schema::hasColumn('products', 'catalog_number') &&
            Schema::hasColumn('products', 'primer_probe_id');

        if ($apply && !$hasColumns) {
            $this->error('Required database columns do not exist.');
            $this->error('The database migration must be completed first.');

            return self::FAILURE;
        }

        $category = DB::table('categories')
            ->where('slug', 'primer-probe')
            ->first();

        if (!$category) {
            $this->error('Primer Probe category could not be found.');

            return self::FAILURE;
        }

        $this->info('Database: ' . DB::connection()->getDatabaseName());
        $this->info('Category: ' . $category->name);
        $this->info('Mode: ' . ($apply ? 'APPLY' : 'DRY RUN'));

        if (!$hasColumns) {
            $this->warn('Identifier columns do not exist yet.');
            $this->warn('Preview will use existing names and SKUs.');
        }

        try {
            return DB::transaction(function () use ($category, $apply) {

                $stockQuery = DB::table('products')->orderBy('id');

                if ($apply) {
                    $stockQuery->lockForUpdate();
                }

                $stockBefore = $stockQuery
                    ->pluck('quantity', 'id')
                    ->all();

                $products = DB::table('products')
                    ->where('category_id', $category->id)
                    ->orderBy('id')
                    ->get();

                $changes = [];
                $exceptions = [];
                $skipped = 0;

                foreach ($products as $product) {

                    // Never overwrite existing identifiers.
                    if (
                        trim((string) ($product->catalog_number ?? '')) !== '' ||
                        trim((string) ($product->primer_probe_id ?? '')) !== ''
                    ) {
                        $skipped++;
                        continue;
                    }

                    $name = trim($product->name);
                    $primerId = trim($product->sku);

                    // Recognize the existing catalog number formats.
                    $pattern = '/^(.+?)(?:\s+-\s+|\s+)(4351370|A52083|A41332|A39420|A41333|A52079|4448491)$/';

                    if (!preg_match($pattern, $name, $matches)) {
                        $exceptions[] = [
                            $product->id,
                            $product->name,
                            'Unrecognized catalog number format',
                        ];

                        continue;
                    }

                    // Validate the existing primer/probe identifier.
                    if (!preg_match('/^[A-Za-z]{2}[0-9]+_[A-Za-z0-9]+$/', $primerId)) {
                        $exceptions[] = [
                            $product->id,
                            $product->name,
                            'Unrecognized primer/probe ID',
                        ];

                        continue;
                    }

                    $changes[] = [
                        'id' => $product->id,
                        'old_name' => $product->name,
                        'name' => trim($matches[1]),
                        'catalog_number' => $matches[2],
                        'primer_probe_id' => $primerId,
                        'quantity' => $product->quantity,
                    ];
                }

                $this->newLine();

                $this->table(
                    [
                        'ID',
                        'Original Name',
                        'New Name',
                        'Catalog Number',
                        'Primer / Probe ID',
                        'Stock',
                    ],
                    array_map(function ($change) {
                        return [
                            $change['id'],
                            $change['old_name'],
                            $change['name'],
                            $change['catalog_number'],
                            $change['primer_probe_id'],
                            $change['quantity'],
                        ];
                    }, $changes)
                );

                if (!empty($exceptions)) {
                    $this->warn('Records requiring manual review:');

                    $this->table(
                        ['ID', 'Product', 'Reason'],
                        $exceptions
                    );
                }

                $this->newLine();
                $this->info('Products reviewed: ' . $products->count());
                $this->info('Ready for conversion: ' . count($changes));
                $this->info('Previously populated: ' . $skipped);
                $this->info('Exceptions: ' . count($exceptions));

                if (!$apply) {
                    $this->info('Dry run complete. No data was modified.');

                    return self::SUCCESS;
                }

                if (!empty($exceptions)) {
                    $this->error('Conversion stopped. Resolve exceptions before applying changes.');

                    return self::FAILURE;
                }

                if (empty($changes)) {
                    $this->info('No products require conversion.');

                    return self::SUCCESS;
                }

                foreach ($changes as $change) {

                    $updated = DB::table('products')
                        ->where('id', $change['id'])
                        ->where('category_id', $category->id)
                        ->update([
                            'name' => $change['name'],
                            'catalog_number' => $change['catalog_number'],
                            'primer_probe_id' => $change['primer_probe_id'],
                            'updated_at' => now(),
                        ]);

                    if ($updated !== 1) {
                        throw new RuntimeException(
                            'Unexpected update result for product ID ' .
                            $change['id']
                        );
                    }
                }

                $stockAfter = DB::table('products')
                    ->orderBy('id')
                    ->pluck('quantity', 'id')
                    ->all();

                if ($stockBefore !== $stockAfter) {
                    throw new RuntimeException(
                        'Stock quantity verification failed.'
                    );
                }

                $this->newLine();
                $this->info('Products converted: ' . count($changes));
                $this->info('Stock quantities verified: ' . count($stockAfter));
                $this->info('All stock quantities remain unchanged.');

                return self::SUCCESS;
            });

        } catch (\Throwable $e) {
            $this->error('Operation failed. Transaction rolled back.');
            $this->error($e->getMessage());

            return self::FAILURE;
        }
    }
}
