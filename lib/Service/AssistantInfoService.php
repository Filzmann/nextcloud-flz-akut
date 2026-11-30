<?php

declare(strict_types=1);

namespace OCA\FlzAkut\Service;

use OCP\Config\IUserConfig;

/**
 * AS-Info (Verfügbarkeit: nur Tag / nur Nacht / nur Früh / nur Spät + Freitext) und interner
 * Kommentar werden direkt beim AS-Nutzer in der nativen Nextcloud-UserConfig gespeichert.
 */
final class AssistantInfoService
{
    public const APP_ID = 'flz_akut';
    public const KEY_INFO = 'as_info';
    public const KEY_COMMENT = 'as_comment';
    public const TAGS = ['tag', 'nacht', 'frueh', 'spaet'];
    public const MAX_NOTE = 1000;
    public const MAX_COMMENT = 2000;

    public function __construct(private IUserConfig $config)
    {
    }

    /** @return array{tags:list<string>,note:string} */
    public function info(string $uid): array
    {
        $raw = $this->config->getValueString($uid, self::APP_ID, self::KEY_INFO, '');
        $decoded = json_decode($raw, true);
        if (!is_array($decoded))
        {
            return ['tags' => [], 'note' => ''];
        }
        $tags = array_values(array_intersect(is_array($decoded['tags'] ?? null) ? $decoded['tags'] : [], self::TAGS));
        $note = is_string($decoded['note'] ?? null) ? $decoded['note'] : '';
        return ['tags' => $tags, 'note' => $note];
    }

    /** @param list<string> $tags @return array{tags:list<string>,note:string} */
    public function saveInfo(string $uid, array $tags, string $note): array
    {
        return $this->saveMetadata($uid, $tags, $note, null)['info'];
    }

    public function comment(string $uid): string
    {
        return $this->config->getValueString($uid, self::APP_ID, self::KEY_COMMENT, '');
    }

    public function saveComment(string $uid, string $comment): string
    {
        return $this->saveMetadata($uid, null, null, $comment)['comment'];
    }

    /** @param ?list<string> $tags @return array{info:array{tags:list<string>,note:string},comment:string} */
    public function saveMetadata(string $uid, ?array $tags, ?string $note, ?string $comment): array
    {
        // Each command owns one native key; two setters cannot form an atomic request.
        if ($comment !== null && ($tags !== null || $note !== null))
        {
            throw new \InvalidArgumentException('AS-Info und Kommentar müssen getrennt gespeichert werden.');
        }
        $savedComment = $comment === null ? $this->comment($uid) : $this->truncate($comment, self::MAX_COMMENT);
        $info = $this->info($uid);
        if ($tags !== null)
        {
            $info = [
                'tags' => array_values(array_intersect($tags, self::TAGS)),
                'note' => $this->truncate($note ?? $info['note'], self::MAX_NOTE),
            ];
            $encoded = json_encode($info, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        }
        if ($tags !== null)
        {
            $this->config->setValueString($uid, self::APP_ID, self::KEY_INFO, $encoded);
        }
        elseif ($comment !== null)
        {
            $this->config->setValueString($uid, self::APP_ID, self::KEY_COMMENT, $savedComment);
        }
        return ['info' => $info, 'comment' => $savedComment];
    }

    private function truncate(string $value, int $limit): string
    {
        if (preg_match('//u', $value) !== 1)
        {
            throw new \InvalidArgumentException('Text enthält ungültiges UTF-8.');
        }
        preg_match('/^.{0,' . $limit . '}/us', $value, $matches);
        return $matches[0];
    }
}
