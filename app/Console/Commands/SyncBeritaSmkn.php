<?php

namespace App\Console\Commands;

use App\Models\Berita;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class SyncBeritaSmkn extends Command
{
    protected $signature = 'berita:sync-smkn';

    protected $description = 'Sinkronisasi berita dari website SMKN 1 Bawang';

    public function handle(): int
    {
        $feedUrl = 'https://smkn1bawang.sch.id/feed/';

        try {
            $this->info('🔄 Mengambil feed RSS...');

            $response = Http::timeout(30)
                ->accept('application/rss+xml, application/xml, text/xml')
                ->get($feedUrl);

            if ($response->failed()) {
                $this->error('❌ Gagal mengambil feed. Status: ' . $response->status());
                return self::FAILURE;
            }

            libxml_use_internal_errors(true);
            $xml = simplexml_load_string($response->body(), 'SimpleXMLElement', LIBXML_NOCDATA);

            if (!$xml || !isset($xml->channel->item)) {
                $this->error('❌ Format feed tidak valid atau tidak ada item berita.');
                return self::FAILURE;
            }

            $jumlah = 0;

            foreach ($xml->channel->item as $item) {
                $title = isset($item->title) ? trim((string) $item->title) : null;
                $link = isset($item->link) ? trim((string) $item->link) : null;
                
                if (!$title || !$link) {
                    continue;
                }

                $description = isset($item->description) 
                    ? trim(strip_tags((string) $item->description)) 
                    : null;

                $author = null;
                if (isset($item->children('dc', true)->creator)) {
                    $author = trim((string) $item->children('dc', true)->creator);
                }

                $kategori = null;
                if (isset($item->category)) {
                    $kategoriData = [];
                    foreach ($item->category as $cat) {
                        $val = trim((string) $cat);
                        if ($val !== '') {
                            $kategoriData[] = $val;
                        }
                    }
                    if (!empty($kategoriData)) {
                        $kategori = implode(', ', $kategoriData);
                    }
                }

                $tanggalPublish = null;
                if (isset($item->pubDate) && !empty((string) $item->pubDate)) {
                    $timestamp = strtotime((string) $item->pubDate);
                    if ($timestamp !== false) {
                        $tanggalPublish = date('Y-m-d H:i:s', $timestamp);
                    }
                }

                Berita::updateOrCreate(
                    ['link' => $link],
                    [
                        'judul' => $title,
                        'deskripsi' => $description,
                        'author' => $author,
                        'kategori' => $kategori,
                        'tanggal_publish' => $tanggalPublish,
                    ]
                );

                $jumlah++;
            }

            $this->info("✅ Sinkronisasi selesai. Total data diproses: {$jumlah}");
            return self::SUCCESS;

        } catch (\Throwable $e) {
            $this->error('❌ Terjadi kesalahan: ' . $e->getMessage());
            return self::FAILURE;
        }
    }
}