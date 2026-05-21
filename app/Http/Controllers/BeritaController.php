<?php

namespace App\Http\Controllers;

use App\Models\Berita;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class BeritaController extends Controller
{
    public function index(Request $request)
    {
        $keyword = $request->query('keyword');

        $query = Berita::query()->latest();

        if (filled($keyword)) {
            $keywordLike = '%' . $keyword . '%';

            $query->where(function ($q) use ($keywordLike) {
                $q->where('judul', 'like', $keywordLike)
                    ->orWhere('deskripsi', 'like', $keywordLike)
                    ->orWhere('kategori', 'like', $keywordLike);
            });
        }

        $beritas = $query->paginate(10)->withQueryString();

        return view('berita.index', [
            'beritas' => $beritas,
            'keyword' => $keyword,
        ]);
    }

    public function sync()
    {
        try {
            $response = Http::timeout(20)
                ->accept('application/rss+xml, application/xml, text/xml')
                ->get('https://smkn1bawang.sch.id/feed/');

            if (! $response->successful()) {
                return back()->with('error', 'Gagal mengambil RSS. Status: ' . $response->status());
            }

            $xml = simplexml_load_string($response->body(), 'SimpleXMLElement', LIBXML_NOCDATA);

            if (! isset($xml->channel->item)) {
                return back()->with('error', 'Format RSS tidak valid atau tidak ditemukan item berita.');
            }

            foreach ($xml->channel->item as $item) {
                $title = trim((string) ($item->title ?? ''));
                $link = trim((string) ($item->link ?? ''));
                $description = (string) ($item->description ?? '');
                $description = trim(strip_tags($description));

                $author = null;
                if (isset($item->children('dc', true)->creator)) {
                    $author = trim((string) ($item->children('dc', true)->creator ?? ''));
                } elseif (isset($item->children()->creator)) {
                    $author = trim((string) ($item->children()->creator ?? ''));
                } elseif (isset($item->dc->creator)) {
                    $author = trim((string) ($item->dc->creator ?? ''));
                }

                $category = null;
                if (isset($item->category)) {
                    $categories = [];
                    foreach ($item->category as $cat) {
                        $val = trim((string) $cat);
                        if ($val !== '') {
                            $categories[] = $val;
                        }
                    }
                    if (! empty($categories)) {
                        $category = implode(', ', $categories);
                    }
                }

                $pubDateRaw = (string) ($item->pubDate ?? '');
                $tanggalPublish = null;
                if ($pubDateRaw !== '') {
                    $timestamp = strtotime($pubDateRaw);
                    if ($timestamp !== false) {
                        $tanggalPublish = date('Y-m-d H:i:s', $timestamp);
                    }
                }

                if ($link === '' || $title === '') {
                    continue;
                }

                Berita::updateOrCreate(
                    ['link' => $link],
                    [
                        'judul' => $title,
                        'deskripsi' => $description ?: null,
                        'author' => $author ?: null,
                        'kategori' => $category ?: null,
                        'tanggal_publish' => $tanggalPublish,
                    ]
                );
            }

            return back()->with('success', 'Sinkronisasi berhasil.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Sinkronisasi gagal: ' . $e->getMessage());
        }
    }

    public function truncate()
    {
        Berita::truncate();

        return back()->with('success', 'Data berita berhasil dihapus.');
    }
}

