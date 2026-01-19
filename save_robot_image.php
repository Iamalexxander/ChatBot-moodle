<?php
// Base64 del robot (tu cadena base64, cortada aquí por brevedad)
$base64 = '...aquí va toda la cadena base64 que me diste...';

// Elimina el prefijo si está
$base64 = preg_replace('#^data:image/\w+;base64,#i', '', $base64);

$data = base64_decode($base64);
file_put_contents(__DIR__.'/pix/chillo.jpg', $data);

echo "Imagen chillo.jpg creada correctamente en pix/";
