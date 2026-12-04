<?php

namespace App\Support;

use Dompdf\Dompdf;
use Dompdf\Options;
use App\Exceptions\TeachingSchedulePdfException;

class TeachingSchedulePdf
{
    public function render(array $data): string
    {
        try {
            return $this->renderDocument($data);
        } catch (TeachingSchedulePdfException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            throw new TeachingSchedulePdfException('Không tạo được PDF trên máy chủ. Chạy php artisan teaching-schedules:check-pdf để kiểm tra font, thư viện và quyền ghi cache.', 0, $exception);
        }
    }

    private function renderDocument(array $data): string
    {
        $options = new Options();
        $fontDirectory = $this->fontDirectory();
        $cacheDirectory = $this->cacheDirectory();
        try {
            \Illuminate\Support\Facades\File::ensureDirectoryExists($cacheDirectory);
        } catch (\Throwable $exception) {
            throw new TeachingSchedulePdfException('Không tạo được thư mục cache PDF. Cấp quyền ghi cho storage/framework/teaching-schedule-fonts và chạy lại.', 0, $exception);
        }
        if (! is_writable($cacheDirectory)) throw new TeachingSchedulePdfException('Thư mục cache PDF không có quyền ghi. Cấp quyền ghi cho storage/framework/teaching-schedule-fonts.');
        $options->set('fontDir', $cacheDirectory);
        $options->set('fontCache', $cacheDirectory);
        $options->set('tempDir', $cacheDirectory);
        $options->set('defaultFont', 'Times New Roman');
        $options->set('isRemoteEnabled', false);
        $options->set('isFontSubsettingEnabled', true);
        $options->setChroot([public_path(), $fontDirectory, $cacheDirectory]);
        $pdf = new Dompdf($options);
        // Collapsed cell borders can be open where a merged date crosses a page.
        // Close each rendered table fragment using its actual cell bounds.
        $tableBounds = null;
        $pdf->setCallbacks([
            ['event' => 'end_frame', 'f' => function ($frame) use (&$tableBounds): void {
                if (! in_array($frame->get_node()->nodeName, ['th', 'td'], true)) return;
                [$x, $y, $width, $height] = $frame->get_border_box();
                $tableBounds = $tableBounds === null
                    ? [$x, $y, $x + $width, $y + $height]
                    : [min($tableBounds[0], $x), min($tableBounds[1], $y), max($tableBounds[2], $x + $width), max($tableBounds[3], $y + $height)];
            }],
            ['event' => 'end_page_render', 'f' => function ($frame, $canvas) use (&$tableBounds): void {
                if ($tableBounds !== null) {
                    [$left, $top, $right, $bottom] = $tableBounds;
                    $canvas->rectangle($left, $top, $right - $left, $bottom - $top, [0, 0, 0], 0.75);
                }
                $tableBounds = null;
            }],
        ]);
        foreach (['times.ttf' => ['normal', 'normal'], 'timesbd.ttf' => ['bold', 'normal']] as $file => [$weight, $style]) {
            $path = str_replace('\\', '/', $this->fontFile($fontDirectory, $file));
            $source = 'file://'.$path;
            if (! $pdf->getFontMetrics()->registerFont(['family' => 'Times New Roman', 'weight' => $weight, 'style' => $style], $source)) {
                throw new TeachingSchedulePdfException('Không nạp được font Times New Roman. Kiểm tra hai tệp times.ttf, timesbd.ttf và quyền ghi cache PDF; chạy php artisan teaching-schedules:check-pdf.');
            }
        }
        $pdf->loadHtml(view('teaching-schedules.document', $data + ['pdf' => true])->render(), 'UTF-8');
        $pdf->setPaper('A4', 'landscape');
        $pdf->render();
        return $pdf->output();
    }

    public function cacheDirectory(): string
    {
        // Never reuse generated font caches uploaded from a different server/OS.
        $environment = strtolower(PHP_OS_FAMILY).'-'.substr(hash('sha256', base_path()), 0, 10);
        return storage_path('framework/teaching-schedule-fonts/'.$environment);
    }

    public function fontDirectory(): string
    {
        $configured = config('teaching_schedules.font_directory');
        if ($configured && ! preg_match('~^(?:[A-Za-z]:[\\\\/]|/)~', $configured)) $configured = base_path($configured);
        $directories = $configured ? [$configured] : array_filter([
            storage_path('app/fonts/times-new-roman'),
            public_path('fonts/times-new-roman'),
            PHP_OS_FAMILY === 'Windows' ? (getenv('WINDIR') ?: 'C:/Windows').'/Fonts' : null,
            '/usr/share/fonts/truetype/msttcorefonts',
        ]);
        foreach ($directories as $directory) {
            if ($this->fontFile($directory, 'times.ttf') && $this->fontFile($directory, 'timesbd.ttf')) return $directory;
        }
        throw new TeachingSchedulePdfException('Chưa tìm thấy font Times New Roman. Upload times.ttf và timesbd.ttf vào public/fonts/times-new-roman hoặc storage/app/fonts/times-new-roman, rồi chạy php artisan optimize:clear. Nếu đã đặt TEACHING_SCHEDULE_FONT_DIR, kiểm tra đúng đường dẫn và quyền đọc.');
    }

    private function fontFile(string $directory, string $filename): ?string
    {
        // Shared hosts can restrict system directories with open_basedir.
        if (@is_file($directory.'/'.$filename) && @is_readable($directory.'/'.$filename)) return $directory.'/'.$filename;
        foreach (@scandir($directory) ?: [] as $entry) {
            if (strcasecmp($entry, $filename) === 0 && @is_file($directory.'/'.$entry) && @is_readable($directory.'/'.$entry)) return $directory.'/'.$entry;
        }
        return null;
    }

    public function filename(array $data): string
    {
        return 'teaching-schedule-'.($data['viewMode'] === 'calendar' ? $data['current']->format('Y-m') : $data['start']->format('Y-m-d')).'.pdf';
    }

    public function periodLabel(array $data): string
    {
        return $data['viewMode'] === 'calendar' ? $data['current']->format('m/Y') : $data['start']->format('d/m/Y').' - '.$data['start']->copy()->addDays(6)->format('d/m/Y');
    }
}
