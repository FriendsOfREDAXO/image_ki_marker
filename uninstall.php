<?php

// Das Feld med_ki_status bleibt absichtlich erhalten (Daten bleiben nutzbar, falls das AddOn wieder installiert wird).
// Der Media-Manager-Cache wird geleert, damit keine Bilder mit eingebautem Label ausgeliefert werden.
rex_media_manager::deleteCache();
