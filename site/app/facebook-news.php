<?php
declare(strict_types=1);

/**
 * Facebook Page posts for Eendracht. Credentials are read only from the
 * protected server configuration (FACEBOOK_PAGE_ID / FACEBOOK_PAGE_ACCESS_TOKEN).
 */
function facebook_news_configured(): bool {
    return trim((string) app_setting('FACEBOOK_PAGE_ID', '')) !== ''
        && trim((string) app_setting('FACEBOOK_PAGE_ACCESS_TOKEN', '')) !== '';
}

function facebook_news_media(array $post): array {
    $items = [];
    $walk = static function (array $attachment) use (&$walk, &$items): void {
        $type = (string) ($attachment['media_type'] ?? '');
        $url = $attachment['media']['image']['src'] ?? $attachment['media']['source'] ?? null;
        if ($type === 'photo' && is_string($url) && $url !== '') {
            $items[] = ['type' => 'photo', 'url' => $url];
        }
        foreach (($attachment['subattachments']['data'] ?? []) as $child) {
            if (is_array($child)) $walk($child);
        }
    };

    // Prefer the actual attachment collection. full_picture is often just
    // another rendition of the first attached photo and can create duplicates.
    foreach (($post['attachments']['data'] ?? []) as $attachment) {
        if (is_array($attachment)) $walk($attachment);
    }

    // Some post types expose a preview image but no photo attachment.
    if (!$items && !empty($post['full_picture'])) {
        $items[] = ['type' => 'photo', 'url' => (string) $post['full_picture']];
    }

    // Remove exact duplicate URLs while preserving attachment order.
    $unique = [];
    foreach ($items as $item) $unique[$item['url']] = $item;
    return array_values($unique);
}

function facebook_news_sync(PDO $db, int $organizationId): array {
    $pageId = trim((string) app_setting('FACEBOOK_PAGE_ID', ''));
    $token = trim((string) app_setting('FACEBOOK_PAGE_ACCESS_TOKEN', ''));
    if ($pageId === '' || $token === '') {
        throw new RuntimeException('Facebook Page ID of Page Access Token ontbreekt in de serverconfiguratie.');
    }
    if (!function_exists('curl_init')) {
        throw new RuntimeException('De PHP cURL-extensie is niet beschikbaar op de hosting.');
    }
    $version = trim((string) app_setting('FACEBOOK_GRAPH_API_VERSION', 'v24.0'));
    if (!preg_match('/^v[0-9]+\\.[0-9]+$/', $version)) $version = 'v24.0';

    $url = 'https://graph.facebook.com/' . $version . '/' . rawurlencode($pageId) . '/posts?'
        . http_build_query([
            'fields' => 'id,message,created_time,permalink_url,full_picture,attachments{media_type,media,url,subattachments}',
            'limit' => 100,
            'access_token' => $token,
        ]);
    $inserted = 0;
    $updated = 0;
    $pages = 0;
    try {
        while ($url !== '' && $pages < 5) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_HTTPHEADER => ['Accept: application/json'],
            ]);
            $body = curl_exec($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);
            curl_close($ch);
            if ($body === false) throw new RuntimeException('Facebook-verbinding mislukt: ' . $curlError);
            $payload = json_decode((string) $body, true);
            if ($status < 200 || $status >= 300 || !is_array($payload) || isset($payload['error'])) {
                $message = (string) ($payload['error']['message'] ?? ('HTTP-status ' . $status));
                throw new RuntimeException('Facebook Graph API gaf een fout: ' . $message);
            }
            foreach (($payload['data'] ?? []) as $post) {
                if (!is_array($post) || empty($post['id']) || empty($post['created_time'])) continue;
                $media = facebook_news_media($post);
                $sql = "INSERT INTO facebook_news_posts
                    (organization_id, facebook_post_id, message, published_at, permalink_url, picture_url, media_json, synced_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
                    ON DUPLICATE KEY UPDATE
                    message=VALUES(message), published_at=VALUES(published_at),
                    permalink_url=VALUES(permalink_url), picture_url=VALUES(picture_url),
                    media_json=VALUES(media_json), synced_at=NOW()";
                $before = $db->prepare('SELECT id FROM facebook_news_posts WHERE organization_id=? AND facebook_post_id=?');
                $before->execute([$organizationId, (string) $post['id']]);
                $exists = (bool) $before->fetchColumn();
                $db->prepare($sql)->execute([
                    $organizationId,
                    (string) $post['id'],
                    (string) ($post['message'] ?? ''),
                    date('Y-m-d H:i:s', strtotime((string) $post['created_time'])),
                    (string) ($post['permalink_url'] ?? ''),
                    (string) ($media[0]['url'] ?? ($post['full_picture'] ?? '')),
                    json_encode($media, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                ]);
                $exists ? $updated++ : $inserted++;
            }
            $pages++;
            $url = (string) ($payload['paging']['next'] ?? '');
        }
        $db->prepare("INSERT INTO facebook_news_sync_state (organization_id, last_synced_at, last_error)
            VALUES (?, NOW(), NULL)
            ON DUPLICATE KEY UPDATE last_synced_at=NOW(), last_error=NULL")->execute([$organizationId]);
        return ['inserted' => $inserted, 'updated' => $updated, 'pages' => $pages];
    } catch (Throwable $e) {
        $db->prepare("INSERT INTO facebook_news_sync_state (organization_id, last_error)
            VALUES (?, ?)
            ON DUPLICATE KEY UPDATE last_error=VALUES(last_error)")->execute([$organizationId, mb_substr($e->getMessage(), 0, 1000)]);
        throw $e;
    }
}

function facebook_news_posts(PDO $db, int $organizationId, int $limit = 100): array {
    $limit = max(1, min(200, $limit));
    $stmt = $db->prepare("SELECT facebook_post_id,message,published_at,permalink_url,picture_url,media_json
        FROM facebook_news_posts WHERE organization_id=? AND is_hidden=0
        ORDER BY published_at DESC, id DESC LIMIT " . $limit);
    $stmt->execute([$organizationId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
