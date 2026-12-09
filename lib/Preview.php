<?php

namespace FriendsOfRedaxo\ImageKiMarker;

use rex_dir;
use rex_managed_media;
use rex_media_manager;
use rex_path;
use Throwable;

use function strlen;

/**
 * Rendert ein Bild für einen Medientyp mit dem echten Media-Manager-Ablauf (alle Effekte des Typs plus ki_marker),
 * aber in einem eigenen Temp-Cache und mit erzwungenem Status. Der Cache der Website und der Medienpool bleiben unberührt.
 */
final class Preview extends rex_media_manager
{
    /** @return array{src: string, w: int, h: int, bytes: int}|null null, wenn der Typ das Bild nicht liefert */
    public static function render(string $type, string $file, string $status): ?array
    {
        // Leerer Dateiname: das mitgelieferte Beispielbild des AddOns (liegt nicht im Medienpool)
        $path = '' === $file ? rex_path::addon('image_ki_marker', 'assets/example.jpg') : rex_path::media($file);
        if (!isset(Marker::LABELS[$status]) || !is_file($path)) {
            return null;
        }
        $base = rex_path::addonCache('image_ki_marker', 'preview/');
        $typeDir = $base . $type . '/';
        rex_dir::delete($typeDir, true);
        rex_dir::create($typeDir);

        $media = new rex_managed_media($path);
        $manager = new self($media);
        $manager->setCachePath($base);

        Marker::$previewStatus = $status;
        try {
            $manager->applyEffects($type);
        } catch (Throwable) {
            return null;
        } finally {
            Marker::$previewStatus = null;
        }
        if (!$media->exists()) {
            return null;
        }

        $out = $typeDir . 'out.bin';
        $media->save($out, $typeDir . 'out.header');
        $data = is_file($out) ? (string) file_get_contents($out) : '';
        rex_dir::delete($typeDir, true);
        $info = '' === $data ? false : getimagesizefromstring($data);
        if (false === $info) {
            return null;
        }
        return ['src' => 'data:' . $info['mime'] . ';base64,' . base64_encode($data), 'w' => (int) $info[0], 'h' => (int) $info[1], 'bytes' => strlen($data)];
    }
}
