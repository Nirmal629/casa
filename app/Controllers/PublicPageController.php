<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use App\Core\Controller;
use PDO;

final class PublicPageController extends Controller
{
    public function discoverGames(): void
    {
        $stmt = Database::getPdo()->query(
            "SELECT * FROM ca_events
             WHERE EVENT_DATE > NOW() AND STATUS = 'Active'
             ORDER BY ID DESC"
        );

        $this->render('pages/community/discover-games', [
            'events' => $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [],
        ]);
    }

    public function gallery(): void
    {
        [$galleryImages, $galleryVideos] = $this->loadGalleryMedia();
        $this->render('pages/gallery/gallery-page', [
            'galleryImages' => $galleryImages,
            'galleryVideos' => $galleryVideos,
        ]);
    }

    private function loadGalleryMedia(): array
    {
        $images = [];
        $videos = [];
        $pdo = Database::getPdo();
        $stmt = $pdo->query(
            "SELECT * FROM ca_landing_page_media
             WHERE LOWER(media_type) IN ('image', 'video')
               AND (CAST(is_active AS CHAR) = '1' OR LOWER(CAST(is_active AS CHAR)) = 'active')
             ORDER BY id DESC"
        );

        foreach (($stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : []) as $row) {
            $row['title'] = $row['title'] ?? 'Casa Gallery';
            $row['thumbnail_url'] = $this->videoThumbnail(
                (string) ($row['media_url'] ?? ''),
                (string) ($row['thumbnail_url'] ?? '')
            );
            $row['media_url'] = $this->normalizeMediaPath((string) ($row['media_url'] ?? ''));
            if (strtolower((string) $row['media_type']) === 'video') {
                $videos[] = $row;
            } else {
                $images[] = $row;
            }
        }

        if ($images === [] && $videos === []) {
            $fallback = $pdo->query('SELECT * FROM ca_gallery ORDER BY MAIN DESC, ID ASC');
            foreach (($fallback ? $fallback->fetchAll(PDO::FETCH_ASSOC) : []) as $row) {
                $path = $this->normalizeMediaPath((string) ($row['IMAGE'] ?? ''));
                if ($path !== '') {
                    $images[] = [
                        'id' => $row['ID'], 'media_type' => 'image', 'title' => 'Casa Gallery',
                        'media_url' => $path, 'thumbnail_url' => $path, 'description' => '',
                        'sort_order' => !empty($row['MAIN']) ? 0 : 10, 'is_active' => 1,
                    ];
                }
            }
        }

        return [$images, $videos];
    }

    private function normalizeMediaPath(string $path): string
    {
        $path = trim($path);
        if ($path === '' || preg_match('#^(?:https?:)?//#i', $path)) return $path;
        $clean = ltrim($path, '/');
        foreach ([$clean, 'assets/images/' . $clean, 'assets/images/gallery/' . $clean, 'admin/' . $clean] as $candidate) {
            if (file_exists($candidate)) return $candidate;
        }
        return $clean;
    }

    private function videoThumbnail(string $url, string $thumbnail): string
    {
        if (trim($thumbnail) !== '') return $this->normalizeMediaPath($thumbnail);
        if (preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/', $url, $matches)) {
            return 'https://img.youtube.com/vi/' . $matches[1] . '/hqdefault.jpg';
        }
        return 'assets/images/badminton-banner1.jpg';
    }
}
