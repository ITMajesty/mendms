<?php

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\StockOut;
use App\Models\InventoryItem;
use App\Models\Claim;

echo "Starting repair of CLAIM stock outs...\n";

$stockOuts = StockOut::where('type', 'CLAIM')->get();
echo "Found " . $stockOuts->count() . " CLAIM stock out records.\n";

foreach ($stockOuts as $so) {
    echo "\nProcessing StockOut ID: {$so->id} (Notes: {$so->notes})\n";
    
    // Parse claim number and old invoice number from notes
    // Example notes: "CLAIM: CLM-20260520-0002-B | Penggantian INV/MEN/00003 → -"
    // or "CLAIM: CLM-20260520-0002-B | Penggantian INV/MEN/00003 → INV/MEN/00003"
    if (preg_match('/CLAIM:\s*(CLM-\d+-\d+-[A-Z]|CLM-\d+-\d+)/i', $so->notes, $matches)) {
        $claimNum = $matches[1];
        echo "Found Claim Number: {$claimNum}\n";
        
        $claim = Claim::where('claim_number', $claimNum)->first();
        if ($claim) {
            echo "Found Claim in DB! ID: {$claim->id}, status: {$claim->status}\n";
            $oldItem = $claim->inventoryItem;
            $newItem = $claim->replacementItem;
            
            if ($oldItem) {
                echo "Old Battery: ID {$oldItem->id}, SN {$oldItem->serial_number}, Invoice: {$oldItem->invoice_number}\n";
                
                // Get original DO number from old item
                $originalDoNumber = $oldItem->stockOut?->do_number ?? null;
                
                $so->invoice_number_external = $oldItem->invoice_number;
                if ($originalDoNumber) {
                    $so->do_number = $originalDoNumber;
                }
                
                // Set prefix and num
                $product = $so->product;
                $prefix = $product?->getInvoicePrefix() ?? '';
                $startNum = 0;
                if ($oldItem->invoice_number) {
                    $parts = preg_split('/[\-\/]/', $oldItem->invoice_number);
                    $startNum = (int) end($parts);
                }
                
                $so->invoice_prefix = $prefix;
                $so->invoice_start_number = $startNum;
                $so->invoice_end_number = $startNum;
                $so->save();
                
                echo "Updated StockOut record with Invoice: {$oldItem->invoice_number}, DO: {$originalDoNumber}\n";
            }
            
            if ($newItem) {
                echo "New Battery (Replacement): ID {$newItem->id}, SN {$newItem->serial_number}\n";
                
                $newItem->invoice_number = $oldItem->invoice_number;
                $newItem->stock_out_id = $so->id;
                $newItem->status = 'SOLD';
                $newItem->buyer_id = $oldItem->buyer_id;
                $newItem->save();
                
                echo "Updated Replacement Battery with Invoice: {$oldItem->invoice_number}, stock_out_id: {$so->id}\n";
            } else {
                // If there's no replacementItem linked to the claim yet, let's look up if there is an item with notes matching this claim
                // or notes matching "Penggantian garansi untuk"
                echo "No replacement item linked in claim yet.\n";
            }
        } else {
            echo "Claim not found in DB!\n";
        }
    }
}

echo "\nRepair complete!\n";
