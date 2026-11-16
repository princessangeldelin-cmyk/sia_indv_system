<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Setting;
use Mike42\Escpos\PrintConnectors\WindowsPrintConnector;
use Mike42\Escpos\PrintConnectors\NetworkPrintConnector;
use Mike42\Escpos\Printer;
use Exception;

class PrintService
{
    /**
     * Print a receipt directly to the configured printer.
     */
    public function printDirect(Order $order)
    {
        try {
            // Read the printer name from settings, falling back to the Windows printer name.
            $printerName = Setting::value('printer_name', 'Thermal_Printer');
            $connector = new WindowsPrintConnector($printerName);
            $printer = new Printer($connector);

            $this->formatReceipt($printer, $order);

            $printer->cut();
            $printer->close();

            return true;
        } catch (Exception $e) {
            throw new Exception("Unable to print receipt: " . $e->getMessage());
        }
    }

    /**
     * Format the receipt for printing.
     */
    private function formatReceipt($printer, $order)
    {
        $storeName = Setting::value('store_name', 'LaraCarte Resto');
        $storeAddress = Setting::value('store_address', '1 Digital Street');

        /* Header */
        $printer->setJustification(Printer::JUSTIFY_CENTER);
        $printer->selectPrintMode(Printer::MODE_DOUBLE_WIDTH);
        $printer->text($storeName . "\n");
        $printer->selectPrintMode();
        $printer->text($storeAddress . "\n");
        $printer->text(str_repeat("-", 32) . "\n");

        /* Transaction details */
        $printer->setJustification(Printer::JUSTIFY_LEFT);
        $printer->text("Order ID: #" . $order->id . "\n");
        $printer->text("Table: " . ($order->table->name ?? 'Takeaway') . "\n");
        $printer->text("Date: " . $order->created_at->format('d/m/y H:i') . "\n");
        $printer->text(str_repeat("-", 32) . "\n");

        /* Items */
        foreach ($order->items as $item) {
            $name = $item->product->name;
            $printer->text($name . "\n");
            
            // Print selected variants.
            if ($item->selectedVariants->isNotEmpty()) {
                $variants = $item->selectedVariants->pluck('option_name')->join(', ');
                $printer->selectPrintMode(Printer::MODE_FONT_B); // Font kecil
                $printer->text("  + " . $variants . "\n");
                $printer->selectPrintMode(); // Restore normal print mode.
            }
            
            $qty = $item->quantity . " x " . number_format($item->price, 0, ',', '.');
            $sub = number_format($item->quantity * $item->price, 0, ',', '.');
            
            // Align the item description and subtotal.
            $printer->text($this->formatLine($qty, $sub) . "\n");
        }

        $printer->text(str_repeat("-", 32) . "\n");

        /* Summary */
        $printer->text($this->formatLine("Subtotal", number_format($order->subtotal, 0, ',', '.')) . "\n");
        if ($order->service_charge > 0) {
            $printer->text($this->formatLine("Service", number_format($order->service_charge, 0, ',', '.')) . "\n");
        }
        if ($order->tax_amount > 0) {
            $printer->text($this->formatLine("Tax", number_format($order->tax_amount, 0, ',', '.')) . "\n");
        }
        
        $printer->selectPrintMode(Printer::MODE_EMPHASIZED);
        $printer->text($this->formatLine("TOTAL", number_format($order->total_price, 0, ',', '.')) . "\n");
        $printer->selectPrintMode();

        $printer->text(str_repeat("-", 32) . "\n");
        $printer->setJustification(Printer::JUSTIFY_CENTER);
        $printer->text("Thank you!\n");
        $printer->text("Please visit again.\n\n\n");
    }

    private function formatLine($left, $right, $width = 32)
    {
        $leftWidth = $width - strlen($right);
        return str_pad($left, $leftWidth, " ") . $right;
    }
}
