<?php

/**
 * Media-Manager-Effekt: baut das Label („KI-generiert“ usw.) als Text in eine Bildecke ein.
 * Wird vom AddOn automatisch an alle Medientypen angehängt, wenn das Bild gekennzeichnet ist (siehe boot.php);
 * dadurch bleibt das Label auch beim Download des ausgelieferten Bildes erhalten.
 */
class rex_effect_ki_marker extends rex_effect_abstract
{
    public function execute()
    {
        $label = trim((string) ($this->params['label'] ?? ''));
        if ('' === $label) {
            return;
        }

        $this->media->asImage();
        $img = $this->media->getImage();
        $w = imagesx($img);
        $h = imagesy($img);
        $font = self::findFont();
        if (null === $font) {
            return;
        }
        // Wie das ©-Badge der Website (.linkimage .copyright): bündig in der Ecke, kein Außenabstand, helle leicht durchscheinende Fläche, dunkle Schrift, klein, mit Innenabstand.
        // Größe: orientiert sich an der Breite des FERTIGEN Bildes (dieser Effekt läuft nach allen anderen Effekten des Medientyps).
        // Kleine Bilder (bis 400 px) bekommen eine kleinere Schrift, ab 1000 px ist sie überall gleich groß (Referenz: Medientyp base_1000);
        // dazwischen wird übergeblendet. So wirkt der Hinweis bei großen Bildern nicht kleiner als bei mittleren.
        $size = $w <= 400
            ? max(8.0, $w * 0.03)
            : max(10.68, 12.0 - ($w - 400) * 0.0022); // Schriftgröße in pt (12 pt bei 400 px, 10,68 pt ab 1000 px)
        $size = max(6.0, $size * (float) ($this->params['scale'] ?? 1.0)); // Einstellung „Größe“
        $box = imagettfbbox($size, 0, $font, $label);
        if (false === $box) {
            return;
        }
        // Sehr kleine Bilder (z. B. Vorschaubilder): Schrift verkleinern, bis der Hinweis höchstens die Bildbreite einnimmt
        $fullW = (max($box[2], $box[4]) - min($box[0], $box[6])) + 2 * $size;
        if ($fullW > $w) {
            $size = max(3.0, $size * $w / $fullW);
            $box = imagettfbbox($size, 0, $font, $label);
            if (false === $box) {
                return;
            }
        }
        $textW = (int) (max($box[2], $box[4]) - min($box[0], $box[6]));
        $textH = (int) (max($box[1], $box[3]) - min($box[5], $box[7]));
        $padX = (int) round($size * 1.0);
        $padY = (int) round($size * 0.6);
        $bw = $textW + 2 * $padX;
        $bh = $textH + 2 * $padY;

        $pos = (string) ($this->params['position'] ?? 'bottom-right');
        $x = str_ends_with($pos, 'right') ? $w - $bw : 0;
        $y = str_starts_with($pos, 'bottom') ? $h - $bh : 0;

        imagealphablending($img, true);
        imagesavealpha($img, true);
        // Farben aus den Einstellungen: Fläche weiß (wie --bkk-grau-hell) oder schwarz, Schrift schwarz (Tinte der Website) oder weiß; Deckkraft über Alpha
        $light = [248, 248, 248];
        $dark = [20, 20, 20];
        $hex = static function (mixed $v): ?array {
            $v = (string) $v;
            return preg_match('/^#[0-9a-f]{6}$/i', $v) ? [hexdec(substr($v, 1, 2)), hexdec(substr($v, 3, 2)), hexdec(substr($v, 5, 2))] : null;
        };
        $bgRgb = $hex($this->params['bg'] ?? '') ?? ('black' === ($this->params['bg'] ?? 'white') ? $dark : $light);
        $fgRgb = $hex($this->params['fg'] ?? '') ?? ('white' === ($this->params['fg'] ?? 'black') ? [255, 255, 255] : [45, 45, 45]);
        $bg = imagecolorallocatealpha($img, $bgRgb[0], $bgRgb[1], $bgRgb[2], max(0, min(127, (int) ($this->params['alpha'] ?? 26))));
        $fg = imagecolorallocate($img, $fgRgb[0], $fgRgb[1], $fgRgb[2]);
        imagefilledrectangle($img, $x, $y, $x + $bw - 1, $y + $bh - 1, $bg);
        imagettftext($img, $size, 0, $x + $padX - (int) min($box[0], $box[6]), $y + $padY - (int) min($box[5], $box[7]), $fg, $font, $label);

        $this->media->setImage($img);
    }

    /**
     * Schrift: zuerst eine auf dem Server vorhandene serifenlose Fettschrift (Arial, Helvetica, Liberation, Nimbus, DejaVu),
     * sonst die mitgelieferte DejaVu Sans Bold (freie Lizenz, siehe assets/fonts/LICENSE-DejaVu.txt). So funktioniert es überall.
     */
    private static function findFont(): ?string
    {
        static $found = false;
        if (false !== $found) {
            return $found;
        }
        $candidates = [
            '/usr/share/fonts/truetype/liberation/LiberationSans-Bold.ttf',
            '/usr/share/fonts/truetype/liberation2/LiberationSans-Bold.ttf',
            '/usr/share/fonts/liberation/LiberationSans-Bold.ttf',
            '/usr/share/fonts/opentype/urw-base35/NimbusSans-Bold.otf',
            '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
            '/usr/share/fonts/dejavu/DejaVuSans-Bold.ttf',
            '/System/Library/Fonts/Supplemental/Arial Bold.ttf',
            'C:\\Windows\\Fonts\\arialbd.ttf',
            rex_path::addonAssets('image_ki_marker', 'fonts/DejaVuSans-Bold.ttf'),
        ];
        foreach ($candidates as $file) {
            if (is_file($file) && is_readable($file)) {
                return $found = $file;
            }
        }
        return $found = null;
    }

    public function getName()
    {
        return \FriendsOfRedaxo\ImageKiMarker\Marker::msg('effect_name');
    }

    public function getParams()
    {
        return [
            ['label' => \FriendsOfRedaxo\ImageKiMarker\Marker::msg('effect_text'), 'name' => 'label', 'type' => 'string'],
            ['label' => \FriendsOfRedaxo\ImageKiMarker\Marker::msg('st_position'), 'name' => 'position', 'type' => 'select', 'options' => ['top-left', 'top-right', 'bottom-left', 'bottom-right'], 'default' => 'bottom-right'],
            ['label' => \FriendsOfRedaxo\ImageKiMarker\Marker::msg('effect_alpha'), 'name' => 'alpha', 'type' => 'int', 'default' => 26],
            ['label' => \FriendsOfRedaxo\ImageKiMarker\Marker::msg('effect_scale'), 'name' => 'scale', 'type' => 'string', 'default' => '1.0'],
            ['label' => \FriendsOfRedaxo\ImageKiMarker\Marker::msg('st_bg'), 'name' => 'bg', 'type' => 'select', 'options' => ['white', 'black'], 'default' => 'white'],
            ['label' => \FriendsOfRedaxo\ImageKiMarker\Marker::msg('st_fg'), 'name' => 'fg', 'type' => 'select', 'options' => ['black', 'white'], 'default' => 'black'],
        ];
    }
}
