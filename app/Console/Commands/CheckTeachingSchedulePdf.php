<?php

namespace App\Console\Commands;

use App\Support\TeachingSchedulePdf;
use Carbon\Carbon;
use Illuminate\Console\Command;

class CheckTeachingSchedulePdf extends Command
{
    protected $signature = 'teaching-schedules:check-pdf';
    protected $description = 'Kiểm tra font Times New Roman, cache và tạo PDF mẫu (không gửi email, không đổi dữ liệu).';

    public function handle(TeachingSchedulePdf $pdf): int
    {
        $this->line('PHP: '.PHP_VERSION.' / '.PHP_OS_FAMILY);
        $this->line('Cache PDF: '.$pdf->cacheDirectory());
        foreach (['dom','mbstring','fileinfo'] as $extension) {
            $this->line($extension.': '.(extension_loaded($extension) ? 'OK' : 'THIẾU'));
        }
        try {
            $this->line('Font: '.$pdf->fontDirectory());
            $date = Carbon::now()->startOfWeek();
            $bytes = $pdf->render(['start'=>$date,'current'=>$date->copy()->startOfMonth(),'viewMode'=>'table','personalSchedule'=>false,'schedules'=>collect()]);
            $this->info('OK: Đã tạo PDF Times New Roman 12pt ('.strlen($bytes).' bytes). Không gửi email.');
            return self::SUCCESS;
        } catch (\Throwable $exception) {
            $this->error($exception->getMessage());
            if ($exception->getPrevious()) $this->error('Chi tiết: '.$exception->getPrevious()->getMessage());
            return self::FAILURE;
        }
    }
}
