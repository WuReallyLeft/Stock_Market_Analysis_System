<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\LazyCollection;
use App\Models\Industry;
use App\Models\Stock;
use Carbon\Carbon;

class ImportStockData extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'import:stock-data';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Import stock data from CSV files into the database';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting stock data import...');

        $this->info('Truncating existing data tables (search log table is preserved)...');
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        DB::table('daily_price_details')->truncate();
        DB::table('stocks')->truncate();
        DB::table('industries')->truncate();
        // We do not truncate daily_price_keys as it is now a log table
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');
        $this->info('Tables truncated.');

        $this->importIndustriesAndStocks();
        $this->importDailyPrices();

        $this->info('Stock data import completed successfully!');
    }

    /**
     * Cleans the CSV header by removing BOM and trimming whitespace.
     */
    private function cleanHeader(array $header): array
    {
        return array_map(function ($h) {
            return trim(str_replace("\xEF\xBB\xBF", '', $h));
        }, $header);
    }

    private function importIndustriesAndStocks()
    {
        $path = storage_path('app/csv/twse_stock_basic_info.csv');
        if (!file_exists($path)) {
            $this->error('twse_stock_basic_info.csv not found in storage/app/csv/');
            return;
        }

        $this->info('Processing industries and stocks from CSV...');

        $collection = LazyCollection::make(function () use ($path) {
            $handle = fopen($path, 'r');
            while (($line = fgetcsv($handle)) !== false) {
                yield $line;
            }
            fclose($handle);
        });

        $header = $this->cleanHeader($collection->first());
        $records = $collection->skip(1)->map(fn($row) => array_combine($header, $row));

        $uniqueIndustries = $records->pluck('industry')->unique()->filter();
        $this->info('Found ' . $uniqueIndustries->count() . ' unique industries.');

        $industryData = $uniqueIndustries->map(fn($name) => ['name' => $name, 'created_at' => now(), 'updated_at' => now()])->values()->all();
        
        DB::table('industries')->insert($industryData);
        $this->info('Industries imported.');

        $industryMap = Industry::pluck('id', 'name');

        $this->info('Preparing stocks for import...');
        $stockData = [];
        $progressBar = $this->output->createProgressBar($records->count());
        $progressBar->start();

        foreach($records as $record) {
            if (isset($industryMap[$record['industry']])) {
                $stockData[] = [
                    'id' => $record['stock_code'],
                    'name' => $record['company_name'],
                    'industry_id' => $industryMap[$record['industry']],
                    'listing_date' => Carbon::parse($record['listing_date'])->toDateString(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
            $progressBar->advance();
        }
        
        $progressBar->finish();
        $this->newLine();

        $this->info('Importing ' . count($stockData) . ' stocks...');
        foreach (array_chunk($stockData, 500) as $chunk) {
            Stock::insert($chunk);
        }
        
        $this->info('Stocks imported.');
    }

    private function importDailyPrices()
    {
        $path = storage_path('app/csv/twse_market_full.csv');
        if (!file_exists($path)) {
            $this->error('twse_market_full.csv not found in storage/app/csv/');
            return;
        }

        $this->info('Importing daily prices... (This may take a while)');

        $existingStockIds = Stock::pluck('id')->flip();

        $collection = LazyCollection::make(function () use ($path) {
            $handle = fopen($path, 'r');
            while (($line = fgetcsv($handle)) !== false) {
                yield $line;
            }
            fclose($handle);
        });

        $header = $this->cleanHeader($collection->first());
        $records = $collection->skip(1);

        $progressBar = $this->output->createProgressBar();
        $progressBar->start();

        $records->chunk(500)->each(function ($chunk) use ($header, $progressBar, $existingStockIds) {
            $priceDetails = [];

            foreach ($chunk as $row) {
                if (count($row) !== count($header)) {
                    continue;
                }
                $data = array_combine($header, $row);

                if (empty($data['stock_code']) || !$existingStockIds->has($data['stock_code'])) {
                    continue;
                }

                $priceDetails[] = [
                    'stock_id' => $data['stock_code'],
                    'date' => Carbon::parse($data['date'])->toDateString(),
                    'open_price' => $data['open_price'] ?: null,
                    'close_price' => $data['close_price'] ?: null,
                    'high_price' => $data['high_price'] ?: null,
                    'low_price' => $data['low_price'] ?: null,
                    'price_diff' => $data['price_diff'] ?: null,
                    'volume' => $data['volume'],
                    'trade_count' => $data['trade_count'],
                    'amount' => $data['amount'],
                ];
            }

            if (!empty($priceDetails)) {
                DB::table('daily_price_details')->insert($priceDetails);
            }
            
            $progressBar->advance(count($chunk));
        });

        $progressBar->finish();
        $this->newLine();
        $this->info('Daily prices imported.');
    }
}
