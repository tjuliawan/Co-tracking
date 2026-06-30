<?php

namespace App\Modules\DriverHub\Http\Controllers\Web;

use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;
use League\CommonMark\GithubFlavoredMarkdownConverter;

/**
 * Panduan penggunaan sistem CO Tracking — public.
 *
 * Akses tanpa login agar driver & dispatcher bisa baca dari HP/komputer
 * apapun. Layout dipilih otomatis:
 *   - kalau user login sebagai dispatcher → tampilan dengan sidebar
 *   - kalau guest                          → tampilan standalone publik
 *
 * Sumber konten: docs/PANDUAN-PENGGUNAAN.md (Markdown). Render via
 * league/commonmark (GFM). Blok ```mermaid``` di-render di sisi klien.
 */
class HelpController extends Controller
{
    public function index(): View|Response
    {
        $payload = $this->loadPayload();
        if ($payload instanceof Response) {
            return $payload;
        }

        $isAuthenticated = Auth::guard('drvhub_web')->check();
        $view = $isAuthenticated
            ? 'driver_hub::dispatcher.help.index'
            : 'driver_hub::help.public';

        return view($view, $payload);
    }

    /**
     * Versi halaman khusus untuk cetak / Save-as-PDF.
     * Tanpa header/footer, langsung trigger window.print() saat dimuat.
     */
    public function printable(): View|Response
    {
        $payload = $this->loadPayload();
        if ($payload instanceof Response) {
            return $payload;
        }

        return view('driver_hub::help.printable', $payload);
    }

    /**
     * Unduh sumber Markdown.
     */
    public function download(): Response
    {
        $path = base_path('docs/PANDUAN-PENGGUNAAN.md');
        abort_unless(File::exists($path), 404);

        return response(File::get($path), 200, [
            'Content-Type'        => 'text/markdown; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="PANDUAN-PENGGUNAAN.md"',
        ]);
    }

    /**
     * Baca file MD, render ke HTML, plus convert blok mermaid agar
     * bisa di-render di klien.
     *
     * @return array<string,mixed>|Response
     */
    private function loadPayload(): array|Response
    {
        $path = base_path('docs/PANDUAN-PENGGUNAAN.md');
        if (! File::exists($path)) {
            return response(
                'File panduan belum tersedia (docs/PANDUAN-PENGGUNAAN.md).',
                404
            );
        }

        $markdown = File::get($path);

        $converter = new GithubFlavoredMarkdownConverter([
            'html_input'         => 'allow',
            'allow_unsafe_links' => false,
        ]);
        $html = (string) $converter->convert($markdown);

        // Konversi <pre><code class="language-mermaid">…</code></pre> →
        // <div class="mermaid">…</div> agar di-render Mermaid.js di klien.
        $html = preg_replace_callback(
            '#<pre><code class="language-mermaid">(.*?)</code></pre>#s',
            function ($m) {
                $code = html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                return '<div class="mermaid">' . $code . '</div>';
            },
            $html
        );

        return [
            'html'        => $html,
            'lastUpdated' => date('d M Y H:i', File::lastModified($path)),
        ];
    }
}
