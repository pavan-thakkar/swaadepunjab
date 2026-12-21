<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\MenuImportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MenuImportController extends Controller
{
    /** Only logged-in Owner / Manager accounts may import menus. */
    private function allowed(): bool
    {
        $user = Auth::guard('web')->user();
        return $user && $user->is_active && method_exists($user, 'hasRole') && $user->hasRole(['owner', 'manager']);
    }

    public function show()
    {
        if (! $this->allowed()) {
            return redirect('/admin/login');
        }

        return view('admin.menu-import');
    }

    public function upload(Request $request)
    {
        abort_unless($this->allowed(), 403, 'Not allowed');

        $request->validate([
            'menu_file' => 'required|file|max:524288', // 512 MB max
        ]);

        $file = $request->file('menu_file');
        $originalName = $file->getClientOriginalName();

        // Use getRealPath() — file is already on disk, no memory load needed
        $tempPath = $file->getRealPath();

        try {
            $service = app(MenuImportService::class);
            $count   = $service->import($tempPath, $originalName);

            return redirect('/admin/menu-import')
                ->with('success', "✅ Successfully imported {$count} menu items from \"{$originalName}\".");
        } catch (\Exception $e) {
            return redirect('/admin/menu-import')
                ->with('error', '❌ Import failed: ' . $e->getMessage());
        }
    }

    /** Download the whole menu as an Excel file (same column names the import understands). */
    public function export()
    {
        abort_unless($this->allowed(), 403, 'Not allowed');

        $categories = \App\Models\Category::all()->keyBy('slug');
        $items = \App\Models\MenuItem::query()->menuOrder()->get();

        $book = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $book->getActiveSheet();
        $sheet->setTitle('Menu');

        $headers = ['Category', 'Name', 'Price', 'Description', 'Prep Time', 'Quantity', 'Available', 'Featured', 'Choices', 'Photo'];
        $sheet->fromArray($headers, null, 'A1');

        $r = 2;
        foreach ($items as $item) {
            $cat = $categories->get($item->category);
            $choices = collect($item->groups())->map(function ($g) {
                $list = collect($g['choices'])->map(fn ($c) => $c['name'] . ($c['price'] > 0 ? ' (+₹' . rtrim(rtrim(number_format($c['price'], 2, '.', ''), '0'), '.') . ')' : ''))->implode(', ');
                return $g['name'] . ': ' . $list;
            })->implode(' | ');
            $photo = collect((array) ($item->image ?? []))->first();
            if ($photo && ! preg_match('#^https?://#i', $photo)) {
                $photo = url('storage/' . ltrim($photo, '/'));
            }

            $sheet->fromArray([
                $cat?->name ?? $item->category,
                $item->name,
                (float) $item->price,
                (string) ($item->description ?? ''),
                (int) ($item->prep_time ?? 0) ?: null,
                (string) ($item->quantity_label ?? ''),
                $item->is_available ? 'Yes' : 'No',
                $item->is_featured ? 'Yes' : 'No',
                $choices,
                (string) ($photo ?? ''),
            ], null, 'A' . $r, true);
            $r++;
        }
        $last = $r - 1;

        // Look: bold brand-coloured header, frozen top row, filter arrows, ₹ prices, sensible widths
        $sheet->getStyle('A1:J1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => 'B45309']],
            'alignment' => ['vertical' => 'center'],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(22);
        $sheet->freezePane('A2');
        if ($last >= 2) {
            $sheet->setAutoFilter("A1:J{$last}");
            $sheet->getStyle("C2:C{$last}")->getNumberFormat()->setFormatCode('"₹"General');
            $sheet->getStyle("D2:D{$last}")->getAlignment()->setWrapText(true);
            $sheet->getStyle("I2:I{$last}")->getAlignment()->setWrapText(true);
            $sheet->getStyle("A2:J{$last}")->getAlignment()->setVertical('top');
        }
        foreach (['A' => 22, 'B' => 38, 'C' => 10, 'D' => 50, 'E' => 10, 'F' => 12, 'G' => 11, 'H' => 10, 'I' => 60, 'J' => 40] as $col => $w) {
            $sheet->getColumnDimension($col)->setWidth($w);
        }

        $file = 'Swaad-E-Punjab-Menu-' . now()->format('Y-m-d') . '.xlsx';
        return response()->streamDownload(function () use ($book) {
            (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->save('php://output');
        }, $file, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }
}
